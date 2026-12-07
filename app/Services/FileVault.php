<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\DeliveryFile;
use App\Models\Download;
use App\Models\UploadRequest;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Files live on the private disk and only ever leave through a controller.
 * This service owns the two things that make that safe: where a file is
 * stored, and how long a link to it stays valid.
 */
class FileVault
{
    public const DISK = 'local';

    /** @var list<string> */
    public const ALLOWED_MIMES = [
        'application/pdf',
        'application/zip',
        'application/x-zip-compressed',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
        'text/plain',
        'text/csv',
        'application/postscript',
    ];

    /**
     * @return array{original_name:string, stored_path:string, size_bytes:int, mime:string, checksum:string}
     */
    public function store(UploadedFile $file, string $directory): array
    {
        $path = $file->store($directory, self::DISK);

        return [
            'original_name' => $file->getClientOriginalName(),
            'stored_path' => $path,
            'size_bytes' => (int) $file->getSize(),
            'mime' => (string) ($file->getMimeType() ?: 'application/octet-stream'),
            'checksum' => hash_file('sha256', Storage::disk(self::DISK)->path($path)),
        ];
    }

    /** The customer-facing link. It stops working the moment the delivery expires. */
    public function link(Delivery $delivery): string
    {
        return URL::temporarySignedRoute('public.delivery.show', $delivery->expires_at, [
            'delivery' => $delivery->id,
        ]);
    }

    public function fileLink(Delivery $delivery, DeliveryFile $file): string
    {
        return URL::temporarySignedRoute('public.delivery.download', $delivery->expires_at, [
            'delivery' => $delivery->id,
            'file' => $file->id,
        ]);
    }

    public function uploadLink(UploadRequest $request): string
    {
        return URL::temporarySignedRoute('public.upload.show', $request->expires_at, [
            'uploadRequest' => $request->id,
        ]);
    }

    /** Record the download, but keep the visitor's address out of the database. */
    public function recordDownload(Delivery $delivery, DeliveryFile $file, Request $request): Download
    {
        $delivery->increment('download_count');
        $file->increment('download_count');

        return $delivery->downloads()->create([
            'delivery_file_id' => $file->id,
            'ip_hash' => hash('sha256', $request->ip().'|'.config('app.key')),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'downloaded_at' => now(),
        ]);
    }

    public function forget(DeliveryFile $file): void
    {
        Storage::disk(self::DISK)->delete($file->stored_path);
        $file->delete();
    }
}
