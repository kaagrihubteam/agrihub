@extends('layouts.dashboard')

@section('title', 'Admin Dashboard')

@section('content')
    <section class="admin-dashboard">
        <div class="page-intro">
            <p class="eyebrow">System overview</p>
            <h2>System Overview</h2>
            <p>Manage users, equipment, rentals, and customer conversations from one place.</p>
        </div>

        <div class="stat-grid admin-stat-grid" id="system-overview">
            <span id="user-counts" class="sr-only"></span>
            <a class="stat-card" href="#user-counts">
                <span class="admin-stat-icon" aria-hidden="true">👥</span>
                <div class="num">{{ $counts['customers'] }}</div>
                <div class="label">Active Farmers</div>
            </a>
            <a class="stat-card accent" href="#user-counts">
                <span class="admin-stat-icon" aria-hidden="true">🌾</span>
                <div class="num">{{ $counts['providers'] }}</div>
                <div class="label">Active Providers</div>
            </a>
            <a class="stat-card warn" href="{{ route('equipment.index') }}">
                <span class="admin-stat-icon" aria-hidden="true">🚜</span>
                <div class="num">{{ $counts['equipment'] }}</div>
                <div class="label">Active Equipment</div>
            </a>
            <a class="stat-card" href="{{ route('admin.complaints.index') }}">
                <span class="admin-stat-icon" aria-hidden="true">📣</span>
                <div class="num">{{ $counts['reports'] }}</div>
                <div class="label">Total Reports</div>
            </a>
        </div>

        <section class="panel">
            <div class="toolbar"><h3 class="dashboard-section-title">Quick Actions</h3></div>
            <div class="actions admin-quick-actions">
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline">👥 User Management</a>
                <a href="{{ route('admin.equipment.index') }}" class="btn btn-outline">🚜 Equipment Management</a>
                <a href="{{ route('admin.locations.index') }}" class="btn btn-outline">📍 Location Management</a>
                <a href="{{ route('profile.edit') }}" class="btn btn-outline">⚙ Profile &amp; Settings</a>
            </div>
        </section>

        <section class="panel" id="recent-activity">
            <div class="nearby-services-heading"><h3>Recent Activity</h3></div>
            @if ($recentActivity->isNotEmpty())
                <ol class="admin-activity-list">
                    @foreach ($recentActivity as $activity)
                        <li class="admin-activity-item">
                            <span class="admin-activity-icon" aria-hidden="true">📝</span>
                            <div>
                                <strong>{{ $activity->description }} — {{ $activity->user_name }} ({{ $activity->role === 'user' ? 'Customer' : ucfirst($activity->role) }})</strong>
                                <time datetime="{{ $activity->created_at->toAtomString() }}">{{ $activity->created_at->format('M j, Y g:i A') }}</time>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @else
                <div class="empty-state small">No recent system activity.</div>
            @endif
        </section>
    </section>
@endsection
