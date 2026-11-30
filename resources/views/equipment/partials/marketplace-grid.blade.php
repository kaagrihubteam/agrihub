<div class="service-grid customer-nearby-grid">
    @php
        $showEquipmentModals = $showEquipmentModals ?? true;
        $showEquipmentDetailsModal = $showEquipmentDetailsModal ?? $showEquipmentModals;
        $hasNearbyTransportationServices = isset($nearbyTransportationServices);
        $nearbyTransportationServices = $nearbyTransportationServices ?? collect();
        $showTransportationServiceNames = $showTransportationServiceNames ?? false;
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
        $transportationImages = [
            'Enclosed Cargo Truck' => 'enclosed-cargo-truck.png',
            'Farm Flatbed Truck' => 'farm-flatbed-truck.png',
            'Heavy Flatbed Truck' => 'heavy-flatbed-truck.png',
        ];
    @endphp
    @foreach ($equipment as $item)
        @php
            $image = $item->image ?: ($equipmentImages[$item->name] ?? null);
            $bookingModalId = 'booking-'.$item->id;
            $detailsModalId = 'equipment-details-'.$item->id;
            $isAvailableToday = ! $item->isUnavailableOn(today()->toDateString());
            $providerRatingTotal = (int) ($item->provider->provider_ratings_total ?? 0);
            $quantityUnitLabel = in_array(strtolower($item->price_type), ['hc', 'hr'], true)
                ? strtolower($item->price_type)
                : strtoupper($item->price_type);
        @endphp
        <article class="service-card customer-nearby-card" data-service-search="{{ $item->name }}">
            <div class="customer-nearby-image-wrap">
                @if ($image)
                    <img class="service-image" src="{{ asset('images/agrihub/'.$image) }}" alt="{{ $item->name }}">
                @endif
                <span class="equipment-available{{ $isAvailableToday ? '' : ' equipment-unavailable' }}">{{ $isAvailableToday ? 'Available' : 'Unavailable' }}</span>
            </div>
            <div class="service-card-body">
                <h4>{{ $item->name }}</h4>
                <p>🧰 Category: {{ $item->category }}</p>
                <p class="service-location">📍 Location: {{ $item->location }}</p>
                <p>👤 Provider: {{ $item->provider->name }} (<span aria-label="{{ $providerRatingTotal }} total stars received">★ {{ $providerRatingTotal }}</span>)</p>
                <p>🧑‍🌾 Operator/Driver: {{ $item->operator_name ?: 'Not provided' }}</p>
                <strong class="customer-nearby-rate">Rental Rate: ₱{{ number_format((float) $item->daily_rate, 2) }} / {{ $item->price_type }}</strong>
                <div class="customer-nearby-actions">
                    @auth
                        @if (auth()->user()->role === 'user' && $isAvailableToday)
                            @if ($showEquipmentModals)
                                <button type="button" class="btn btn-primary btn-sm" data-open-modal="{{ $bookingModalId }}">Book Now</button>
                            @else
                                <a class="btn btn-primary btn-sm" href="{{ route('equipment.show', $item) }}#booking-request">Book Now</a>
                            @endif
                        @else
                            <a class="btn btn-primary btn-sm" href="{{ route('equipment.show', $item) }}">View Details</a>
                        @endif
                    @else
                        <a class="btn btn-primary btn-sm" href="{{ route('login') }}">Log in to book</a>
                    @endauth
                    @if ($showEquipmentDetailsModal && auth()->check())
                        <button type="button" class="btn btn-outline btn-sm" data-open-modal="{{ $detailsModalId }}">View Details</button>
                    @else
                        <a class="btn btn-outline btn-sm" href="{{ auth()->check() ? route('equipment.show', $item) : route('login') }}">View Details</a>
                    @endif
                </div>
            </div>
        </article>

        @if ($showEquipmentModals && auth()->check())
            <div id="{{ $bookingModalId }}" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="{{ $bookingModalId }}-title">
                <div class="modal-backdrop" data-close-modal="{{ $bookingModalId }}"></div>
                <div class="modal-dialog customer-booking-dialog">
                    <button type="button" class="modal-close customer-booking-close" data-close-modal="{{ $bookingModalId }}" aria-label="Close">×</button>
                    @if ($image)
                        <img class="customer-booking-image" src="{{ asset('images/agrihub/'.$image) }}" alt="{{ $item->name }}">
                    @endif
                    <div class="customer-booking-info">
                        <p>🔧 <strong>Equipment Name:</strong> {{ $item->name }}</p>
                        <p>📍 <strong>Equipment Location:</strong> {{ $item->location }}</p>
                        <p>🧰 <strong>Category:</strong> {{ $item->category }}</p>
                        <p>👤 <strong>Provider:</strong> {{ $item->provider->name }} (<span aria-label="{{ $providerRatingTotal }} total stars received">★ {{ $providerRatingTotal }}</span>)</p>
                        <p>🧑‍🌾 <strong>Operator/Driver:</strong> {{ $item->operator_name ?: 'Not provided' }}</p>
                        <p class="customer-booking-rate"><strong>Rental Rate:</strong> ₱{{ number_format((float) $item->daily_rate, 2) }} / {{ $item->price_type }}</p>
                    </div>
                    <form id="customer-equipment-booking-form-{{ $item->id }}" class="customer-booking-form" method="POST" action="{{ route('bookings.store', $item) }}" data-booking-form data-daily-rate="{{ $item->daily_rate }}">
                        @csrf
                        <h3 id="{{ $bookingModalId }}-title">Booking Details</h3>
                        <input type="text" name="farm_location" maxlength="255" placeholder="Farm Location" value="{{ old('farm_location') }}" aria-label="Farm Location" required>
                        <input type="number" name="quantity" min="1" step="1" placeholder="Quantity ({{ $quantityUnitLabel }})" value="{{ old('quantity') }}" aria-label="Quantity ({{ $quantityUnitLabel }})" required>
                        <input type="date" name="start_date" min="{{ now()->toDateString() }}" value="{{ old('start_date') }}" aria-label="Start Date" required>
                        <textarea name="customer_note" rows="2" maxlength="1000" placeholder="Additional Notes (Optional)" aria-label="Additional Notes (Optional)">{{ old('customer_note') }}</textarea>
                        <p class="customer-booking-total"><strong>Total: <span data-booking-total aria-live="polite">₱0.00</span></strong></p>
                    </form>
                    <div class="customer-booking-actions">
                        <button type="submit" form="customer-equipment-booking-form-{{ $item->id }}" class="btn btn-primary btn-sm">Confirm</button>
                        <button type="button" class="btn btn-danger btn-sm" data-close-modal="{{ $bookingModalId }}">Cancel</button>
                        <form class="customer-booking-message-form" method="POST" action="{{ route('equipment.conversations.open', $item) }}">
                            @csrf
                            <button type="submit" class="btn btn-sm customer-booking-message-button">Message</button>
                        </form>
                    </div>
                </div>
            </div>

        @endif

        @if ($showEquipmentDetailsModal)
            <div id="{{ $detailsModalId }}" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="{{ $detailsModalId }}-title">
                <div class="modal-backdrop" data-close-modal="{{ $detailsModalId }}"></div>
                <div class="modal-dialog equipment-details-dialog">
                    <button type="button" class="modal-close equipment-details-close" data-close-modal="{{ $detailsModalId }}" aria-label="Close">×</button>
                    <div class="equipment-details-hero">
                        @if ($image)
                            <img src="{{ asset('images/agrihub/'.$image) }}" alt="{{ $item->name }}">
                        @endif
                    </div>
                    <div class="equipment-details-body">
                        <div class="modal-header">
                            <h3 id="{{ $detailsModalId }}-title">{{ $item->name }}</h3>
                        </div>
                        <dl class="equipment-detail-list">
                            <div><dt>Equipment</dt><dd>{{ $item->name }}</dd></div>
                            <div><dt>Equipment Location</dt><dd>{{ $item->location }}</dd></div>
                            <div><dt>Provider</dt><dd>{{ $item->provider->name }}</dd></div>
                            <div><dt>Operator</dt><dd>{{ $item->operator_name ?: 'Not provided' }}</dd></div>
                            <div><dt>Rental Rate</dt><dd>₱{{ number_format((float) $item->daily_rate, 2) }} / {{ $item->price_type }}</dd></div>
                            <div><dt>Model</dt><dd>{{ $item->category }}</dd></div>
                        </dl>
                        <div class="modal-actions customer-service-detail-actions">
                            @auth
                                @if (auth()->user()->role === 'user' && $isAvailableToday)
                                    @if ($showEquipmentModals)
                                        <button type="button" class="btn btn-primary btn-sm" data-close-modal="{{ $detailsModalId }}" data-open-modal="{{ $bookingModalId }}">Book Now</button>
                                    @else
                                        <a href="{{ route('equipment.show', $item) }}#booking-request" class="btn btn-primary btn-sm">Book Now</a>
                                    @endif
                                @endif
                            @else
                                <a class="btn btn-primary btn-sm" href="{{ route('login') }}">Book Now</a>
                            @endauth
                            @auth
                                @if (auth()->user()->role === 'user')
                                    <form class="customer-message-open-form" method="POST" action="{{ route('equipment.conversations.open', $item) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary btn-sm">Message</button>
                                    </form>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">Message</a>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endforeach

    @foreach ($nearbyTransportationServices as $service)
        @php
            $image = $service->image ?: ($transportationImages[$service->vehicle_type] ?? null);
            $providerRatingTotal = (int) ($service->provider->provider_ratings_total ?? 0);
            $bookingModalId = 'transportation-service-booking-'.$service->id;
            $detailsModalId = 'transportation-service-details-'.$service->id;
            $isBookingModalOpen = old('_transportation_service_id') == $service->id;
            $quantityUnitLabel = in_array(strtolower($service->price_type), ['hc', 'hr'], true)
                ? strtolower($service->price_type)
                : strtoupper($service->price_type);
        @endphp
        <article class="service-card customer-nearby-card" data-service-search="{{ $service->name }} {{ $service->vehicle_type }}">
            <div class="customer-nearby-image-wrap">
                @if ($image)
                    <img class="service-image" src="{{ asset('images/agrihub/'.$image) }}" alt="{{ $service->vehicle_type }}">
                @endif
                <span class="equipment-available">Available</span>
            </div>
            <div class="service-card-body">
                <h4>{{ $showTransportationServiceNames ? $service->name : $service->vehicle_type }}</h4>
                <p>🧰 Category: {{ $service->vehicle_type }}</p>
                <p class="service-location">📍 Location: {{ $service->service_area }}</p>
                <p>👤 Provider: {{ $service->provider->name }} (<span aria-label="{{ $providerRatingTotal }} total stars received">★ {{ $providerRatingTotal }}</span>)</p>
                <p>🧑‍🌾 Operator/Driver: {{ $service->operator_name ?: 'Not provided' }}</p>
                <strong class="customer-nearby-rate">Rental Rate: ₱{{ number_format((float) $service->rate_per_day, 2) }} / {{ $service->price_type }}</strong>
                <div class="customer-nearby-actions">
                    @auth
                        @if (auth()->user()->role === 'provider')
                            @if ($service->provider_id === auth()->id())
                                <a class="btn btn-primary btn-sm" href="{{ route('provider.transportation.edit', $service) }}">Manage Info</a>
                            @endif
                        @elseif (auth()->user()->role === 'user')
                            <button type="button" class="btn btn-primary btn-sm" data-open-modal="{{ $bookingModalId }}">Book Now</button>
                        @endif
                    @else
                        <a class="btn btn-primary btn-sm" href="{{ route('login') }}">Book Now</a>
                    @endauth
                    <button type="button" class="btn btn-outline btn-sm" data-open-modal="{{ $detailsModalId }}">View Details</button>
                </div>
            </div>
        </article>

        <div class="modal hidden" id="{{ $detailsModalId }}" role="dialog" aria-modal="true" aria-labelledby="{{ $detailsModalId }}-title">
            <div class="modal-backdrop" data-close-modal="{{ $detailsModalId }}" aria-hidden="true"></div>
            <div class="modal-dialog equipment-details-dialog">
                <button type="button" class="modal-close equipment-details-close" data-close-modal="{{ $detailsModalId }}" aria-label="Close">×</button>
                <div class="equipment-details-hero">
                    @if ($image)
                        <img src="{{ asset('images/agrihub/'.$image) }}" alt="{{ $service->vehicle_type }}">
                    @else
                        <div class="equipment-detail-placeholder" aria-hidden="true">🚚</div>
                    @endif
                </div>
                <div class="equipment-details-body">
                    <div class="modal-header">
                        <h3 id="{{ $detailsModalId }}-title">{{ $service->name }}</h3>
                    </div>
                    <dl class="equipment-detail-list">
                        <div><dt>Transportation Service</dt><dd>{{ $service->name }}</dd></div>
                        <div><dt>Transportation Type</dt><dd>{{ $service->vehicle_type }}</dd></div>
                        <div><dt>Transportation Location</dt><dd>{{ $service->service_area }}</dd></div>
                        <div><dt>Provider</dt><dd>{{ $service->provider->name }} (<span aria-label="{{ $providerRatingTotal }} total stars received">★ {{ $providerRatingTotal }}</span>)</dd></div>
                        <div><dt>Operator/Driver</dt><dd>{{ $service->operator_name ?: 'Not provided' }}</dd></div>
                        <div><dt>Capacity</dt><dd>{{ $service->capacity }}</dd></div>
                        <div><dt>Transportation Rate</dt><dd>₱{{ number_format((float) $service->rate_per_day, 2) }} / {{ $service->price_type }}</dd></div>
                    </dl>
                    <p class="equipment-detail-description">{{ $service->description }}</p>
                    <div class="modal-actions customer-service-detail-actions">
                        @auth
                            @if (auth()->user()->role === 'user')
                                <button type="button" class="btn btn-primary btn-sm" data-close-modal="{{ $detailsModalId }}" data-open-modal="{{ $bookingModalId }}">Book Now</button>
                                <form class="customer-message-open-form" method="POST" action="{{ route('transportation.conversations.open', $service) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-secondary btn-sm">Message</button>
                                </form>
                            @elseif (auth()->user()->role === 'provider' && $service->provider_id === auth()->id())
                                <a class="btn btn-primary btn-sm" href="{{ route('provider.transportation.edit', $service) }}">Manage Service</a>
                            @endif
                        @else
                            <a class="btn btn-primary btn-sm" href="{{ route('login') }}">Book Now</a>
                            <a class="btn btn-secondary btn-sm" href="{{ route('login') }}">Message</a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>

        @auth
            @if (auth()->user()->role === 'user')
                <div class="{{ $isBookingModalOpen ? 'modal' : 'modal hidden' }}" id="{{ $bookingModalId }}" role="dialog" aria-modal="true" aria-labelledby="{{ $bookingModalId }}-title">
                    <div class="modal-backdrop" data-close-modal="{{ $bookingModalId }}" aria-hidden="true"></div>
                    <section class="modal-dialog customer-booking-dialog transportation-booking-dialog">
                        <button class="modal-close customer-booking-close" type="button" data-close-modal="{{ $bookingModalId }}" aria-label="Close trip request">×</button>
                        <div class="transportation-booking-summary">
                            @if ($image)
                                <img class="customer-booking-image" src="{{ asset('images/agrihub/'.$image) }}" alt="{{ $service->name }}">
                            @else
                                <div class="customer-booking-image equipment-detail-placeholder" aria-hidden="true">🚚</div>
                            @endif
                            <div class="customer-booking-info">
                                <p>🚚 <strong>Transportation Service:</strong> {{ $service->name }}</p>
                                <p>🚚 <strong>Transportation Type:</strong> {{ $service->vehicle_type }}</p>
                                <p>📍 <strong>Transportation Location:</strong> {{ $service->service_area }}</p>
                                <p>👤 <strong>Provider:</strong> {{ $service->provider->name }}</p>
                                <p>🧑‍🌾 <strong>Operator/Driver:</strong> {{ $service->operator_name ?: 'Not provided' }}</p>
                                <p class="customer-booking-rate"><strong>Transportation Rate:</strong> ₱{{ number_format((float) $service->rate_per_day, 2) }} / {{ $service->price_type }}</p>
                            </div>
                        </div>
                        <form id="customer-transportation-booking-form-{{ $service->id }}" class="customer-booking-form" method="POST" action="{{ route('transportation.bookings.store', $service) }}" data-booking-form data-daily-rate="{{ $service->rate_per_day }}">
                            @csrf
                            <input type="hidden" name="_transportation_service_id" value="{{ $service->id }}">
                            <h3 id="{{ $bookingModalId }}-title">Booking Details</h3>
                            <label class="sr-only" for="transport-pickup-{{ $service->id }}">Pickup Location</label>
                            <input id="transport-pickup-{{ $service->id }}" type="text" name="pickup_location" maxlength="255" placeholder="Pickup Location" value="{{ old('pickup_location') }}" required>
                            <label class="sr-only" for="transport-destination-{{ $service->id }}">Destination</label>
                            <input id="transport-destination-{{ $service->id }}" type="text" name="destination" maxlength="255" placeholder="Destination" value="{{ old('destination') }}" required>
                            <label for="transport-quantity-{{ $service->id }}">Quantity ({{ $quantityUnitLabel }})</label>
                            <input id="transport-quantity-{{ $service->id }}" type="number" name="quantity" min="1" step="1" value="{{ old('quantity') }}" required>
                            <label class="sr-only" for="transport-date-{{ $service->id }}">Transportation Date</label>
                            <input id="transport-date-{{ $service->id }}" type="date" name="service_date" min="{{ now()->toDateString() }}" value="{{ old('service_date') }}" aria-label="Transportation Date" required>
                            <label for="transport-cargo-{{ $service->id }}">Cargo/Product Description</label>
                            <textarea id="transport-cargo-{{ $service->id }}" name="cargo_description" rows="2" maxlength="2000" placeholder="Describe the cargo or products" required>{{ old('cargo_description') }}</textarea>
                            <label for="transport-load-{{ $service->id }}">Estimated Cargo Load (optional)</label>
                            <input id="transport-load-{{ $service->id }}" type="text" name="estimated_load" maxlength="255" placeholder="e.g. 500 kg" value="{{ old('estimated_load') }}">
                            <label class="sr-only" for="transport-note-{{ $service->id }}">Additional Notes (Optional)</label>
                            <textarea id="transport-note-{{ $service->id }}" name="customer_note" rows="3" maxlength="1000" placeholder="Additional Notes (Optional)">{{ old('customer_note') }}</textarea>
                            <p class="customer-booking-total"><strong>Total: <span data-booking-total aria-live="polite">₱0.00</span></strong></p>
                        </form>
                        <div class="customer-booking-actions">
                            <button class="btn btn-primary btn-sm" type="submit" form="customer-transportation-booking-form-{{ $service->id }}">Confirm</button>
                            <button class="btn btn-danger btn-sm" type="button" data-close-modal="{{ $bookingModalId }}">Cancel</button>
                            <form class="customer-booking-message-form" method="POST" action="{{ route('transportation.conversations.open', $service) }}">
                                @csrf
                                <button class="btn btn-sm customer-booking-message-button" type="submit">Message</button>
                            </form>
                        </div>
                    </section>
                </div>
            @endif
        @endauth
    @endforeach

    @if ($equipment->isEmpty() && $nearbyTransportationServices->isEmpty())
        <div class="panel empty-state service-empty">
            @if (filled($filters['search'] ?? null) || filled($filters['location'] ?? null))
                {{ $hasNearbyTransportationServices ? 'No services match your search.' : 'No equipment matches your search.' }}
            @else
                {{ $hasNearbyTransportationServices ? 'No available services are listed yet.' : 'No available machinery is listed yet.' }}
            @endif
        </div>
    @endif
</div>
