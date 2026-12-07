<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientUpload extends Model
{
    protected $fillable = [
        'upload_request_id', 'original_name', 'stored_path', 'size_bytes', 'mime', 'uploader_ip_hash', 'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
            'size_bytes' => 'integer',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(UploadRequest::class, 'upload_request_id');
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
