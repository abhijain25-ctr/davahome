<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Batch extends Model
{
    protected $fillable = [
        'product_id', 'batch_no', 'mfg_date', 'expiry_date',
        'purchase_rate', 'mrp', 'discount_percent', 'discount_amount',
        'selling_price', 'stock_qty', 'status', 'is_active',
        'rack', 'shelf', 'bin', 'is_location_locked',
        'deactivated_at', 'deactivated_by', 'deactivation_reason',
        'created_by', 'updated_by'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_location_locked' => 'boolean',
        'deactivated_at' => 'datetime',
        'mrp' => 'decimal:2',
        'purchase_rate' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'stock_qty' => 'integer',
    ];

    protected static function booted(): void
    {
        static::updating(function (Batch $model) {
            if ($model->isDirty(['rack', 'shelf', 'bin'])) {
                $originalRack = $model->getOriginal('rack');
                $originalShelf = $model->getOriginal('shelf');
                $originalBin = $model->getOriginal('bin');
                $wasLocked = $model->getOriginal('is_location_locked') || (!empty($originalRack) || !empty($originalShelf) || !empty($originalBin));

                if ($wasLocked) {
                    $newRack = $model->rack;
                    $newShelf = $model->shelf;
                    $newBin = $model->bin;
                    if ($newRack !== $originalRack || $newShelf !== $originalShelf || $newBin !== $originalBin) {
                        try {
                            $u = auth()->user();
                            ActivityLog::create([
                                'user_id' => $u ? $u->id : null,
                                'user_name' => $u ? $u->name : 'System Admin',
                                'user_role' => $u ? $u->role : 'admin',
                                'outlet_id' => null,
                                'module' => 'Stock Location Lock',
                                'action' => 'MUTATION_REJECTED',
                                'description' => "Attempted unauthorized mutation of locked physical location for batch ID {$model->id}. Original: Rack={$originalRack}, Shelf={$originalShelf}, Bin={$originalBin}. Submitted: Rack={$newRack}, Shelf={$newShelf}, Bin={$newBin}",
                            ]);
                        } catch (\Throwable $e) {}

                        throw new \InvalidArgumentException("Physical storage location (Rack/Shelf/Bin) is locked and immutable once assigned for batch ID {$model->id}. Location mutation denied.");
                    }
                }
            }
        });
    }

    public function getPhysicalLocationDisplayAttribute(): string
    {
        if (!empty($this->rack) || !empty($this->shelf)) {
            $rackStr = $this->rack ?: 'Unassigned';
            $shelfStr = $this->shelf ?: 'Unassigned';
            return "Rack: {$rackStr} | Shelf: {$shelfStr}";
        }
        return "Location Not Assigned";
    }

    public function assignLocation(string $rack, string $shelf, ?string $bin = null): void
    {
        if ($this->is_location_locked && (!empty($this->rack) && $this->rack !== $rack || !empty($this->shelf) && $this->shelf !== $shelf)) {
            throw new \InvalidArgumentException("Physical storage location is locked and cannot be changed.");
        }
        $this->rack = trim($rack);
        $this->shelf = trim($shelf);
        if ($bin !== null) {
            $this->bin = trim($bin);
        }
        $this->is_location_locked = true;
        $this->save();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function deactivator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deactivated_by');
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(BatchPriceHistory::class)->latest();
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(StockAdjustment::class)->latest();
    }

    public function locationStocks(): HasMany
    {
        return $this->hasMany(LocationStock::class, 'batch_id');
    }

    /**
     * Location-scoped Stock Resolver
     */
    public function locationStockFor(int $outletId): LocationStock
    {
        return LocationStock::getOrCreateForBatch($this->id, $outletId);
    }

    public function getStockForOutlet(int $outletId): int
    {
        $ls = $this->locationStocks->firstWhere('outlet_id', $outletId);
        if ($ls) {
            return (int) $ls->physical_qty;
        }
        return (int) LocationStock::where('batch_id', $this->id)->where('outlet_id', $outletId)->value('physical_qty') ?: 0;
    }

    public function getAvailableForOutlet(int $outletId): int
    {
        $ls = $this->locationStocks->firstWhere('outlet_id', $outletId);
        if ($ls) {
            return $ls->available_qty;
        }
        $lsRow = LocationStock::where('batch_id', $this->id)->where('outlet_id', $outletId)->first();
        return $lsRow ? $lsRow->available_qty : 0;
    }

    /**
     * Increment stock for a specific outlet safely
     */
    public function incrementLocationStock(int $outletId, int $qty): void
    {
        $ls = $this->locationStockFor($outletId);
        $ls->increment('physical_qty', $qty);
        
        // Sync legacy stock_qty column with total across all locations
        $total = LocationStock::where('batch_id', $this->id)->sum('physical_qty');
        $this->update(['stock_qty' => $total]);
    }

    /**
     * Decrement stock for a specific outlet safely
     */
    public function decrementLocationStock(int $outletId, int $qty): void
    {
        $ls = $this->locationStockFor($outletId);
        if ($qty > $ls->physical_qty) {
            throw new \InvalidArgumentException("Insufficient physical stock for batch {$this->batch_no} at outlet ID {$outletId}. Requested: {$qty}, Available: {$ls->physical_qty}");
        }
        $ls->decrement('physical_qty', $qty);
        
        // Sync legacy stock_qty column with total across all locations
        $total = LocationStock::where('batch_id', $this->id)->sum('physical_qty');
        $this->update(['stock_qty' => $total]);
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->isExpired();
    }

    public function isExpired(): bool
    {
        return !empty($this->expiry_date) && strtotime($this->expiry_date) < strtotime('today');
    }

    public function isExpiringSoon(): bool
    {
        if (empty($this->expiry_date)) return false;
        $expTime = strtotime($this->expiry_date);
        $today = strtotime('today');
        $sixMonths = strtotime('+6 months');
        return $expTime >= $today && $expTime <= $sixMonths;
    }

    public function isLowStock(int $outletId = 1): bool
    {
        $min = $this->product ? ($this->product->min_stock_level ?? 10) : 10;
        $qty = $this->getStockForOutlet($outletId);
        return $qty > 0 && $qty <= $min;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    public function scopeInStock($query)
    {
        return $query->where('stock_qty', '>', 0);
    }

    public function scopeZeroStock($query)
    {
        return $query->where('stock_qty', '=', 0);
    }
}
