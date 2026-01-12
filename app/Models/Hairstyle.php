<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hairstyle extends Model
{
    use HasFactory;

    protected $fillable = [
        'salon_id', 'name', 'description', 'photos', 'price', 'duration_minutes', 'is_active'
    ];

    protected $casts = [
        'photos' => 'array',
        'is_active' => 'boolean',
    ];
}
