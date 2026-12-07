<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\UploadRequest;

/**
 * Every public route asks this class whether the link still works. The signed
 * URL proves the link was issued; this proves it has not been withdrawn,
 * used up or let go stale since.
 */
class PublicAccess
{
    public function ensureDeliveryUsable(Delivery $delivery): void
    {
        if ($reason = $delivery->blockReason()) {
            abort(410, $reason);
        }
    }

    public function ensureUploadOpen(UploadRequest $request): void
    {
        if ($reason = $request->blockReason()) {
            abort(410, $reason);
        }
    }
}
