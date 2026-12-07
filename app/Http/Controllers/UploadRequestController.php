<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadRequestForm;
use App\Models\ClientUpload;
use App\Models\UploadRequest;
use App\Services\FileVault;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UploadRequestController extends Controller
{
    public function __construct(private readonly FileVault $vault)
    {
    }

    public function index(): View
    {
        return view('uploads.index', [
            'requests' => UploadRequest::query()
                ->withCount('uploads')
                ->orderByDesc('created_at')
                ->paginate(12),
            'inbox' => ClientUpload::query()->with('request')->latest('uploaded_at')->limit(6)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'client_name' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:2000'],
            'expires_at' => ['required', 'date', 'after:now'],
            'max_files' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $uploadRequest = UploadRequest::create($validated);

        return redirect()
            ->route('uploads.show', $uploadRequest)
            ->with('status', 'Upload request created. Send the link to the client.');
    }

    public function show(UploadRequest $uploadRequest): View
    {
        $uploadRequest->load('uploads');

        return view('uploads.show', [
            'uploadRequest' => $uploadRequest,
            'link' => $this->vault->uploadLink($uploadRequest),
        ]);
    }

    public function revoke(UploadRequest $uploadRequest): RedirectResponse
    {
        $uploadRequest->update(['revoked_at' => now()]);

        return back()->with('status', 'Upload link withdrawn.');
    }

    public function download(ClientUpload $upload): StreamedResponse
    {
        abort_unless(Storage::disk(FileVault::DISK)->exists($upload->stored_path), 404);

        return Storage::disk(FileVault::DISK)->download($upload->stored_path, $upload->original_name);
    }
}
