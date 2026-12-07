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
        <p class="muted">This delivery is password protected. Enter the password you were sent separately.</p>

        @if ($errors->any())
            <div class="errors" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post"
              action="{{ URL::temporarySignedRoute('public.delivery.unlock', $delivery->expires_at, ['delivery' => $delivery->id]) }}"
              class="stack">
            @csrf
            <label>
                <span>Password</span>
                <input type="password" name="password" required autofocus>
            </label>
            <button type="submit" class="btn btn-primary">Open delivery</button>
        </form>
    </div>
</div>
</body>
</html>
