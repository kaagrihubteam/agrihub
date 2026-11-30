@extends('layouts.dashboard')

@section('title', 'Activity Logs')

@section('content')
    <section class="admin-layout">
        <div class="page-intro">
            <p class="eyebrow">System history</p>
            <h2>Activity Logs</h2>
            <p>Read-only history of successful changes made by authenticated accounts.</p>
        </div>

        <div class="panel">
            <div class="admin-list-toolbar">
                <form class="admin-filter-form" method="GET" action="{{ route('admin.activity-logs.index') }}">
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search account or activity">
                    <select name="role" aria-label="Filter activity by role">
                        <option value="all" @selected(($filters['role'] ?? 'all') === 'all')>All roles</option>
                        <option value="user" @selected(($filters['role'] ?? 'all') === 'user')>Customer</option>
                        <option value="provider" @selected(($filters['role'] ?? 'all') === 'provider')>Provider</option>
                        <option value="admin" @selected(($filters['role'] ?? 'all') === 'admin')>Admin</option>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                </form>
            </div>

            <div class="table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr><th>Date &amp; Time</th><th>Account</th><th>Activity</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td>{{ $log->created_at->format('M j, Y g:i A') }}</td>
                                <td>{{ $log->user_name }}<br><span>{{ $log->role === 'user' ? 'Customer' : ucfirst($log->role) }}</span></td>
                                <td>
                                    {{ $log->description }}
                                    @if ($log->subject_type && $log->subject_id)
                                        <span>({{ $log->subject_type }} #{{ $log->subject_id }})</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty-state">No activity has been recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="pagination-wrap">{{ $logs->links() }}</div>
            @endif
        </div>
    </section>
@endsection
