<?php

namespace App\Http\Controllers;

use App\Models\UploadRequest;
use App\Services\FileVault;
use App\Services\PublicAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicUploadController extends Controller
{
    public function __construct(
        private readonly FileVault $vault,
        private readonly PublicAccess $access,
    ) {
    }

    public function show(UploadRequest $uploadRequest): View
    {
        $this->access->ensureUploadOpen($uploadRequest);

        return view('public.upload', [
            'uploadRequest' => $uploadRequest,
            'uploads' => $uploadRequest->uploads,
        ]);
    }

    public function store(Request $request, UploadRequest $uploadRequest): RedirectResponse
    {
        $this->access->ensureUploadOpen($uploadRequest);

        $validated = $request->validate([
            'files' => ['required', 'array', 'max:'.$uploadRequest->remainingSlots()],
            'files.*' => ['file', 'max:20480', 'mimetypes:'.implode(',', FileVault::ALLOWED_MIMES)],
        ], [
            'files.max' => 'This link only has room for '.$uploadRequest->remainingSlots().' more file(s).',
            'files.*.mimetypes' => 'That file type is not accepted. PDFs, images, Office documents and archives are.',
        ]);

        foreach ($request->file('files') as $file) {
            $stored = $this->vault->store($file, 'uploads/'.$uploadRequest->id);
            $uploadRequest->uploads()->create($stored + [
                'uploader_ip_hash' => hash('sha256', $request->ip().'|'.config('app.key')),
                'uploaded_at' => now(),
            ]);
        }

        return back()->with('status', count($validated['files']).' file(s) uploaded. You can close this page.');
    }
}
