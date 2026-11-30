@extends('layouts.dashboard')

@section('title', 'User Management')

@section('content')
    <section class="admin-layout">
        <div class="page-intro">
            <p class="eyebrow">Accounts</p>
            <p>Review Farmer and Provider accounts, contact details, and dashboard access.</p>
        </div>

        <div class="panel">
            <div class="admin-list-toolbar">
                <form class="admin-filter-form" method="GET" action="{{ route('admin.users.index') }}" data-user-filter-form>
                    <input type="search" name="search" value="{{ old('search', $filters['search'] ?? '') }}" placeholder="Search users" aria-label="Search users" data-user-filter-search>
                    <select name="role" aria-label="Filter users by role" data-user-filter-role>
                        <option value="all" @selected(($filters['role'] ?? 'all') === 'all')>All Roles</option>
                        <option value="provider" @selected(($filters['role'] ?? 'all') === 'provider')>Provider</option>
                        <option value="user" @selected(($filters['role'] ?? 'all') === 'user')>Farmer</option>
                    </select>
                </form>
            </div>

            <div class="table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Location</th>
                            <th>Contact Information</th>
                            <th>Registered</th>
                            <th>Total Stars</th>
                            <th>Role</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td>
                                    <div class="admin-user-table-identity">
                                        @if ($user->profile_photo_path)
                                            <img class="admin-user-table-avatar" src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="">
                                        @else
                                            <span class="admin-user-table-avatar admin-user-table-avatar-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                        @endif
                                        <span>{{ $user->name }}</span>
                                    </div>
                                </td>
                                <td>{{ $user->address ?: '—' }}</td>
                                <td>
                                    <div class="admin-profile-location-contact">
                                        <span>{{ $user->contact_number ?: 'No phone number provided' }}</span>
                                        <small>{{ $user->email }}</small>
                                    </div>
                                </td>
                                <td>{{ $user->created_at->format('M j, Y') }}</td>
                                <td>
                                    @if ($user->role === 'provider' && $user->provider_ratings_count > 0)
                                        <span class="admin-rating-value" title="Total stars from farmer ratings">★ {{ number_format((float) $user->provider_ratings_total, 0) }}</span>
                                    @elseif ($user->role === 'user' && $user->farmer_ratings_count > 0)
                                        <span class="admin-rating-value" title="Total stars from provider ratings">★ {{ number_format((float) $user->farmer_ratings_total, 0) }}</span>
                                    @else
                                        <span class="admin-rating-empty">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-{{ $user->role === 'admin' ? 'success' : ($user->role === 'provider' ? 'primary' : 'neutral') }}">
                                        {{ $user->role === 'user' ? 'Farmer' : ucfirst($user->role) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="admin-user-actions">
                                        @if (auth()->id() === $user->id)
                                            <span class="badge badge-neutral">Current</span>
                                        @endif
                                        @if (auth()->id() !== $user->id)
                                            <button class="btn btn-danger btn-sm" type="button" data-open-modal="delete-user-{{ $user->id }}" aria-label="Delete account for {{ $user->name }}" title="Delete account">🗑</button>
                                        @endif
                                        <button class="btn btn-outline btn-sm" type="button" data-open-modal="user-details-{{ $user->id }}">View Details</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty-state">No users found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="pagination-wrap">{{ $users->links() }}</div>
            @endif

            @foreach ($users as $user)
                <div class="modal hidden" id="user-details-{{ $user->id }}" role="dialog" aria-modal="true" aria-labelledby="user-details-title-{{ $user->id }}">
                    <div class="modal-backdrop" data-close-modal="user-details-{{ $user->id }}" aria-hidden="true"></div>
                    <section class="modal-dialog admin-user-detail-modal">
                        <button class="modal-close admin-user-detail-close" type="button" data-close-modal="user-details-{{ $user->id }}" aria-label="Close account details">×</button>
                        @if ($user->profile_photo_path)
                            <img class="admin-user-detail-image" src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="Profile photo of {{ $user->name }}">
                        @else
                            <div class="admin-user-detail-image admin-user-detail-placeholder" role="img" aria-label="Profile photo placeholder for {{ $user->name }}">
                                {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                            </div>
                        @endif
                        <h3 id="user-details-title-{{ $user->id }}">Account Details</h3>
                        <dl class="admin-user-details">
                            <div><dt>Full name</dt><dd>{{ $user->name }}</dd></div>
                            <div><dt>Username</dt><dd>{{ $user->username ?: 'Not set' }}</dd></div>
                            <div><dt>Email</dt><dd>{{ $user->email }}</dd></div>
                            <div><dt>Role</dt><dd>{{ $user->role === 'user' ? 'Farmer' : ucfirst($user->role) }}</dd></div>
                            <div><dt>Contact number</dt><dd>{{ $user->contact_number ?: 'Not set' }}</dd></div>
                            <div><dt>Address / location</dt><dd>{{ $user->address ?: 'Not set' }}</dd></div>
                            <div><dt>Registered</dt><dd>{{ $user->created_at->format('M j, Y') }}</dd></div>
                            @if ($user->role === 'provider')
                                <div><dt>Equipment rating</dt><dd>{{ $user->equipment_reviews_received_count > 0 ? number_format((float) $user->equipment_reviews_received_avg_rating, 1).' / 5' : 'No ratings yet' }}</dd></div>
                            @endif
                        </dl>
                    </section>
                </div>
                @if (auth()->id() !== $user->id)
                    <div class="modal hidden" id="delete-user-{{ $user->id }}" role="dialog" aria-modal="true" aria-labelledby="delete-user-title-{{ $user->id }}">
                        <div class="modal-backdrop" data-close-modal="delete-user-{{ $user->id }}" aria-hidden="true"></div>
                        <section class="modal-dialog">
                            <div class="modal-header">
                                <h3 id="delete-user-title-{{ $user->id }}">Delete account?</h3>
                                <button class="modal-close" type="button" data-close-modal="delete-user-{{ $user->id }}" aria-label="Close delete confirmation">×</button>
                            </div>
                            <p>Permanently delete {{ $user->name }}'s account and profile photo? Accounts with rental or marketplace history cannot be deleted. This cannot be undone.</p>
                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}">
                                @csrf
                                @method('DELETE')
                                <div class="modal-actions">
                                    <button class="btn btn-outline" type="button" data-close-modal="delete-user-{{ $user->id }}">Cancel</button>
                                    <button class="btn btn-danger" type="submit">Delete Account</button>
                                </div>
                            </form>
                        </section>
                    </div>
                @endif
            @endforeach
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        const userFilterForm = document.querySelector('[data-user-filter-form]');
        const userSearchInput = userFilterForm?.querySelector('[data-user-filter-search]');
        const userRoleFilter = userFilterForm?.querySelector('[data-user-filter-role]');
        let userSearchTimeout;

        userSearchInput?.addEventListener('input', () => {
            window.clearTimeout(userSearchTimeout);
            userSearchTimeout = window.setTimeout(() => userFilterForm.requestSubmit(), 300);
        });

        userRoleFilter?.addEventListener('change', () => userFilterForm.requestSubmit());
    </script>
@endpush
