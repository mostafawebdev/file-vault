<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>This link is closed</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="public-shell">
    <div class="public-brand">
        <span class="brand-mark">RL</span>
        <span>{{ config('app.name', 'Relay') }}</span>
    </div>

    <div class="public-card">
        <h1>This link is closed</h1>
        <p class="muted">{{ $exception->getMessage() ?: 'This link is no longer available.' }}</p>
        <p>Ask whoever sent it for a fresh one. Files are kept until the sender deletes the delivery.</p>
    </div>
</div>
</body>
</html>
