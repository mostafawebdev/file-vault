<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryFile extends Model
{
    protected $fillable = [
        'delivery_id', 'original_name', 'stored_path', 'size_bytes', 'mime', 'checksum', 'download_count',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'download_count' => 'integer',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(Download::class);
    }

    public function humanSize(): string
    {
        $bytes = $this->size_bytes;

        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($bytes < 1024 || $unit === 'GB') {
                return $unit === 'B' ? "{$bytes} B" : round($bytes, 1)." {$unit}";
            }

            $bytes /= 1024;
        }

        return $bytes.' GB';
    }
}
