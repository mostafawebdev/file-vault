<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\DeliveryFile;
use App\Services\FileVault;
use App\Services\PublicAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicDeliveryController extends Controller
{
    public function __construct(
        private readonly FileVault $vault,
        private readonly PublicAccess $access,
    ) {
    }

    public function show(Request $request, Delivery $delivery): View|RedirectResponse
    {
        $this->access->ensureDeliveryUsable($delivery);

        if ($delivery->isLocked() && ! $request->session()->get($this->unlockKey($delivery))) {
            return view('public.locked', ['delivery' => $delivery]);
        }

        return view('public.delivery', [
            'delivery' => $delivery->load('files'),
            'links' => $delivery->files->mapWithKeys(
                fn (DeliveryFile $file) => [$file->id => $this->vault->fileLink($delivery, $file)]
            ),
        ]);
    }

    public function unlock(Request $request, Delivery $delivery): RedirectResponse
    {
        $this->access->ensureDeliveryUsable($delivery);

        $validated = $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($validated['password'], (string) $delivery->password_hash)) {
            return back()->withErrors(['password' => 'That password does not open this delivery.']);
        }

        $request->session()->put($this->unlockKey($delivery), true);

        return redirect($this->vault->link($delivery));
    }

    public function download(Request $request, Delivery $delivery, DeliveryFile $file): StreamedResponse
    {
        $this->access->ensureDeliveryUsable($delivery);

        abort_unless($file->delivery_id === $delivery->id, 404);

        if ($delivery->isLocked() && ! $request->session()->get($this->unlockKey($delivery))) {
            abort(403, 'This delivery is password protected.');
        }

        abort_unless(Storage::disk(FileVault::DISK)->exists($file->stored_path), 404);

        $this->vault->recordDownload($delivery, $file, $request);

        return Storage::disk(FileVault::DISK)->download($file->stored_path, $file->original_name);
    }

    private function unlockKey(Delivery $delivery): string
    {
        return 'delivery.'.$delivery->id.'.unlocked';
    }
}
