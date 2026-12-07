@extends('layout')

@section('title', $delivery->title)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $delivery->title }}</h1>
            <p class="muted">
                {{ $delivery->client_name }}
                @if ($delivery->client_email) · {{ $delivery->client_email }} @endif
                · expires {{ $delivery->expires_at->format('j M Y, H:i') }}
            </p>
        </div>
        <div class="page-actions">
            @if ($delivery->isRevoked())
                <form method="post" action="{{ route('deliveries.restore', $delivery) }}">
                    @csrf
                    <button type="submit" class="btn btn-small">Make live again</button>
                </form>
            @else
                <form method="post" action="{{ route('deliveries.revoke', $delivery) }}">
                    @csrf
                    <button type="submit" class="btn btn-small">Withdraw link</button>
                </form>
            @endif
            <form method="post" action="{{ route('deliveries.destroy', $delivery) }}"
                  onsubmit="return confirm('Delete this delivery and its files?');">
                @csrf
                @method('delete')
                <button type="submit" class="btn btn-danger btn-small">Delete</button>
            </form>
        </div>
    </div>

    <div class="split">
        <div>
            <section class="card">
                <div class="card-head">
                    <h2>Files</h2>
                    <span class="muted small">{{ $delivery->files->count() }} files · {{ $delivery->humanTotal() }}</span>
                </div>

                @forelse ($delivery->files as $file)
                    <div class="file-row">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span class="file-icon">{{ strtoupper(pathinfo($file->original_name, PATHINFO_EXTENSION) ?: 'FILE') }}</span>
                            <div>
                                <strong>{{ $file->original_name }}</strong>
                                <div class="muted small">{{ $file->humanSize() }} · downloaded {{ $file->download_count }} {{ \Illuminate\Support\Str::plural('time', $file->download_count) }}</div>
                            </div>
                        </div>
                        <div class="page-actions">
                            <a class="btn btn-small" href="{{ route('deliveries.files.download', [$delivery, $file]) }}">Download</a>
                            <form method="post" action="{{ route('deliveries.files.destroy', [$delivery, $file]) }}"
                                  onsubmit="return confirm('Remove this file from the delivery?');">
                                @csrf
                                @method('delete')
                                <button type="submit" class="btn btn-danger btn-small">Remove</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="empty">No files yet.</p>
                @endforelse

                <form method="post" action="{{ route('deliveries.files.store', $delivery) }}" enctype="multipart/form-data"
                      class="page-actions" style="margin-top: 16px;">
                    @csrf
                    <input type="file" name="file" required>
                    <button type="submit" class="btn btn-small">Add a file</button>
                </form>
            </section>

            <section class="card">
                <div class="card-head">
                    <h2>Downloads</h2>
                    <span class="muted small">
                        {{ $delivery->download_count }} total
                        @if ($delivery->max_downloads) · limit {{ $delivery->max_downloads }} @endif
                    </span>
                </div>

                @forelse ($delivery->downloads as $download)
                    <div class="file-row">
                        <div>
                            <strong>{{ $download->file?->original_name ?? 'deleted file' }}</strong>
                            <div class="muted small">
                                {{ $download->downloaded_at->format('j M Y, H:i') }} ·
                                <span class="mono">{{ substr($download->ip_hash, 0, 10) }}…</span>
                            </div>
                        </div>
                        <span class="muted small">{{ \Illuminate\Support\Str::limit($download->user_agent, 40) }}</span>
                    </div>
                @empty
                    <p class="empty">Nobody has downloaded anything yet. The link has not been used.</p>
                @endforelse
            </section>
        </div>

        <div>
            <section class="card">
                <div class="card-head"><h2>Client link</h2></div>

                <p class="muted small">
                    Signed, and it expires with the delivery. Send it however you like; there is nothing to log in to.
                </p>

                <div class="link-box">
                    <input type="text" readonly value="{{ $link }}" onclick="this.select();">
                    <a class="btn btn-small" href="{{ $link }}" target="_blank" rel="noopener">Open</a>
                </div>

                <div class="card-head" style="margin-top: 18px;"><h2>State</h2></div>
                <p>
                    @if ($delivery->isRevoked())
                        <span class="badge badge-bad">Withdrawn</span>
                    @elseif ($delivery->hasExpired())
                        <span class="badge badge-idle">Expired</span>
                    @elseif ($delivery->isUsedUp())
                        <span class="badge badge-warn">Download limit reached</span>
                    @else
                        <span class="badge badge-ok">Live</span>
                    @endif
                    @if ($delivery->isLocked())
                        <span class="badge badge-accent">Password protected</span>
                    @endif
                </p>

                @if ($delivery->message)
                    <div class="card-head" style="margin-top: 18px;"><h2>Message</h2></div>
                    <p class="muted small" style="white-space: pre-wrap;">{{ $delivery->message }}</p>
                @endif
            </section>

            <section class="card">
                <div class="card-head"><h2>Upload requests</h2></div>

                @forelse ($delivery->uploadRequests as $uploadRequest)
                    <div class="file-row">
                        <div>
                            <a href="{{ route('uploads.show', $uploadRequest) }}">{{ $uploadRequest->title }}</a>
                            <div class="muted small">{{ $uploadRequest->uploads()->count() }} of {{ $uploadRequest->max_files }} files</div>
                        </div>
                        <span class="badge {{ $uploadRequest->isOpen() ? 'badge-ok' : 'badge-idle' }}">
                            {{ $uploadRequest->isOpen() ? 'Open' : 'Closed' }}
                        </span>
                    </div>
                @empty
                    <p class="muted small">No upload request for this client yet.</p>
                @endforelse

                <form method="post" action="{{ route('uploads.store') }}" class="stack" style="margin-top: 14px;">
                    @csrf
                    <input type="hidden" name="title" value="Files for: {{ $delivery->title }}">
                    <input type="hidden" name="client_name" value="{{ $delivery->client_name }}">
                    <input type="hidden" name="expires_at" value="{{ now()->addDays(14)->format('Y-m-d H:i:s') }}">
                    <input type="hidden" name="max_files" value="5">
                    <button type="submit" class="btn btn-small">Ask {{ $delivery->client_name }} for files</button>
                </form>
            </section>
        </div>
    </div>
@endsection
