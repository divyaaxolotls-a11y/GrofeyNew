<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserGiftClaim extends Model
{
    protected $fillable = ['user_id', 'target_gift_id', 'order_id'];
}