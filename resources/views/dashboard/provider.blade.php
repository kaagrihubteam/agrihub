@extends('layouts.dashboard')

@section('title', 'Provider Dashboard')

@section('content')
    <section class="provider-dashboard">
        <div class="page-intro provider-page-intro">
            <p class="eyebrow">Provider workspace</p>
            <h2>Dashboard Overview</h2>
            <p>Manage your equipment listings, rental requests, and customer conversations.</p>
        </div>
        <section class="stat-grid provider-stat-grid" aria-label="Your provider statistics">
            <article class="stat-card">
                <span class="admin-stat-icon" aria-hidden="true">🚜</span>
                <div class="num">{{ $stats['activeListings'] }}</div>
                <div class="label">Active Listings</div>
            </article>
            <article class="stat-card accent">
                <span class="admin-stat-icon" aria-hidden="true">📅</span>
                <div class="num">{{ $stats['pendingRequests'] }}</div>
                <div class="label">Pending Requests</div>
            </article>
            <article class="stat-card warn">
                <span class="admin-stat-icon" aria-hidden="true">💰</span>
                <div class="num">₱{{ number_format((float) $stats['totalEarnings'], 2) }}</div>
                <div class="label">Total Earnings</div>
            </article>
        </section>

        <section class="panel" aria-label="Quick actions">
            <div class="toolbar"><h3 class="dashboard-section-title">Quick Actions</h3></div>
            <div class="actions">
                <button class="btn btn-outline" type="button" data-open-modal="add-machinery-modal">+ Add Machinery Equipment</button>
                <button class="btn btn-outline" type="button" data-open-modal="add-transportation-modal">+ Add Transportation Service</button>
                <a class="btn btn-outline" href="{{ route('bookings.index') }}">Manage Bookings</a>
                <a class="btn btn-outline" href="{{ route('provider.equipment.index') }}">View Listings</a>
                <a class="btn btn-outline" href="{{ route('messages.index') }}">View Messages</a>
            </div>
        </section>
        @include('provider.partials.add-listing-modals')

        <section class="panel">
            <div class="nearby-services-heading">
                <h3>Recent Booking Requests</h3>
                <span>{{ $recentBookingRequests->count() }} pending</span>
            </div>
            @if ($recentBookingRequests->isNotEmpty())
                <ul class="recent-farmers-list">
                    @foreach ($recentBookingRequests as $request)
                        <li class="recent-farmer-item">
                            <div>
                                <strong>{{ $request['customerName'] }}</strong>
                                <span>{{ $request['listingType'] }}: {{ $request['listingName'] }}</span>
                                <span>Requested {{ $request['requestedAt']->format('M j, Y') }} - Service date {{ $request['serviceDate'] }}</span>
                            </div>
                            <a class="btn btn-outline btn-sm" href="{{ route($request['routeName']) }}">View Request</a>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="empty-state small">No recent booking requests.</div>
            @endif
        </section>
        <section class="panel">
            <div class="nearby-services-heading">
                <h3>Recent Customer Messages</h3>
                <a href="{{ route('messages.index') }}" class="btn btn-outline btn-sm">View Messages</a>
            </div>
            @if ($recentMessages->isNotEmpty())
                <ul class="recent-farmers-list">
                    @foreach ($recentMessages as $message)
                        <li class="recent-farmer-item">
                            <div>
                                <strong>{{ $message->conversation->customer->name }}</strong>
                                <span>{{ \Illuminate\Support\Str::limit($message->body, 100) }}</span>
                            </div>
                            <a class="btn btn-outline btn-sm" href="{{ route('messages.show', $message->conversation) }}">Open Conversation</a>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="empty-state small">No customer messages yet.</div>
            @endif
        </section>
    </section>

@endsection
