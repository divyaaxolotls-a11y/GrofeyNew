<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PincodeDeliveryCharge extends Model
{
    protected $fillable = [
        'pincode',
        'city',
        'normal_charge',
        'quick_charge',
         'price',  
        'is_active',
    ];
}