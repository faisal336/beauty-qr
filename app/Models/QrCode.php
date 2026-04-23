<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class QrCode extends Model
{
    protected $fillable = [
        'restaurant_id',
        'label',
        'slug',
        'scan_count',
        'is_active',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'scan_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (QrCode $qr) {
            if (blank($qr->slug)) {
                $qr->slug = static::generateUniqueSlug();
            }
        });
    }

    public static function generateUniqueSlug(): string
    {
        do {
            $slug = strtolower(Str::random(10));
        } while (static::where('slug', $slug)->exists());

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function scans(): HasMany
    {
        return $this->hasMany(QrScan::class);
    }

    public function scanUrl(): string
    {
        return url('/qr/' . $this->slug);
    }
}
