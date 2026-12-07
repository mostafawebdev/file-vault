<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Delivery extends Model
{
    /** @use HasFactory<\Database\Factories\DeliveryFactory> */
    use HasFactory;

    protected $fillable = [
        'title', 'client_name', 'client_email', 'message', 'expires_at',
        'max_downloads', 'download_count', 'password_hash', 'revoked_at',
    ];

    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'max_downloads' => 'integer',
            'download_count' => 'integer',
        ];
    }

    public function files(): HasMany
    {
        return $this->hasMany(DeliveryFile::class)->orderBy('id');
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(Download::class)->latest('downloaded_at');
    }

    public function uploadRequests(): HasMany
    {
        return $this->hasMany(UploadRequest::class);
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function hasExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isLocked(): bool
    {
        return filled($this->password_hash);
    }

    public function isUsedUp(): bool
    {
        return $this->max_downloads !== null && $this->download_count >= $this->max_downloads;
    }

    /** Why this link cannot be used right now, or null when it can. */
    public function blockReason(): ?string
    {
        return match (true) {
            $this->isRevoked() => 'This link has been withdrawn.',
            $this->hasExpired() => 'This link expired on '.$this->expires_at->format('j M Y, H:i').'.',
            $this->isUsedUp() => 'This link reached its download limit of '.$this->max_downloads.'.',
            default => null,
        };
    }

    public function totalBytes(): int
    {
        return (int) $this->files->sum('size_bytes');
    }

    public function humanTotal(): string
    {
        $bytes = (float) $this->totalBytes();

        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($bytes < 1024 || $unit === 'GB') {
                return $unit === 'B' ? (int) $bytes.' B' : round($bytes, 1)." {$unit}";
            }

            $bytes /= 1024;
        }

        return round($bytes, 1).' GB';
    }

    public function shortCode(): string
    {
        return strtoupper(Str::substr(hash('sha256', (string) $this->id), 0, 6));
    }

    /** @param  Builder<Delivery>  $query */
    public function scopeLive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at')->where('expires_at', '>', now());
    }
}
