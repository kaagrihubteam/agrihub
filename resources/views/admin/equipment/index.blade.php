@extends('layouts.dashboard')

@section('title', 'Equipment Management')

@section('content')
    <section class="admin-layout">
        <div class="page-intro">
            <p class="eyebrow">Inventory</p>
            <p>Review active listings, equipment availability, and provider-owned inventory. <strong>{{ $listingCount }} total listings.</strong></p>
        </div>

        <div class="panel">
            <div class="admin-equipment-toolbar">
                <form class="admin-filter-form" method="GET" action="{{ route('admin.equipment.index') }}" data-admin-equipment-filter-form>
                    <input type="search" name="search" value="{{ old('search', $filters['search'] ?? '') }}" placeholder="Search equipment or provider" aria-label="Search equipment or providers" data-admin-equipment-filter-search>
                    <select name="availability" aria-label="Filter equipment by availability" data-admin-equipment-filter-availability>
                        <option value="all" @selected(($filters['availability'] ?? 'all') === 'all')>All listings</option>
                        <option value="available" @selected(($filters['availability'] ?? 'all') === 'available')>Available</option>
                        <option value="unavailable" @selected(($filters['availability'] ?? 'all') === 'unavailable')>Unavailable</option>
                    </select>
                </form>
            </div>

            <div class="table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Equipment</th>
                            <th>Category</th>
                            <th>Registered</th>
                            <th>Provider</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($equipment as $item)
                            <tr>
                                <td>
                                    <div class="admin-equipment-service">
                                        @if ($item->image)
                                            <img src="{{ asset('images/agrihub/'.$item->image) }}" alt="{{ $item->name }}">
                                        @else
                                            <span aria-hidden="true">🚜</span>
                                        @endif
                                        <div>
                                            <strong>{{ $item->name }}</strong><br>
                                            <small>{{ $item->location }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $item->category }}</td>
                                <td>{{ $item->created_at->format('M j, Y') }}</td>
                                <td>
                                    {{ $item->provider->name ?? 'Unknown provider' }}
                                    @php($providerRatingTotal = (int) ($item->provider->provider_ratings_total ?? 0))
                                    @if ($providerRatingTotal > 0)
                                        <span class="admin-rating-value" aria-label="{{ $providerRatingTotal }} total stars">(★ {{ $providerRatingTotal }})</span>
                                    @else
                                        <span class="admin-rating-empty">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-{{ $item->is_available ? 'success' : 'neutral' }}">
                                        {{ $item->is_available ? 'Available' : 'Unavailable' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="admin-user-actions">
                                        <button class="btn btn-danger btn-sm" type="button" data-open-modal="delete-admin-equipment-{{ $item->id }}" aria-label="Delete equipment listing for {{ $item->name }}" title="Delete listing">🗑</button>
                                        <button class="btn btn-outline btn-sm" type="button" data-open-modal="admin-equipment-details-{{ $item->id }}">View Details</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        @if ($equipment->isEmpty())
                            <tr>
                                <td colspan="6" class="empty-state">No equipment found.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            @if ($equipment->hasPages())
                <div class="pagination-wrap">{{ $equipment->links() }}</div>
            @endif

            @foreach ($equipment as $item)
                <div class="modal hidden admin-equipment-detail-modal" id="admin-equipment-details-{{ $item->id }}" role="dialog" aria-modal="true" aria-labelledby="admin-equipment-title-{{ $item->id }}">
                    <div class="modal-backdrop" data-close-modal="admin-equipment-details-{{ $item->id }}" aria-hidden="true"></div>
                    <section class="modal-dialog admin-equipment-modal">
                        <button class="modal-close admin-equipment-close" type="button" data-close-modal="admin-equipment-details-{{ $item->id }}" aria-label="Close equipment details">×</button>
                        @if ($item->image)
                            <img class="admin-equipment-modal-image" src="{{ asset('images/agrihub/'.$item->image) }}" alt="{{ $item->name }}">
                        @else
                            <div class="admin-equipment-modal-image admin-equipment-placeholder" aria-hidden="true">🚜</div>
                        @endif
                        <h3 id="admin-equipment-title-{{ $item->id }}">{{ $item->name }}</h3>
                        @php($providerRatingTotal = (int) ($item->provider->provider_ratings_total ?? 0))
                        <dl class="admin-user-details">
                            <div><dt>Category</dt><dd>{{ $item->category }}</dd></div>
                            <div><dt>Registered</dt><dd>{{ $item->created_at->format('M j, Y') }}</dd></div>
                            <div><dt>Date purchased</dt><dd>{{ $item->purchase_date?->format('M j, Y') ?? 'Not recorded' }}</dd></div>
                            <div>
                                <dt>Provider</dt>
                                <dd>
                                    {{ $item->provider->name ?? 'Unknown provider' }}
                                    @if ($providerRatingTotal > 0)
                                        <span class="admin-rating-value" aria-label="{{ $providerRatingTotal }} total stars">(★ {{ $providerRatingTotal }})</span>
                                    @else
                                        <span class="admin-rating-empty">—</span>
                                    @endif
                                </dd>
                            </div>
                            <div><dt>Location</dt><dd>{{ $item->location }}</dd></div>
                            <div><dt>Operator</dt><dd>{{ $item->operator_name ?: 'Not provided' }}</dd></div>
                            <div><dt>Rental rate</dt><dd>₱{{ number_format((float) $item->daily_rate, 2) }} / {{ $item->price_type }}</dd></div>
                            <div><dt>Status</dt><dd>{{ $item->is_available ? 'Available' : 'Unavailable' }}</dd></div>
                            <div><dt>Description</dt><dd>{{ $item->description ?: 'No description provided' }}</dd></div>
                        </dl>
                    </section>
                </div>
                <div class="modal hidden" id="delete-admin-equipment-{{ $item->id }}" role="dialog" aria-modal="true" aria-labelledby="delete-admin-equipment-title-{{ $item->id }}">
                    <div class="modal-backdrop" data-close-modal="delete-admin-equipment-{{ $item->id }}" aria-hidden="true"></div>
                    <section class="modal-dialog">
                        <div class="modal-header">
                            <h3 id="delete-admin-equipment-title-{{ $item->id }}">Delete equipment?</h3>
                            <button class="modal-close" type="button" data-close-modal="delete-admin-equipment-{{ $item->id }}" aria-label="Close delete confirmation">×</button>
                        </div>
                        <p>Permanently delete {{ $item->name }}? Existing booking history will be kept. This cannot be undone.</p>
                        <form method="POST" action="{{ route('admin.equipment.destroy', $item) }}">
                            @csrf
                            @method('DELETE')
                            <div class="modal-actions">
                                <button class="btn btn-outline" type="button" data-close-modal="delete-admin-equipment-{{ $item->id }}">Cancel</button>
                                <button class="btn btn-danger" type="submit">Delete Equipment</button>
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
        const adminEquipmentFilterForm = document.querySelector('[data-admin-equipment-filter-form]');
        const adminEquipmentSearchInput = adminEquipmentFilterForm?.querySelector('[data-admin-equipment-filter-search]');
        const adminEquipmentAvailability = adminEquipmentFilterForm?.querySelector('[data-admin-equipment-filter-availability]');
        let adminEquipmentSearchTimeout;

        adminEquipmentSearchInput?.addEventListener('input', () => {
            window.clearTimeout(adminEquipmentSearchTimeout);
            adminEquipmentSearchTimeout = window.setTimeout(() => adminEquipmentFilterForm.requestSubmit(), 1000);
        });

        adminEquipmentAvailability?.addEventListener('change', () => adminEquipmentFilterForm.requestSubmit());
    </script>
@endpush
