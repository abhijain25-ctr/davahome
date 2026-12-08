<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'product_code', 'name', 'composition', 'company_id', 'hsn_code', 'schedule',
        'unit', 'pack_size', 'selling_unit', 'units_per_pack', 'gst_rate', 
        'min_stock_level', 'max_stock_level', 'shortbook_threshold', 'preferred_stock_level',
        'rack_number', 'status', 'drug_class', 'created_by', 'updated_by',
        'is_online_visible', 'slug', 'online_selling_price', 'max_order_quantity',
        'image_path', 'short_description', 'is_prescription_required', 'is_restricted'
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function batches()
    {
        return $this->hasMany(Batch::class);
    }

    public function totalStock()
    {
        return $this->batches()->sum('stock_qty');
    }

    /**
     * Saleable Stock: Sum of stock_qty from active, non-expired batches
     */
    public function saleableStock(): int
    {
        return (int) $this->batches()
            ->where('stock_qty', '>', 0)
            ->whereDate('expiry_date', '>=', now()->startOfDay())
            ->sum('stock_qty');
    }

    public function shortbookHistories()
    {
        return $this->hasMany(ShortbookHistory::class);
    }

    /**
     * Intelligent Default Sale Quantity Helper
     * - Tablet / Capsule / Unit-count pack: number of contained units (e.g. 1x10 -> 10, 1x15 -> 15, 1x100 -> 100)
     * - Bottle / Tube / Cream / Ointment / Syrup / Liquid / Container: 1
     */
    public function getDefaultQtyAttribute(): int
    {
        $packStr = strtolower((string) ($this->pack_size ?? ''));
        $packStr = str_replace(['×', '*'], 'x', $packStr);

        // Liquid / Topical / Container / Bottle / Tube products -> 1
        if (preg_match('/(ml|bottle|gm|gram|tube|\bl\b|kg|suspension|syrup|ointment|drop|cream|gel|lotion|solution|eye)/i', $packStr)) {
            return 1;
        }

        // Format "1x10", "1x15", "1x20", etc.
        if (preg_match('/(\d+)\s*x\s*(\d+)/i', $packStr, $m)) {
            return (int) $m[1] * (int) $m[2];
        }

        // Format "15 Tablets", "10 Capsules", "10 Caps"
        if (preg_match('/(\d+)\s*(tablets?|capsules?|tabs?|caps?|pills?|units?|sachets?|softgels?|caplets?)/i', $packStr, $m)) {
            return (int) $m[1];
        }

        // Pure number "10" or "15"
        if (preg_match('/^(\d+)$/', trim($packStr), $m)) {
            return (int) $m[1];
        }

        if (!empty($this->units_per_pack) && $this->units_per_pack > 0) {
            return (int) $this->units_per_pack;
        }

        return 10;
    }

    /**
     * Units per pack accessor fallback to default_qty parser
     */
    public function getUnitsPerPackAttribute(): int
    {
        if (isset($this->attributes['units_per_pack']) && (int) $this->attributes['units_per_pack'] > 0) {
            return (int) $this->attributes['units_per_pack'];
        }
        return $this->default_qty;
    }
}
