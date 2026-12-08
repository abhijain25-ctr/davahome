<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Outlet extends Model
{
    protected $fillable = [
        'store_code',
        'store_name',
        'store_type',
        'franchise_status',
        'franchise_code',
        'franchise_owner',
        'legal_entity',
        'territory_area',
        'status',
        'address_line_1',
        'address_line_2',
        'city',
        'state',
        'pincode',
        'mobile',
        'landline',
        'email',
        'gstin',
        'state_of_supply',
        'fssai_no',
        'drug_license_20',
        'drug_license_21',
        'drug_license_20_valid_until',
        'drug_license_21_valid_until',
        'agreement_start_date',
        'agreement_end_date',
        'renewal_date',
        'one_time_fee',
        'mandatory_procurement',
        'credit_terms_days',
        'security_deposit',
    ];

    protected $casts = [
        'mandatory_procurement' => 'boolean',
        'one_time_fee' => 'float',
        'security_deposit' => 'float',
        'agreement_start_date' => 'date',
        'agreement_end_date' => 'date',
        'renewal_date' => 'date',
    ];

    public function staff()
    {
        return $this->hasMany(Staff::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function pharmacistUser()
    {
        return $this->hasOne(User::class)->where('role', 'pharmacist');
    }

    public function royaltyRules()
    {
        return $this->hasMany(FranchiseRoyaltyRule::class, 'outlet_id');
    }

    public function activeRoyaltyRule()
    {
        return $this->hasOne(FranchiseRoyaltyRule::class, 'outlet_id')->where('is_active', true)->latest('id');
    }

    public function settlements()
    {
        return $this->hasMany(FranchiseSettlement::class, 'outlet_id');
    }

    public function franchiseLedgers()
    {
        return $this->hasMany(FranchiseLedger::class, 'outlet_id');
    }

    public function isWarehouse(): bool
    {
        return strtolower($this->store_type ?? '') === 'warehouse' || $this->id === 1;
    }

    public function isFranchise(): bool
    {
        return strtolower($this->store_type ?? '') === 'franchise';
    }

    public function isRetail(): bool
    {
        return !$this->isWarehouse() && !$this->isFranchise();
    }

    public function isMandatoryProcurement(): bool
    {
        return $this->isFranchise() && ($this->mandatory_procurement ?? true);
    }

    public function canPerformExternalProcurement(): bool
    {
        if (!$this->isFranchise()) {
            return true; // Company-owned stores follow normal procurement rules
        }
        return !$this->isMandatoryProcurement();
    }

    public function canTransitionStatusTo(string $targetStatus): bool
    {
        $current = strtoupper($this->franchise_status ?? 'DRAFT');
        $target = strtoupper($targetStatus);

        if ($current === $target) return true;

        $allowedTransitions = [
            'DRAFT' => ['UNDER_REVIEW', 'TERMINATED'],
            'UNDER_REVIEW' => ['APPROVED', 'DRAFT', 'TERMINATED'],
            'APPROVED' => ['ACTIVE', 'TERMINATED'],
            'ACTIVE' => ['SUSPENDED', 'EXPIRED', 'TERMINATED'],
            'SUSPENDED' => ['ACTIVE', 'TERMINATED'],
            'EXPIRED' => ['ACTIVE', 'TERMINATED'],
            'TERMINATED' => [] // Terminated is permanent
        ];

        return in_array($target, $allowedTransitions[$current] ?? []);
    }

    public function scopeWarehouse($query)
    {
        return $query->where(function ($q) {
            $q->where('store_type', 'Warehouse')
              ->orWhere('id', 1);
        });
    }

    public function scopeRetail($query)
    {
        return $query->where('store_type', 'Retail');
    }

    public function scopeFranchise($query)
    {
        return $query->where('store_type', 'Franchise');
    }
}
