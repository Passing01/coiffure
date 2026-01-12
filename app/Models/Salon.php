<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Salon extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id','name','logo','city','district','lat','lng','address',
        'description','specialties','price_cards','schedule','photos','videos'
    ];

    protected $casts = [
        'specialties' => 'array',
        'price_cards' => 'array',
        'schedule' => 'array',
        'photos' => 'array',
        'videos' => 'array',
    ];
    // Relations
    public function owner() { return $this->belongsTo(\App\Models\User::class, 'owner_id'); }
    public function hairstyles() { return $this->hasMany(\App\Models\Hairstyle::class, 'salon_id'); }
}
