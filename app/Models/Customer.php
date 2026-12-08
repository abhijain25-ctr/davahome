<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = [
        'name', 'phone', 'email', 'address', 'doctor_id', 'group_id',
        'gender', 'age', 'created_by', 'updated_by'
    ];

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function group()
    {
        return $this->belongsTo(CustomerGroup::class, 'group_id');
    }

    public function tags()
    {
        return $this->belongsToMany(CustomerTag::class, 'customer_tag_assignments', 'customer_id', 'tag_id')
                    ->withTimestamps();
    }

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    public function deliveryAddresses()
    {
        return $this->hasMany(DeliveryAddress::class);
    }

    public function deliveryOrders()
    {
        return $this->hasMany(DeliveryOrder::class);
    }

    public function webProfile()
    {
        return $this->hasOne(CustomerWebProfile::class);
    }

    public function onlineOrders()
    {
        return $this->hasMany(OnlineOrder::class);
    }
}
