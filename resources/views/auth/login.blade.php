@extends('layout')

@section('title', 'Sign in')

@section('content')
    <div class="auth-card">
        <h1>Relay</h1>
        <p class="muted">Send a client a link that expires, and see when they open it.</p>

        <form method="post" action="{{ route('login') }}" class="stack">
            @csrf
            <label>
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email', 'nour@relay.example') }}" required autofocus>
                @error('email') <em class="field-error">{{ $message }}</em> @enderror
            </label>
            <label>
                <span>Password</span>
                <input type="password" name="password" required>
                @error('password') <em class="field-error">{{ $message }}</em> @enderror
            </label>
            <button type="submit" class="btn btn-primary">Sign in</button>
        </form>

        <p class="demo-hint">
            Seeded demo account: <code>nour@relay.example</code> with password <code>password</code>.
            Every client, file and download in the demo is invented.
        </p>
    </div>
@endsection
