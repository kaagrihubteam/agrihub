@extends('layouts.dashboard')

@section('title', 'Explore')

@section('content')
    <section class="explore-page">
        <form class="service-search" method="GET" action="{{ route('equipment.index') }}" data-farmer-service-search-form>
            <label class="service-search-field">
                <span>🔎 Search service</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search equipment" data-farmer-service-search>
            </label>
            <label class="service-search-field">
                <span>📍 Search location</span>
                <input type="search" name="location" list="nearby-location-options" value="{{ $filters['location'] ?? '' }}" placeholder="All locations" autocomplete="off" data-farmer-location-search>
                <datalist id="nearby-location-options">
                    @foreach ($locations as $location)
                        <option value="{{ $location }}">
                    @endforeach
                </datalist>
            </label>
            <button class="btn btn-primary service-search-button" type="submit">Search</button>
        </form>

        <div class="nearby-services-heading">
            <h3 data-nearby-services-heading>Nearby services ({{ $availableCount }})</h3>
        </div>

        @include('equipment.partials.marketplace-grid', [
            'equipment' => $equipment,
            'nearbyTransportationServices' => $nearbyTransportationServices,
            'showTransportationServiceNames' => true,
        ])

        @if ($availableCount > 0)
            <div class="panel empty-state service-empty" data-farmer-search-empty hidden>No services match your search.</div>
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        const exploreSearchForm = document.querySelector('[data-farmer-service-search-form]');
        const exploreServiceSearch = exploreSearchForm?.querySelector('[data-farmer-service-search]');
        const exploreLocationSearch = exploreSearchForm?.querySelector('[data-farmer-location-search]');
        const exploreServiceCards = [...document.querySelectorAll('.explore-page .customer-nearby-card')];
        const exploreNearbyServicesHeading = document.querySelector('[data-nearby-services-heading]');
        const exploreSearchEmpty = document.querySelector('[data-farmer-search-empty]');

        const filterExploreServices = () => {
            const serviceQuery = exploreServiceSearch?.value.trim().toLocaleLowerCase() ?? '';
            const locationQuery = exploreLocationSearch?.value.trim().toLocaleLowerCase() ?? '';
            let visibleCount = 0;

            exploreServiceCards.forEach((card) => {
                const serviceSearchText = card.dataset.serviceSearch?.toLocaleLowerCase()
                    ?? card.querySelector('h4')?.textContent.toLocaleLowerCase()
                    ?? '';
                const locationText = card.querySelector('.service-location')?.textContent.toLocaleLowerCase() ?? '';
                const isVisible = serviceSearchText.includes(serviceQuery) && locationText.includes(locationQuery);
                card.hidden = !isVisible;
                visibleCount += Number(isVisible);
            });

            if (exploreNearbyServicesHeading) {
                exploreNearbyServicesHeading.textContent = `Nearby services (${visibleCount})`;
            }

            if (exploreSearchEmpty) {
                exploreSearchEmpty.hidden = visibleCount > 0;
            }
        };

        exploreServiceSearch?.addEventListener('input', filterExploreServices);
        exploreLocationSearch?.addEventListener('input', filterExploreServices);
    </script>
@endpush
