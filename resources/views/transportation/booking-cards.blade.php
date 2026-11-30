@php
    $statusLabels = [
        'all' => 'All',
        'approved' => 'Approved',
        'pending' => 'Pending',
        'confirmed' => 'Approved',
        'declined' => 'Declined',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];
@endphp

<div class="booking-list transportation-booking-list{{ $isProvider ? '' : ' customer-booking-list' }}">
            @forelse ($bookings as $booking)
                @php
                    $service = $booking->transportationService;
                    $bookingStatus = $statusLabels[$booking->status] ?? ucfirst($booking->status);
                    $quantity = (int) ($booking->quantity ?? 1);
                    $quantityUnit = $booking->quantity_unit ?? 'day';
                    $quantityUnitLabel = in_array(strtolower($quantityUnit), ['hc', 'hr'], true)
                        ? strtolower($quantityUnit)
                        : strtoupper($quantityUnit);
                    $providerRatingTotal = (int) ($service?->provider?->provider_ratings_total ?? 0);
                @endphp
                @if ($isProvider)
                    @php
                        $detailsId = 'transportation-booking-details-'.$booking->id;
                        $messageId = 'transportation-booking-message-'.$booking->id;
                    @endphp
                    <article id="transportation-booking-{{ $booking->id }}" class="booking-card transportation-booking-card">
                        <div class="transportation-service-icon" aria-hidden="true">
                            @if ($service?->image)
                                <img class="transportation-booking-thumb" src="{{ asset('images/agrihub/'.$service->image) }}" alt="">
                            @else
                                🚚
                            @endif
                        </div>
                        <div class="booking-main">
                            <h3>{{ $service?->name ?? 'Deleted listing' }}</h3>
                            <div class="booking-meta"><strong>Renter:</strong> {{ $booking->customer->name }}</div>
                            <div class="booking-meta"><strong>Date:</strong> {{ $booking->service_date->format('M j, Y') }}</div>
                            @if ($service)
                                <div class="booking-meta"><strong>Service area:</strong> {{ $service->service_area }}</div>
                            @endif
                            @if ($booking->pickup_location !== $booking->destination)
                                <div class="booking-meta"><strong>Pickup:</strong> {{ $booking->pickup_location }}</div>
                            @endif
                            <div class="booking-meta"><strong>Destination:</strong> {{ $booking->destination }}</div>
                            @if ($booking->cargo_description)
                                <div class="booking-meta"><strong>Cargo:</strong> {{ $booking->cargo_description }}</div>
                            @endif
                            @if ($booking->estimated_load)
                                <div class="booking-meta"><strong>Estimated load:</strong> {{ $booking->estimated_load }}</div>
                            @endif
                            @if ($booking->customer_note)
                                <div class="booking-meta"><strong>Trip details:</strong> {{ $booking->customer_note }}</div>
                            @endif
                            <div class="booking-meta"><strong>Contact:</strong> {{ $booking->customer->contact_number ?: $booking->customer->email }}</div>
                        </div>
                        <div class="booking-total">₱{{ number_format((float) $booking->total_price, 2) }}<small>Total for {{ $quantity }} {{ $quantityUnitLabel }}</small></div>
                        <div class="booking-status"><span class="badge badge-{{ $bookingStatus }}">{{ $bookingStatus }}</span></div>
                        <div class="booking-actions{{ $booking->status === 'pending' ? ' pending-transportation-actions' : '' }}">
                            @if ($booking->status === 'pending')
                                <form method="POST" action="{{ route('transportation.bookings.status', $booking) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="confirmed">
                                    <button class="btn btn-sm btn-success" type="submit">✓ Approve</button>
                                </form>
                                <form method="POST" action="{{ route('transportation.bookings.messages.open', $booking) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-success" type="submit">✉ Message Customer</button>
                                </form>
                                <form method="POST" action="{{ route('transportation.bookings.status', $booking) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="declined">
                                    <button class="btn btn-sm btn-danger" type="submit">Decline</button>
                                </form>
                            @elseif ($booking->status === 'confirmed')
                                <form method="POST" action="{{ route('transportation.bookings.status', $booking) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="completed">
                                    <button class="btn btn-sm btn-success" type="submit">Mark Completed</button>
                                </form>
                            @endif
                            <button type="button" class="btn btn-sm btn-outline{{ $booking->status === 'completed' && $service ? ' rate-review-action' : '' }}" data-open-modal="{{ $detailsId }}">
                                {{ $booking->status === 'completed' && $service ? 'Rate & Review' : 'View Details' }}
                            </button>
                        </div>
                    </article>
                    <div class="modal hidden" id="{{ $detailsId }}" role="dialog" aria-modal="true" aria-labelledby="{{ $detailsId }}-title">
                        <div class="modal-backdrop" data-close-modal="{{ $detailsId }}" aria-hidden="true"></div>
                        <section class="modal-dialog">
                            <div class="modal-header">
                                <h3 id="{{ $detailsId }}-title">Transportation Booking Details</h3>
                                <button class="modal-close" type="button" data-close-modal="{{ $detailsId }}" aria-label="Close booking details">×</button>
                            </div>
                            @if ($service?->image)
                                <img class="transportation-booking-detail-image" src="{{ asset('images/agrihub/'.$service->image) }}" alt="{{ $service->name }}">
                            @else
                                <div class="transportation-booking-detail-image transportation-booking-detail-placeholder" aria-hidden="true">🚚</div>
                            @endif
                            <dl class="equipment-detail-list">
                                <div><dt>Service</dt><dd>{{ $service?->name ?? 'Deleted listing' }}</dd></div>
                                <div><dt>Customer</dt><dd>{{ $booking->customer->name }}</dd></div>
                                <div><dt>Trip Date</dt><dd>{{ $booking->service_date->format('M j, Y') }}</dd></div>
                                @if ($service)
                                    <div><dt>Service Area</dt><dd>{{ $service->service_area }}</dd></div>
                                @endif
                                @if ($booking->pickup_location !== $booking->destination)
                                    <div><dt>Pickup Location</dt><dd>{{ $booking->pickup_location }}</dd></div>
                                @endif
                                <div><dt>Destination</dt><dd>{{ $booking->destination }}</dd></div>
                                @if ($service)
                                    <div><dt>Vehicle</dt><dd>{{ $service->vehicle_type }} · {{ $service->capacity }}</dd></div>
                                @endif
                                <div><dt>Cargo</dt><dd>{{ $booking->cargo_description }}</dd></div>
                                <div><dt>Estimated Load</dt><dd>{{ $booking->estimated_load ?: 'Not provided' }}</dd></div>
                                <div><dt>Trip Details</dt><dd>{{ $booking->customer_note ?: 'No note provided' }}</dd></div>
                                <div><dt>Contact</dt><dd>{{ $booking->customer->contact_number ?: $booking->customer->email }}</dd></div>
                                <div><dt>Quantity</dt><dd>{{ $quantity }} {{ $quantityUnitLabel }}</dd></div>
                                <div><dt>Total</dt><dd>₱{{ number_format((float) $booking->total_price, 2) }}</dd></div>
                                <div><dt>Status</dt><dd>{{ $bookingStatus }}</dd></div>
                            </dl>
                            @include('bookings.partials.transportation-party-review')
                            @if ($service)
                                <div class="modal-actions">
                                    <form method="POST" action="{{ route('transportation.bookings.messages.open', $booking) }}">
                                        @csrf
                                        <button class="btn btn-success" type="submit">Message Customer</button>
                                    </form>
                                </div>
                            @endif
                        </section>
                    </div>
                @else
                    @php($detailsId = 'transportation-booking-details-'.$booking->id)
                    <article id="transportation-booking-{{ $booking->id }}" class="customer-booking-card transportation-customer-booking-card" data-customer-booking-card data-booking-type="transportation">
                        @if ($service?->image)
                            <img class="customer-booking-thumb" src="{{ asset('images/agrihub/'.$service->image) }}" alt="{{ $service->name }}">
                        @else
                            <div class="customer-booking-thumb customer-booking-placeholder" aria-hidden="true">🚚</div>
                        @endif
                        <div class="customer-booking-summary">
                            <h3>{{ $service?->name ?? 'Deleted listing' }}</h3>
                            <p><strong>Trip Date:</strong> {{ $booking->service_date->format('F j, Y') }}</p>
                            <p><strong>Quantity:</strong> {{ $quantity }} {{ $quantityUnitLabel }}</p>
                            @if ($booking->pickup_location !== $booking->destination)
                                <p><strong>Pickup Location:</strong> {{ $booking->pickup_location }}</p>
                            @endif
                            <p><strong>Destination:</strong> {{ $booking->destination }}</p>
                            @if ($service)
                                <p><strong>Operator:</strong> {{ $service->operator_name ?: 'Not provided' }}</p>
                                <p><strong>Provider:</strong> <span>{{ $service->provider->name }} <span aria-label="{{ $providerRatingTotal }} total stars received">★ {{ $providerRatingTotal }}</span></span></p>
                                <p class="booking-rental-rate"><strong>Rental Rate: ₱{{ number_format((float) $service->rate_per_day, 2) }} / {{ $quantityUnit }}</strong></p>
                            @else
                                <p>Listing details are no longer available.</p>
                            @endif
                            <p>Total: ₱{{ number_format((float) $booking->total_price, 2) }}</p>
                        </div>
                        <span class="badge badge-{{ $bookingStatus }} customer-booking-status">{{ $bookingStatus }}</span>
                        @if ($booking->status === 'completed' && $service)
                            <button class="customer-booking-view rate-review-action" type="button" data-open-modal="{{ $detailsId }}">Rate &amp; Review</button>
                        @else
                            <button class="customer-booking-view" type="button" data-open-modal="{{ $detailsId }}">View booking</button>
                        @endif
                    </article>
                    <div class="modal hidden" id="{{ $detailsId }}" role="dialog" aria-modal="true" aria-labelledby="{{ $detailsId }}-title">
                        <div class="modal-backdrop" data-close-modal="{{ $detailsId }}" aria-hidden="true"></div>
                        <section class="modal-dialog">
                            <div class="modal-header">
                                <h3 id="{{ $detailsId }}-title">Transportation Booking Details</h3>
                                <button class="modal-close" type="button" data-close-modal="{{ $detailsId }}" aria-label="Close booking details">×</button>
                            </div>
                            @if ($service?->image)
                                <img class="transportation-booking-detail-image" src="{{ asset('images/agrihub/'.$service->image) }}" alt="{{ $service->name }}">
                            @else
                                <div class="transportation-booking-detail-image transportation-booking-detail-placeholder" aria-hidden="true">🚚</div>
                            @endif
                            <dl class="equipment-detail-list">
                                <div><dt>Service</dt><dd>{{ $service?->name ?? 'Deleted listing' }}</dd></div>
                                <div><dt>Trip Date</dt><dd>{{ $booking->service_date->format('F j, Y') }}</dd></div>
                                @if ($booking->pickup_location !== $booking->destination)
                                    <div><dt>Pickup Location</dt><dd>{{ $booking->pickup_location }}</dd></div>
                                @endif
                                <div><dt>Destination</dt><dd>{{ $booking->destination }}</dd></div>
                                @if ($service)
                                    <div><dt>Vehicle</dt><dd>{{ $service->vehicle_type }} · {{ $service->capacity }}</dd></div>
                                @endif
                                <div><dt>Cargo</dt><dd>{{ $booking->cargo_description }}</dd></div>
                                <div><dt>Estimated Load</dt><dd>{{ $booking->estimated_load ?: 'Not provided' }}</dd></div>
                                <div><dt>Trip Details</dt><dd>{{ $booking->customer_note ?: 'No note provided' }}</dd></div>
                                <div><dt>Provider Note</dt><dd>{{ $booking->provider_note ?: 'No note provided' }}</dd></div>
                                @if ($service)
                                    <div><dt>Operator</dt><dd>{{ $service->operator_name ?: 'Not provided' }}</dd></div>
                                    <div><dt>Provider</dt><dd>{{ $service->provider->name }} <span aria-label="{{ $providerRatingTotal }} total stars received">★ {{ $providerRatingTotal }}</span></dd></div>
                                    <div><dt>Rental Rate</dt><dd>₱{{ number_format((float) $service->rate_per_day, 2) }} / {{ $quantityUnit }}</dd></div>
                                @else
                                    <div><dt>Listing status</dt><dd>Deleted listing; details are no longer available.</dd></div>
                                @endif
                                <div><dt>Quantity</dt><dd>{{ $quantity }} {{ $quantityUnitLabel }}</dd></div>
                                <div><dt>Total</dt><dd>₱{{ number_format((float) $booking->total_price, 2) }}</dd></div>
                                <div><dt>Status</dt><dd>{{ $bookingStatus }}</dd></div>
                            </dl>
                            @include('bookings.partials.transportation-party-review')
                            <div class="modal-actions">
                                @if ($booking->status === 'pending')
                                    <form method="POST" action="{{ route('transportation.bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel this transportation request?')">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-warning" type="submit">Cancel Request</button>
                                    </form>
                                @endif
                                <button class="btn btn-secondary" type="button" data-close-modal="{{ $detailsId }}">Close</button>
                            </div>
                        </section>
                    </div>
                @endif
            @empty
                <div class="panel empty-state">No {{ $selectedStatus === 'all' ? '' : strtolower($statusLabels[$selectedStatus]).' ' }}transportation bookings found.</div>
            @endforelse
        </div>
