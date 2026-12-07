@extends('layout')

@section('title', 'Deliveries')

@section('content')
    <div class="page-head">
        <div>
            <h1>Deliveries</h1>
            <p class="muted">Links that expire on their own, with a count of every download.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-primary" href="{{ route('deliveries.create') }}">New delivery</a>
        </div>
    </div>

    <section class="stats">
        <div class="stat">
            <span class="stat-label">Live links</span>
            <strong class="stat-value">{{ $live }}</strong>
            <span class="stat-note">not revoked, not expired</span>
        </div>
        <div class="stat">
            <span class="stat-label">Downloads this week</span>
            <strong class="stat-value">{{ $downloadsThisWeek }}</strong>
            <span class="stat-note">across every delivery</span>
        </div>
        <div class="stat">
            <span class="stat-label">All deliveries</span>
            <strong class="stat-value">{{ $deliveries->total() }}</strong>
            <span class="stat-note">including expired</span>
        </div>
    </section>

    <section class="card">
        @if ($deliveries->isEmpty())
            <p class="empty">No deliveries yet. The first one takes a minute.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Delivery</th>
                        <th>Client</th>
                        <th class="num">Files</th>
                        <th class="num">Downloads</th>
                        <th>Expires</th>
                        <th>State</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($deliveries as $delivery)
                        <tr>
                            <td>
                                <a href="{{ route('deliveries.show', $delivery) }}"><strong>{{ $delivery->title }}</strong></a>
                                <div class="muted small">{{ $delivery->shortCode() }}</div>
                            </td>
                            <td class="nowrap">{{ $delivery->client_name }}</td>
                            <td class="num">{{ $delivery->files_count }}</td>
                            <td class="num">{{ $delivery->download_count }}</td>
                            <td class="nowrap">{{ $delivery->expires_at->format('j M Y H:i') }}</td>
                            <td class="nowrap">
                                @if ($delivery->isRevoked())
                                    <span class="badge badge-bad">Withdrawn</span>
                                @elseif ($delivery->hasExpired())
                                    <span class="badge badge-idle">Expired</span>
                                @elseif ($delivery->isUsedUp())
                                    <span class="badge badge-warn">Limit reached</span>
                                @else
                                    <span class="badge badge-ok">Live</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    {{ $deliveries->links() }}
@endsection
