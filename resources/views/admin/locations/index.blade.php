@extends('layouts.dashboard')

@section('title', 'Location Management')

@section('content')
    <section class="admin-layout">
        <div class="page-intro">
            <p class="eyebrow">Locations</p>
            <p>Manage farmer, provider, and booking destination locations. <strong>{{ $locations->total() }} total locations.</strong></p>
        </div>

        <div class="panel">
            <div class="admin-list-toolbar">
                <form class="admin-filter-form" method="GET" action="{{ route('admin.locations.index') }}" data-location-filter-form>
                    <label class="sr-only" for="location-search">Search Location</label>
                    <input id="location-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search locations" aria-label="Search Location" data-location-filter-search>
                </form>
            </div>

            <div class="table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Location Name</th>
                            <th scope="col">Total Farmer</th>
                            <th scope="col">Total Provider</th>
                            <th scope="col">Total Destination</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($locations as $location)
                            <tr>
                                <td>
                                    <div class="admin-location-name">
                                        <span>{{ $location->name }}</span>
                                        <details class="admin-location-actions">
                                            <summary aria-label="Manage {{ $location->name }}" title="Manage location">⋮</summary>
                                            <div class="admin-location-actions-menu">
                                                <form class="settings-form" method="POST" action="{{ route('admin.locations.update', $location) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <div class="field">
                                                        <label for="location-name-{{ $location->id }}">Location name</label>
                                                        <input id="location-name-{{ $location->id }}" type="text" name="name" value="{{ $location->name }}" maxlength="255" required>
                                                    </div>
                                                    <button class="btn btn-primary btn-sm" type="submit">Save Changes</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.locations.destroy', $location) }}" onsubmit="return confirm('Delete this location?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-warning btn-sm" type="submit">Delete</button>
                                                </form>
                                            </div>
                                        </details>
                                    </div>
                                </td>
                                <td>{{ $location->farmers_count }}</td>
                                <td>{{ $location->providers_count }}</td>
                                <td>{{ $location->equipment_destinations_count + $location->transportation_destinations_count }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty-state">No locations found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($locations->hasPages())
                <div class="pagination-wrap">{{ $locations->links() }}</div>
            @endif
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        const locationFilterForm = document.querySelector('[data-location-filter-form]');
        const locationSearchInput = locationFilterForm?.querySelector('[data-location-filter-search]');
        let locationSearchTimeout;

        locationSearchInput?.addEventListener('input', () => {
            window.clearTimeout(locationSearchTimeout);
            locationSearchTimeout = window.setTimeout(() => locationFilterForm.requestSubmit(), 1000);
        });
    </script>
@endpush
