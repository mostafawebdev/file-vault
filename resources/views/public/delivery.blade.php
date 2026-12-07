<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $delivery->title }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="public-shell">
    <div class="public-brand">
        <span class="brand-mark">RL</span>
        <span>{{ config('app.name', 'Relay') }}</span>
    </div>

    <div class="public-card">
        <h1>{{ $delivery->title }}</h1>
        <p class="muted">
            For {{ $delivery->client_name }} · link expires {{ $delivery->expires_at->format('j M Y, H:i') }}
            @if ($delivery->max_downloads)
                · {{ max(0, $delivery->max_downloads - $delivery->download_count) }} downloads left
            @endif
        </p>

        @if ($delivery->message)
            <p style="white-space: pre-wrap;">{{ $delivery->message }}</p>
        @endif

        <div style="margin-top: 18px;">
            @forelse ($delivery->files as $file)
                <div class="file-row">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span class="file-icon">{{ strtoupper(pathinfo($file->original_name, PATHINFO_EXTENSION) ?: 'FILE') }}</span>
                        <div>
                            <strong>{{ $file->original_name }}</strong>
                            <div class="muted small">{{ $file->humanSize() }}</div>
                        </div>
                    </div>
                    <a class="btn btn-primary btn-small" href="{{ $links[$file->id] }}">Download</a>
                </div>
            @empty
                <p class="empty">There are no files in this delivery yet.</p>
            @endforelse
        </div>
    </div>

    <p class="muted small" style="margin-top: 18px;">
        This link stops working on {{ $delivery->expires_at->format('j M Y') }}. If you need it again after that,
        ask for a fresh one.
    </p>
</div>
</body>
</html>
