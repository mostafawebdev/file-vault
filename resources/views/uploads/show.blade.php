@extends('layout')

@section('title', $uploadRequest->title)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $uploadRequest->title }}</h1>
            <p class="muted">
                {{ $uploadRequest->client_name }} · up to {{ $uploadRequest->max_files }} files
                · expires {{ $uploadRequest->expires_at->format('j M Y, H:i') }}
            </p>
        </div>
        <div class="page-actions">
            @if ($uploadRequest->isOpen())
                <form method="post" action="{{ route('uploads.revoke', $uploadRequest) }}">
                    @csrf
                    <button type="submit" class="btn btn-small">Withdraw link</button>
                </form>
            @endif
        </div>
    </div>

    <div class="split">
        <div>
            <section class="card">
                <div class="card-head">
                    <h2>Uploaded files</h2>
                    <span class="muted small">{{ $uploadRequest->uploads->count() }} of {{ $uploadRequest->max_files }}</span>
                </div>

                @forelse ($uploadRequest->uploads as $upload)
                    <div class="file-row">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span class="file-icon">{{ strtoupper(pathinfo($upload->original_name, PATHINFO_EXTENSION) ?: 'FILE') }}</span>
                            <div>
                                <strong>{{ $upload->original_name }}</strong>
                                <div class="muted small">{{ $upload->humanSize() }} · {{ $upload->uploaded_at->format('j M Y, H:i') }}</div>
                            </div>
                        </div>
                        <a class="btn btn-small" href="{{ route('uploads.download', $upload) }}">Download</a>
                    </div>
                @empty
                    <p class="empty">The client has not uploaded anything yet.</p>
                @endforelse
            </section>
        </div>

        <div>
            <section class="card">
                <div class="card-head"><h2>Client link</h2></div>

                <p class="muted small">Signed and expiring, same as a delivery link. It stops accepting files when it expires or fills up.</p>

                <div class="link-box">
                    <input type="text" readonly value="{{ $link }}" onclick="this.select();">
                    <a class="btn btn-small" href="{{ $link }}" target="_blank" rel="noopener">Open</a>
                </div>

                @if ($uploadRequest->note)
                    <div class="card-head" style="margin-top: 18px;"><h2>Note to the client</h2></div>
                    <p class="muted small" style="white-space: pre-wrap;">{{ $uploadRequest->note }}</p>
                @endif
            </section>
        </div>
    </div>
@endsection
