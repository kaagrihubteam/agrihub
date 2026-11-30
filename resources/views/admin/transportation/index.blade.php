@extends('layouts.dashboard')

@section('title', 'Transportation Management')

@section('content')
    <section class="admin-layout">
        <div class="page-intro">
            <p class="eyebrow">Service listings</p>
            <h2>Transportation Management</h2>
            <p>Review transportation service listings provided by AgriHub providers.</p>
        </div>

        <div class="panel">
            <div class="admin-equipment-toolbar">
                <form class="admin-filter-form" method="GET" action="{{ route('admin.transportation.index') }}" data-admin-transportation-filter-form>
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search services or providers" aria-label="Search services or providers" data-admin-transportation-filter-search>
                    <select name="availability" aria-label="Filter transportation by availability" data-admin-transportation-filter-availability>
                        <option value="all" @selected(($filters['availability'] ?? 'all') === 'all')>All services</option>
                        <option value="available" @selected(($filters['availability'] ?? 'all') === 'available')>Available</option>
                        <option value="unavailable" @selected(($filters['availability'] ?? 'all') === 'unavailable')>Unavailable</option>
                    </select>
                </form>
            </div>

            <div class="table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Provider</th>
                            <th>Vehicle</th>
                            <th>Service Area</th>
                            <th>Rate</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($services as $service)
                            <tr>
                                <td>
                                    <div class="admin-transportation-service">
                                        @if ($service->image)
                                            <img src="{{ asset('images/agrihub/'.$service->image) }}" alt="">
                                        @else
                                            <span aria-hidden="true">🚚</span>
                                        @endif
                                        <strong>{{ $service->name }}</strong>
                                    </div>
                                </td>
                                <td>
                                    {{ $service->provider->name ?? 'Unknown provider' }}
                                    @php($providerRatingTotal = (int) ($service->provider->provider_ratings_total ?? 0))
                                    @if ($providerRatingTotal > 0)
                                        <span class="admin-rating-value" aria-label="{{ $providerRatingTotal }} total stars">★ {{ $providerRatingTotal }}</span>
                                    @else
                                        <span class="admin-rating-empty">—</span>
                                    @endif
                                </td>
                                <td>{{ $service->vehicle_type }} · {{ $service->capacity }}</td>
                                <td>{{ $service->service_area }}</td>
                                <td>₱{{ number_format((float) $service->rate_per_day, 2) }} / day</td>
                                <td>
                                    <span class="badge badge-{{ $service->is_available ? 'success' : 'neutral' }}">
                                        {{ $service->is_available ? 'Available' : 'Unavailable' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="admin-user-actions">
                                        <button class="btn btn-danger btn-sm" type="button" data-open-modal="delete-admin-transportation-{{ $service->id }}" aria-label="Delete transportation service for {{ $service->name }}" title="Delete service">🗑</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty-state">No transportation services found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($services->hasPages())
                <div class="pagination-wrap">{{ $services->links() }}</div>
            @endif

            @foreach ($services as $service)
                <div class="modal hidden" id="delete-admin-transportation-{{ $service->id }}" role="dialog" aria-modal="true" aria-labelledby="delete-admin-transportation-title-{{ $service->id }}">
                    <div class="modal-backdrop" data-close-modal="delete-admin-transportation-{{ $service->id }}" aria-hidden="true"></div>
                    <section class="modal-dialog">
                        <div class="modal-header">
                            <h3 id="delete-admin-transportation-title-{{ $service->id }}">Delete transportation service?</h3>
                            <button class="modal-close" type="button" data-close-modal="delete-admin-transportation-{{ $service->id }}" aria-label="Close delete confirmation">×</button>
                        </div>
                        <p>Permanently delete {{ $service->name }}? Existing booking history will be kept. This cannot be undone.</p>
                        <form method="POST" action="{{ route('admin.transportation.destroy', $service) }}">
                            @csrf
                            @method('DELETE')
                            <div class="modal-actions">
                                <button class="btn btn-outline" type="button" data-close-modal="delete-admin-transportation-{{ $service->id }}">Cancel</button>
                                <button class="btn btn-danger" type="submit">Delete Service</button>
                            </div>
                        </form>
                    </section>
                </div>
            @endforeach
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        const adminTransportationFilterForm = document.querySelector('[data-admin-transportation-filter-form]');
        const adminTransportationSearchInput = adminTransportationFilterForm?.querySelector('[data-admin-transportation-filter-search]');
        const adminTransportationAvailability = adminTransportationFilterForm?.querySelector('[data-admin-transportation-filter-availability]');
        let adminTransportationSearchTimeout;

        adminTransportationSearchInput?.addEventListener('input', () => {
            window.clearTimeout(adminTransportationSearchTimeout);
            adminTransportationSearchTimeout = window.setTimeout(() => adminTransportationFilterForm.requestSubmit(), 300);
        });

        adminTransportationAvailability?.addEventListener('change', () => adminTransportationFilterForm.requestSubmit());
    </script>
@endpush
