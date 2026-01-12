<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalonManager extends Model
{
    use HasFactory;

    protected $fillable = [
        'salon_id',
        'user_id',
        'role', // manager
    ];
}
