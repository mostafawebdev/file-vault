@extends('layout')

@section('title', 'Upload requests')

@section('content')
    <div class="page-head">
        <div>
            <h1>Upload requests</h1>
            <p class="muted">A link you send when you need files from the client rather than the other way round.</p>
        </div>
    </div>

    <div class="split">
        <div>
            <section class="card">
                <div class="card-head"><h2>Open requests</h2></div>

                @if ($requests->isEmpty())
                    <p class="empty">Nothing requested yet.</p>
                @else
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Request</th>
                                <th>Client</th>
                                <th class="num">Files</th>
                                <th>Expires</th>
                                <th>State</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($requests as $request)
                                <tr>
                                    <td><a href="{{ route('uploads.show', $request) }}"><strong>{{ $request->title }}</strong></a></td>
                                    <td class="nowrap">{{ $request->client_name }}</td>
                                    <td class="num">{{ $request->uploads_count }} / {{ $request->max_files }}</td>
                                    <td class="nowrap">{{ $request->expires_at->format('j M') }}</td>
                                    <td class="nowrap">
                                        <span class="badge {{ $request->isOpen() ? 'badge-ok' : 'badge-idle' }}">
                                            {{ $request->isOpen() ? 'Open' : 'Closed' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>

            {{ $requests->links() }}
        </div>

        <div>
            <section class="card">
                <div class="card-head"><h2>Ask for files</h2></div>

                <form method="post" action="{{ route('uploads.store') }}" class="stack">
                    @csrf

                    <label>
                        <span>What you need</span>
                        <input type="text" name="title" required maxlength="160" value="{{ old('title') }}" placeholder="Logo source files">
                    </label>

                    <label>
                        <span>Client name</span>
                        <input type="text" name="client_name" required maxlength="120" value="{{ old('client_name') }}">
                    </label>

                    <label>
                        <span>Note to the client</span>
                        <textarea name="note" rows="3" maxlength="2000">{{ old('note') }}</textarea>
                    </label>

                    <label>
                        <span>Link expires</span>
                        <input type="datetime-local" name="expires_at" required value="{{ old('expires_at', now()->addDays(14)->format('Y-m-d\TH:i')) }}">
                    </label>

                    <label>
                        <span>How many files</span>
                        <input type="number" name="max_files" min="1" max="50" value="{{ old('max_files', 5) }}" required>
                    </label>

                    <button type="submit" class="btn btn-primary btn-small">Create request</button>
                </form>
            </section>

            <section class="card">
                <div class="card-head"><h2>Latest uploads</h2></div>

                @forelse ($inbox as $upload)
                    <div class="file-row">
                        <div>
                            <strong>{{ $upload->original_name }}</strong>
                            <div class="muted small">
                                {{ $upload->request?->client_name }} · {{ $upload->humanSize() }} ·
                                {{ $upload->uploaded_at->diffForHumans() }}
                            </div>
                        </div>
                        <a class="btn btn-small" href="{{ route('uploads.download', $upload) }}">Download</a>
                    </div>
                @empty
                    <p class="muted small">No client uploads yet.</p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
