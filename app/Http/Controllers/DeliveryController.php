<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeliveryRequest;
use App\Models\Delivery;
use App\Models\DeliveryFile;
use App\Services\FileVault;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DeliveryController extends Controller
{
    public function __construct(private readonly FileVault $vault)
    {
    }

    public function index(): View
    {
        return view('deliveries.index', [
            'deliveries' => Delivery::query()
                ->withCount('files')
                ->withCount('downloads')
                ->orderByDesc('created_at')
                ->paginate(12),
            'live' => Delivery::query()->live()->count(),
            'downloadsThisWeek' => \App\Models\Download::where('downloaded_at', '>=', now()->subWeek())->count(),
        ]);
    }

    public function create(): View
    {
        return view('deliveries.create');
    }

    public function store(DeliveryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $delivery = Delivery::create([
            'title' => $validated['title'],
            'client_name' => $validated['client_name'],
            'client_email' => $validated['client_email'] ?? null,
            'message' => $validated['message'] ?? null,
            'expires_at' => $validated['expires_at'],
            'max_downloads' => $validated['max_downloads'] ?? null,
            'password_hash' => filled($validated['password'] ?? null) ? bcrypt($validated['password']) : null,
        ]);

        foreach ($request->file('files') as $file) {
            $stored = $this->vault->store($file, 'deliveries/'.$delivery->id);
            $delivery->files()->create($stored);
        }

        return redirect()
            ->route('deliveries.show', $delivery)
            ->with('status', 'Delivery created. Copy the link and send it to the client.');
    }

    public function show(Delivery $delivery): View
    {
        $delivery->load(['files', 'downloads.file', 'uploadRequests' => fn ($q) => $q->latest()]);

        return view('deliveries.show', [
            'delivery' => $delivery,
            'link' => $this->vault->link($delivery),
        ]);
    }

    public function addFile(Request $request, Delivery $delivery): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:20480'],
        ]);

        $stored = $this->vault->store($request->file('file'), 'deliveries/'.$delivery->id);
        $delivery->files()->create($stored);

        return back()->with('status', 'File added.');
    }

    public function destroyFile(Delivery $delivery, DeliveryFile $file): RedirectResponse
    {
        abort_unless($file->delivery_id === $delivery->id, 404);

        $this->vault->forget($file);

        return back()->with('status', 'File removed from the delivery.');
    }

    public function revoke(Delivery $delivery): RedirectResponse
    {
        $delivery->update(['revoked_at' => now()]);

        return back()->with('status', 'Link withdrawn. Anyone holding it now gets a closed page.');
    }

    public function restore(Delivery $delivery): RedirectResponse
    {
        $delivery->update(['revoked_at' => null]);

        return back()->with('status', 'Link live again, if it has not expired.');
    }

    public function destroy(Delivery $delivery): RedirectResponse
    {
        foreach ($delivery->files as $file) {
            Storage::disk(FileVault::DISK)->delete($file->stored_path);
        }

        $delivery->delete();

        return redirect()->route('deliveries.index')->with('status', 'Delivery deleted.');
    }

    public function download(Delivery $delivery, DeliveryFile $file): StreamedResponse
    {
        abort_unless($file->delivery_id === $delivery->id, 404);
        abort_unless(Storage::disk(FileVault::DISK)->exists($file->stored_path), 404);

        return Storage::disk(FileVault::DISK)->download($file->stored_path, $file->original_name);
    }
}
