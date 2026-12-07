<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UploadRequest extends Model
{
    /** @use HasFactory<\Database\Factories\UploadRequestFactory> */
    use HasFactory;

    protected $fillable = ['delivery_id', 'title', 'client_name', 'note', 'expires_at', 'max_files', 'revoked_at'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'max_files' => 'integer',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function uploads(): HasMany
    {
        return $this->hasMany(ClientUpload::class)->latest('uploaded_at');
    }

    public function isOpen(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }

    public function remainingSlots(): int
    {
        return max(0, $this->max_files - $this->uploads()->count());
    }

    public function blockReason(): ?string
    {
        return match (true) {
            $this->revoked_at !== null => 'This upload link has been withdrawn.',
            $this->expires_at->isPast() => 'This upload link expired on '.$this->expires_at->format('j M Y, H:i').'.',
            $this->remainingSlots() === 0 => 'This link has already taken the '.$this->max_files.' files it was opened for.',
            default => null,
        };
    }
}
