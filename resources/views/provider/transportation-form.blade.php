@extends('layouts.dashboard')

@section('title', $service->exists ? 'Edit Transportation Service' : 'Add Transportation Service')

@section('content')
    @php
        $isAdminPage = (bool) ($isAdmin ?? false);
        $formAction = $service->exists
            ? ($isAdminPage ? route('admin.transportation.update', $service) : route('provider.transportation.update', $service))
            : route('provider.transportation.store');
        $cancelRoute = $isAdminPage ? route('admin.transportation.index') : route('provider.equipment.index');
    @endphp

    <div class="panel transportation-form-panel">
        <div class="page-intro provider-page-intro">
            <p class="eyebrow">Transportation services</p>
            <h2>{{ $service->exists ? 'Edit Service' : 'Add Transportation Service' }}</h2>
            @if ($service->exists)
                <p>Rates are charged per day. Update this service rate as needed.</p>
            @else
                <p>New services start at ₱{{ number_format((float) $defaultRatePerDay, 2) }} per day. You can adjust the rate for your service.</p>
            @endif
        </div>
        <form class="settings-form" method="POST" action="{{ $formAction }}">
            @csrf
            @if ($service->exists)
                @method('PUT')
            @endif
            <div class="form-grid">
                @if ($isAdminPage)
                    <div class="field">
                        <label for="transport-provider">Provider</label>
                        <select id="transport-provider" name="provider_id" required>
                            <option value="">Select provider</option>
                            @foreach ($providers as $provider)
                                <option value="{{ $provider->id }}" @selected(old('provider_id', $service->provider_id) == $provider->id)>{{ $provider->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="field">
                    <label for="transport-name">Service Name</label>
                    <input id="transport-name" type="text" name="name" value="{{ old('name', $service->name) }}" maxlength="120" required>
                </div>
                <div class="field">
                    <label for="transport-vehicle-type">Vehicle Type</label>
                    <input id="transport-vehicle-type" type="text" name="vehicle_type" value="{{ old('vehicle_type', $service->vehicle_type) }}" maxlength="80" placeholder="e.g. Cargo truck" required>
                </div>
                <div class="field">
                    <label for="transport-capacity">Capacity</label>
                    <input id="transport-capacity" type="text" name="capacity" value="{{ old('capacity', $service->capacity) }}" maxlength="120" placeholder="Confirm with provider" required>
                </div>
                <div class="field">
                    <label for="transport-operator">Operator/Driver (optional)</label>
                    <input id="transport-operator" type="text" name="operator_name" value="{{ old('operator_name', $service->operator_name) }}" maxlength="255">
                </div>
                <div class="field">
                    <label for="transport-area">Service Area</label>
                    <input id="transport-area" type="text" name="service_area" value="{{ old('service_area', $service->service_area) }}" maxlength="255" required>
                </div>
                <div class="field">
                    <label for="transport-rate">Rate per Day (₱)</label>
                    <input id="transport-rate" type="number" name="rate_per_day" value="{{ old('rate_per_day', $service->rate_per_day) }}" min="0.01" max="999999" step="0.01" required>
                </div>
                <fieldset class="field transportation-image-field">
                    <legend>Vehicle Photo</legend>
                    <div class="transportation-image-options">
                        <label class="transportation-image-option transportation-image-none">
                            <input type="radio" name="image" value="" @checked(old('image', $service->image) === null)>
                            <span>No photo</span>
                        </label>
                        @foreach ($vehicleOptions as $option)
                            <label class="transportation-image-option">
                                <input type="radio" name="image" value="{{ $option['image'] }}" @checked(old('image', $service->image) === $option['image'])>
                                <img src="{{ asset('images/agrihub/'.$option['image']) }}" alt="">
                                <span>{{ $option['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                @if ($service->exists)
                    <div class="field">
                        <label for="transport-availability">Availability</label>
                        <select id="transport-availability" name="is_available" required>
                            <option value="1" @selected((string) old('is_available', (int) $service->is_available) === '1')>Available</option>
                            <option value="0" @selected((string) old('is_available', (int) $service->is_available) === '0')>Unavailable</option>
                        </select>
                    </div>
                @endif
                <div class="field listing-description">
                    <label for="transport-description">Description</label>
                    <textarea id="transport-description" name="description" rows="4" maxlength="2000" required>{{ old('description', $service->description) }}</textarea>
                </div>
            </div>
            <div class="add-equipment-actions">
                <button class="btn btn-primary" type="submit">{{ $isAdminPage ? 'Update Transportation Service' : ($service->exists ? 'Save Changes' : 'Add Service') }}</button>
                <a class="btn btn-secondary" href="{{ $cancelRoute }}">Cancel</a>
            </div>
        </form>
    </div>
@endsection
