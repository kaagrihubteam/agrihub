@extends('layouts.dashboard')

@section('title', 'Home')

@section('content')
    <section class="customer-home">
        <div class="page-intro customer-page-intro">
            <p class="eyebrow">Customer workspace</p>
            <h2>Home Dashboard</h2>
        </div>
        <form class="service-search" method="GET" action="{{ route('user.dashboard') }}" data-farmer-service-search-form>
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
            'showEquipmentModals' => true,
            'showEquipmentDetailsModal' => true,
            'showTransportationServiceNames' => true,
        ])

        @if ($equipment->isNotEmpty())
            <div class="panel empty-state service-empty" data-farmer-search-empty hidden>No equipment matches your search.</div>
        @endif

        <p class="customer-home-explore-more">
            Click <a href="{{ route('equipment.index') }}">EXPLORE</a> to view more available services nearby.
        </p>

    </section>
@endsection

@push('scripts')
    <script>
        const farmerSearchForm = document.querySelector('[data-farmer-service-search-form]');
        const farmerServiceSearch = farmerSearchForm?.querySelector('[data-farmer-service-search]');
        const farmerLocationSearch = farmerSearchForm?.querySelector('[data-farmer-location-search]');
        const farmerEquipmentCards = [...document.querySelectorAll('.customer-home .customer-nearby-card')];
        const farmerNearbyServicesHeading = document.querySelector('[data-nearby-services-heading]');
        const farmerSearchEmpty = document.querySelector('[data-farmer-search-empty]');

        const filterFarmerEquipment = () => {
            const serviceQuery = farmerServiceSearch?.value.trim().toLocaleLowerCase() ?? '';
            const locationQuery = farmerLocationSearch?.value.trim().toLocaleLowerCase() ?? '';
            let visibleCount = 0;

            farmerEquipmentCards.forEach((card) => {
                const serviceSearchText = card.dataset.serviceSearch?.toLocaleLowerCase()
                    ?? card.querySelector('h4')?.textContent.toLocaleLowerCase()
                    ?? '';
                const locationText = card.querySelector('.service-location')?.textContent.toLocaleLowerCase() ?? '';
                const isVisible = serviceSearchText.includes(serviceQuery) && locationText.includes(locationQuery);
                card.hidden = !isVisible;
                visibleCount += Number(isVisible);
            });

            if (farmerNearbyServicesHeading) {
                farmerNearbyServicesHeading.textContent = `Nearby services (${visibleCount})`;
            }

            if (farmerSearchEmpty) {
                farmerSearchEmpty.hidden = visibleCount > 0;
            }
        };

        farmerServiceSearch?.addEventListener('input', filterFarmerEquipment);
        farmerLocationSearch?.addEventListener('input', filterFarmerEquipment);
    </script>
@endpush
