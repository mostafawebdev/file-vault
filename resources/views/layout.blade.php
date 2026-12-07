<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Deliveries') · {{ config('app.name', 'Relay') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@auth
    <header class="topbar">
        <a class="brand" href="{{ route('deliveries.index') }}">
            <span class="brand-mark">RL</span>
            <span>{{ config('app.name', 'Relay') }}</span>
        </a>

        <nav class="nav">
            <a href="{{ route('deliveries.index') }}" class="{{ request()->routeIs('deliveries.*') ? 'is-active' : '' }}">Deliveries</a>
            <a href="{{ route('uploads.index') }}" class="{{ request()->routeIs('uploads.*') ? 'is-active' : '' }}">Upload requests</a>
        </nav>

        <div class="topbar-right">
            <span class="who">{{ auth()->user()->name }}</span>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-quiet btn-small">Sign out</button>
            </form>
        </div>
    </header>
@endauth

<main class="shell @guest shell-narrow @endguest">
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

    @yield('content')
</main>
</body>
</html>
