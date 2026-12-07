<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $uploadRequest->title }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="public-shell">
    <div class="public-brand">
        <span class="brand-mark">RL</span>
        <span>{{ config('app.name', 'Relay') }}</span>
    </div>

    @if (session('status'))
        <div class="flash" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="errors" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="public-card">
        <h1>{{ $uploadRequest->title }}</h1>
        <p class="muted">
            For {{ $uploadRequest->client_name }} · up to {{ $uploadRequest->max_files }} files
            · link expires {{ $uploadRequest->expires_at->format('j M Y, H:i') }}
        </p>

        @if ($uploadRequest->note)
            <p style="white-space: pre-wrap;">{{ $uploadRequest->note }}</p>
        @endif

        <form method="post"
              action="{{ URL::temporarySignedRoute('public.upload.store', $uploadRequest->expires_at, ['uploadRequest' => $uploadRequest->id]) }}"
              enctype="multipart/form-data" class="stack">
            @csrf
            <label>
                <span>Files <em class="help">(PDF, images, Office documents or archives, 20 MB each)</em></span>
                <input type="file" name="files[]" multiple required>
            </label>
            <button type="submit" class="btn btn-primary">Upload</button>
        </form>

        @if ($uploads->isNotEmpty())
            <div style="margin-top: 22px;">
                <h2 style="margin-bottom: 8px;">Already uploaded</h2>
                @foreach ($uploads as $upload)
                    <div class="file-row">
                        <div>
                            <strong>{{ $upload->original_name }}</strong>
                            <div class="muted small">{{ $upload->humanSize() }} · {{ $upload->uploaded_at->format('j M, H:i') }}</div>
                        </div>
                        <span class="badge badge-ok">Received</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
</body>
</html>
