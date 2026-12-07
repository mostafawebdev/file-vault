@extends('layout')

@section('title', 'New delivery')

@section('content')
    <div class="page-head">
        <div>
            <h1>New delivery</h1>
            <p class="muted">Files are stored privately. The client only ever sees a signed link that stops working when it expires.</p>
        </div>
    </div>

    <form method="post" action="{{ route('deliveries.store') }}" enctype="multipart/form-data" class="card">
        @csrf

        <div class="form-grid">
            <label class="span-2">
                <span>Title</span>
                <input type="text" name="title" required maxlength="160" value="{{ old('title') }}" placeholder="Brand refresh, round two">
                @error('title') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label>
                <span>Client name</span>
                <input type="text" name="client_name" required maxlength="120" value="{{ old('client_name') }}">
                @error('client_name') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label>
                <span>Client email <em class="help">(optional, for your own records)</em></span>
                <input type="email" name="client_email" maxlength="160" value="{{ old('client_email') }}" placeholder="hello@client.example">
                @error('client_email') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label class="span-2">
                <span>Message to the client <em class="help">(shown above the files)</em></span>
                <textarea name="message" rows="3" maxlength="2000">{{ old('message') }}</textarea>
                @error('message') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label>
                <span>Link expires</span>
                <input type="datetime-local" name="expires_at" required value="{{ old('expires_at', now()->addDays(7)->format('Y-m-d\TH:i')) }}">
                @error('expires_at') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label>
                <span>Download limit <em class="help">(optional)</em></span>
                <input type="number" name="max_downloads" min="1" max="1000" value="{{ old('max_downloads') }}" placeholder="Leave empty for unlimited">
                @error('max_downloads') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label>
                <span>Password <em class="help">(optional)</em></span>
                <input type="text" name="password" minlength="4" maxlength="72" value="{{ old('password') }}" placeholder="Send it separately">
                @error('password') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label>
                <span>Files</span>
                <input type="file" name="files[]" multiple required>
                @error('files') <em class="field-error">{{ $message }}</em> @enderror
                @error('files.*') <em class="field-error">{{ $message }}</em> @enderror
            </label>
        </div>

        <div class="page-actions" style="margin-top: 20px;">
            <button type="submit" class="btn btn-primary">Create delivery</button>
            <a class="btn btn-quiet" href="{{ route('deliveries.index') }}">Cancel</a>
        </div>
    </form>
@endsection
