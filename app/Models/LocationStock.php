<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocationStock extends Model
{
    use HasFactory;

    protected $table = 'location_stocks';

    protected $fillable = [
        'batch_id',
        'outlet_id',
        'physical_qty',
        'reserved_qty',
        'rack',
        'shelf',
        'bin',
        'is_location_locked',
    ];

    protected $casts = [
        'physical_qty' => 'integer',
        'reserved_qty' => 'integer',
        'is_location_locked' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::updating(function (LocationStock $model) {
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
                                'outlet_id' => $model->outlet_id,
                                'module' => 'Stock Location Lock',
                                'action' => 'MUTATION_REJECTED',
                                'description' => "Attempted unauthorized mutation of locked physical location for stock ID {$model->id}. Original: Rack={$originalRack}, Shelf={$originalShelf}, Bin={$originalBin}. Submitted: Rack={$newRack}, Shelf={$newShelf}, Bin={$newBin}",
                            ]);
                        } catch (\Throwable $e) {}

                        throw new \InvalidArgumentException("Physical storage location (Rack/Shelf) is locked and immutable once assigned for stock ID {$model->id}. Location mutation denied.");
                    }
                }
            }
        });
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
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

    /**
     * Authoritative Available Quantity Formula
     * available_qty = max(0, physical_qty - reserved_qty)
     */
    public function getAvailableQtyAttribute(): int
    {
        return max(0, (int) $this->physical_qty - (int) $this->reserved_qty);
    }

    /**
     * Helper to retrieve or create a location stock row atomically
     */
    public static function getOrCreateForBatch(int $batchId, int $outletId): self
    {
        return static::firstOrCreate(
            ['batch_id' => $batchId, 'outlet_id' => $outletId],
            ['physical_qty' => 0, 'reserved_qty' => 0]
        );
    }
}
