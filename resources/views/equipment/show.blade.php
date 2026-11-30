@extends('layouts.dashboard')

@section('title', 'Explore')

@section('content')
    @php
        $equipmentImages = [
            'Corn Planter' => 'Corn Planter.jpg',
            'Disc Plow' => 'DiscPlow.jpg',
            'Field Sprayer' => 'FieldSprayer.jpg',
            'Grain Dryer' => 'Grain Dryer.jpg',
            'Harvester' => 'Harvester.jpg',
            'Rice Harvester' => 'Harvester.jpg',
            'Rotary Tiller' => 'Rotary Tiller.jpg',
            'Tractor' => 'Tractor.jpg',
            'Utility Tractor' => 'Utility Tractor.jpeg',
            'Water Pump' => 'Water Pump.jpg',
        ];
        $image = $equipment->image ?: ($equipmentImages[$equipment->name] ?? null);
        $isAvailableToday = ! $equipment->isUnavailableOn(today()->toDateString());
        $quantityUnitLabel = in_array(strtolower($equipment->price_type), ['hc', 'hr'], true)
            ? strtolower($equipment->price_type)
            : strtoupper($equipment->price_type);
    @endphp
    <div class="equipment-detail-heading">
        <div>
            <h2>{{ $equipment->name }}</h2>
            <p>{{ $equipment->location }} · Listed by {{ $equipment->provider->name }}</p>
        </div>
        <a class="btn btn-outline btn-sm" href="{{ route('equipment.index') }}">← Back to Explore</a>
    </div>

    <section class="equipment-detail-layout">
        <div class="panel equipment-detail-media">
            @if ($image)
                <img src="{{ asset('images/agrihub/'.$image) }}" alt="{{ $equipment->name }}">
            @else
                <div class="equipment-detail-placeholder">No equipment image available</div>
            @endif
        </div>
        <div class="panel equipment-detail-info">
            <h3>Equipment Information</h3>
            <dl class="equipment-detail-list">
                <div><dt>Equipment</dt><dd>{{ $equipment->name }}</dd></div>
                <div><dt>Category</dt><dd>{{ $equipment->category }}</dd></div>
                <div><dt>Location</dt><dd>{{ $equipment->location }}</dd></div>
                <div><dt>Provider</dt><dd>{{ $equipment->provider->name }}</dd></div>
                <div><dt>Rental Rate</dt><dd>₱{{ number_format((float) $equipment->daily_rate, 2) }} / {{ $equipment->price_type }}</dd></div>
                <div class="customer-service-description"><dt>Availability</dt><dd>{{ $isAvailableToday ? 'Available' : 'Unavailable' }}</dd></div>
            </dl>
            <p class="equipment-detail-description">{{ $equipment->description }}</p>

            @auth
                @if (auth()->user()->role === 'user')
                    @if ($isAvailableToday)
                        <form class="form-card compact-form" id="booking-request" method="POST" action="{{ route('bookings.store', $equipment) }}" data-booking-form data-daily-rate="{{ $equipment->daily_rate }}">
                            @csrf
                            <h2>Booking Details</h2>
                            <label for="booking-farm-location">Farm Location</label>
                            <input id="booking-farm-location" type="text" name="farm_location" maxlength="255" value="{{ old('farm_location') }}" required>
                            <label for="booking-quantity">Quantity ({{ $quantityUnitLabel }})</label>
                            <input id="booking-quantity" type="number" name="quantity" min="1" step="1" value="{{ old('quantity') }}" required>
                            <label for="booking-start-date">Start Date</label>
                            <input id="booking-start-date" type="date" name="start_date" min="{{ now()->toDateString() }}" value="{{ old('start_date') }}" required>
                            <label for="booking-customer-note">Additional Notes (Optional)</label>
                            <textarea id="booking-customer-note" name="customer_note" rows="3" maxlength="1000">{{ old('customer_note') }}</textarea>
                            <strong class="customer-booking-total">Total: <span data-booking-total aria-live="polite">₱0.00</span></strong>
                            <strong class="customer-nearby-rate">Rental Rate: ₱{{ number_format((float) $equipment->daily_rate, 2) }} / {{ $equipment->price_type }}</strong>
                            <button class="btn btn-primary" type="submit">Send booking request</button>
                            <small>The provider must confirm your request. No payment is collected here.</small>
                        </form>
                    @else
                        <p class="alert alert-info">This listing is currently unavailable.</p>
                    @endif
                    <form class="form-card compact-form" id="message-provider" method="POST" action="{{ route('messages.start', $equipment) }}">
                        @csrf
                        <h2>Message the provider</h2>
                        <label for="provider-message-body">Your message</label>
                        <textarea id="provider-message-body" name="body" rows="3" maxlength="2000" required>{{ old('body') }}</textarea>
                        <button class="btn btn-secondary" type="submit">Send message</button>
                    </form>
                @elseif (auth()->id() === $equipment->provider_id)
                    <a class="btn btn-primary" href="{{ route('provider.equipment.edit', $equipment) }}">Manage your listing</a>
                @endif
            @else
                <a class="btn btn-primary" href="{{ route('login') }}">Log in to book or message</a>
            @endauth
        </div>
    </section>
@endsection
