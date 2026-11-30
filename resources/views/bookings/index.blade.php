@extends('layouts.dashboard')

@section('title', $isProvider ? 'Bookings' : 'My Bookings')

@section('content')
    @if ($isProvider)
        @php
            $bookingStatuses = ['pending' => 'Pending', 'approved' => 'Approved', 'declined' => 'Declined', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
            $selectedDatabaseStatus = $selectedStatus === 'approved' ? 'confirmed' : $selectedStatus;
            $selectedBookingCount = $statusCounts->get($selectedDatabaseStatus, 0);
            $todayInManila = today('Asia/Manila')->toDateString();
        @endphp
        <section class="owner-bookings">
            <div class="owner-booking-toolbar" style="display: block; width: 100%; max-width: none; box-sizing: border-box;">
                <form method="GET" class="booking-search owner-booking-search-panel" style="display: flex; width: 100%; max-width: none; box-sizing: border-box;" action="{{ route('bookings.index') }}" data-provider-booking-search-form>
                    <input type="hidden" name="status" value="{{ $selectedStatus }}" data-provider-booking-search-status>
                    <label class="sr-only" for="provider-booking-search">Search all bookings</label>
                    <input id="provider-booking-search" style="flex: 1 1 100%; width: 100%; min-width: 0; max-width: none; box-sizing: border-box;" type="search" name="search" placeholder="Search customer, equipment, service, vehicle type, or booking ID" value="{{ $search }}" maxlength="120" data-provider-booking-search>
                </form>
            </div>
            <p class="field-error" data-provider-booking-search-feedback role="alert" aria-live="assertive"></p>

            @fragment('provider-booking-results')
            <div class="provider-booking-results" data-provider-booking-results>
                @if ($search === '')
                    <div class="owner-booking-status-filter">
                        <span class="owner-booking-status-label">Booking Status</span>
                        <nav class="booking-tabs owner-booking-tabs" aria-label="Booking status">
                            @foreach ($bookingStatuses as $statusValue => $statusLabel)
                                <a class="{{ $selectedStatus === $statusValue ? 'active' : '' }}" href="{{ route('bookings.index', ['status' => $statusValue]) }}" @if ($selectedStatus === $statusValue) aria-current="page" @endif>
                                    {{ $statusLabel }}
                                </a>
                            @endforeach
                        </nav>
                    </div>
                    <div class="booking-heading">
                        <strong>{{ $selectedStatus === 'pending' ? 'Awaiting Action' : $bookingStatuses[$selectedStatus] }}</strong>
                        <span>{{ $selectedBookingCount }} {{ $selectedStatus === 'pending' ? 'Requests' : 'Bookings' }}</span>
                    </div>
                @else
                    <div class="booking-heading">
                        <strong>Search Results</strong>
                        <span>{{ $totalBookingCount }} matching {{ $totalBookingCount === 1 ? 'booking' : 'bookings' }}</span>
                    </div>
                @endif
                <div class="booking-heading">
                    <strong>Equipment Bookings ({{ $bookings->total() }})</strong>
                </div>
                <div class="booking-list">
                @forelse ($bookings as $booking)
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
                        $equipment = $booking->equipment;
                        $image = $equipment?->image ?: ($equipment ? ($equipmentImages[$equipment->name] ?? null) : null);
                        $bookingStatus = $booking->status === 'confirmed' ? 'Approved' : ucfirst($booking->status);
                        $quantity = (int) ($booking->quantity ?? ($booking->start_date->diffInDays($booking->end_date) + 1));
                        $quantityUnit = $booking->quantity_unit ?? 'day';
                        $quantityUnitLabel = in_array(strtolower($quantityUnit), ['hc', 'hr'], true)
                            ? strtolower($quantityUnit)
                            : strtoupper($quantityUnit);
                        $providerReviewId = 'provider-booking-review-'.$booking->id;
                    @endphp
                    <article id="booking-{{ $booking->id }}" class="booking-card owner-booking-card{{ $booking->status === 'pending' ? ' pending-owner-booking' : '' }}">
                        <div class="owner-booking-equipment" aria-label="Rented equipment">
                            @if ($image)
                                <img class="owner-booking-item-image" src="{{ asset('images/agrihub/'.$image) }}" alt="{{ $equipment?->name ?? 'Deleted listing' }}">
                            @else
                                <div class="booking-avatar">{{ mb_strtoupper(mb_substr($booking->customer->name, 0, 1)) }}</div>
                            @endif
                        </div>
                        <div class="booking-main">
                            <div class="booking-title">{{ $equipment?->name ?? 'Deleted listing' }}</div>
                            <div class="booking-meta"><strong>Renter:</strong> {{ $booking->customer->name }}</div>
                            <div class="booking-meta"><strong>Rented Date:</strong> {{ $booking->start_date->format('M j, Y') }}@if ($booking->start_date->format('Y-m-d') !== $booking->end_date->format('Y-m-d')) – {{ $booking->end_date->format('M j, Y') }}@endif</div>
                            <div class="booking-meta"><strong>Quantity:</strong> {{ $quantity }} {{ $quantityUnitLabel }}</div>
                            @if ($equipment)
                                <div class="booking-meta"><strong>Equipment Location:</strong> {{ $equipment->location }}</div>
                            @endif
                            @if ($booking->farm_location)
                                <div class="booking-meta"><strong>Farm Location:</strong> {{ $booking->farm_location }}</div>
                            @endif
                            <div class="booking-meta"><strong>Contact:</strong> {{ $booking->customer->contact_number ?: $booking->customer->email }}</div>
                        </div>
                        @if ($equipment)
                            <div class="booking-total">₱{{ number_format((float) $booking->total_price, 2) }}<small>Total for {{ $quantity }} {{ $quantityUnitLabel }}</small></div>
                        @else
                            <div class="booking-total">Listing removed</div>
                        @endif
                        <div class="booking-status"><span class="badge badge-{{ $bookingStatus }}">{{ $bookingStatus }}</span></div>
                        <div class="booking-actions">
                            @if ($booking->status === 'pending')
                                <button class="btn btn-sm btn-success" type="button" data-open-modal="approve-booking-{{ $booking->id }}">✓ Approve</button>
                                <form method="POST" action="{{ route('bookings.messages.start', $booking) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-success" type="submit">✉ Message Customer</button>
                                </form>
                                <button class="btn btn-sm btn-danger" type="button" data-open-modal="decline-booking-{{ $booking->id }}">Decline</button>
                            @elseif ($booking->status === 'confirmed' && $booking->end_date->toDateString() <= $todayInManila)
                                <form method="POST" action="{{ route('bookings.status', $booking) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="completed">
                                    <button class="btn btn-sm btn-success" type="submit">Mark Completed</button>
                                </form>
                            @elseif ($booking->status === 'confirmed')
                                <span class="booking-decision-note">Complete after {{ $booking->end_date->format('M j, Y') }}</span>
                            @else
                                <span class="booking-decision-note"><strong>Decision recorded</strong></span>
                            @endif
                            @if ($booking->status === 'completed' && $equipment)
                                <button type="button" class="btn btn-sm btn-outline rate-review-action" data-open-modal="{{ $providerReviewId }}">Rate &amp; Review</button>
                                <button type="button" class="btn btn-sm btn-outline" data-open-modal="booking-details-{{ $booking->id }}">View Details</button>
                            @else
                                <button type="button" class="btn btn-sm btn-outline" data-open-modal="booking-details-{{ $booking->id }}">View Details</button>
                            @endif
                        </div>
                    </article>
                    <div class="modal hidden" id="booking-details-{{ $booking->id }}" role="dialog" aria-modal="true" aria-labelledby="booking-details-title-{{ $booking->id }}">
                        <div class="modal-backdrop" data-close-modal="booking-details-{{ $booking->id }}" aria-hidden="true"></div>
                        <section class="modal-dialog">
                            <div class="modal-header">
                                <h3 id="booking-details-title-{{ $booking->id }}">Booking Details</h3>
                                <button class="modal-close" type="button" data-close-modal="booking-details-{{ $booking->id }}" aria-label="Close booking details">×</button>
                            </div>
                            @if ($image)
                                <img class="equipment-booking-detail-image" src="{{ asset('images/agrihub/'.$image) }}" alt="{{ $equipment?->name ?? 'Rented equipment' }}">
                            @elseif ($equipment)
                                <div class="equipment-booking-detail-image equipment-booking-detail-placeholder" aria-hidden="true">🚜</div>
                            @endif
                            <dl class="equipment-detail-list">
                                <div><dt>Equipment</dt><dd>{{ $equipment?->name ?? 'Deleted listing' }}</dd></div>
                                <div><dt>Customer</dt><dd>{{ $booking->customer->name }}</dd></div>
                                <div><dt>Rental Dates</dt><dd>{{ $booking->start_date->format('M j, Y') }} – {{ $booking->end_date->format('M j, Y') }}</dd></div>
                                <div><dt>Quantity</dt><dd>{{ $quantity }} {{ $quantityUnitLabel }}</dd></div>
                                <div><dt>Farm Location</dt><dd>{{ $booking->farm_location ?: 'Not provided' }}</dd></div>
                                <div><dt>Customer Note</dt><dd>{{ $booking->customer_note ?: 'No note provided' }}</dd></div>
                                <div><dt>Contact</dt><dd>{{ $booking->customer->contact_number ?: $booking->customer->email }}</dd></div>
                                @if ($equipment)
                                    <div><dt>Rate</dt><dd>₱{{ number_format((float) $equipment->daily_rate, 2) }} / {{ $booking->quantity_unit ?? $equipment->price_type }}</dd></div>
                                @endif
                                <div><dt>Total</dt><dd>₱{{ number_format((float) $booking->total_price, 2) }}</dd></div>
                                <div><dt>Status</dt><dd>{{ $bookingStatus }}</dd></div>
                            </dl>
                            <div class="modal-actions">
                                <form method="POST" action="{{ route('bookings.messages.start', $booking) }}">
                                    @csrf
                                    <button class="btn btn-success" type="submit">Message Customer</button>
                                </form>
                            </div>
                        </section>
                    </div>
                    @if ($booking->status === 'completed' && $equipment)
                        <div class="modal hidden" id="{{ $providerReviewId }}" role="dialog" aria-modal="true" aria-labelledby="{{ $providerReviewId }}-title">
                            <div class="modal-backdrop" data-close-modal="{{ $providerReviewId }}" aria-hidden="true"></div>
                            <section class="modal-dialog booking-review-modal-dialog">
                                <div class="modal-header">
                                    <h3 id="{{ $providerReviewId }}-title">Rate the customer</h3>
                                    <button class="modal-close" type="button" data-close-modal="{{ $providerReviewId }}" aria-label="Close customer review">×</button>
                                </div>
                                <section class="booking-party-review-panel">
                                    @include('bookings.partials.party-review-form', [
                                        'booking' => $booking,
                                        'reviewFormPrefix' => $providerReviewId,
                                    ])
                                </section>
                            </section>
                        </div>
                    @endif
                    @if ($booking->status === 'pending')
                        <div class="modal hidden" id="approve-booking-{{ $booking->id }}" role="dialog" aria-modal="true" aria-labelledby="approve-booking-title-{{ $booking->id }}">
                            <div class="modal-backdrop" data-close-modal="approve-booking-{{ $booking->id }}" aria-hidden="true"></div>
                            <section class="modal-dialog">
                                <div class="modal-header">
                                    <h3 id="approve-booking-title-{{ $booking->id }}">Approve booking?</h3>
                                    <button class="modal-close" type="button" data-close-modal="approve-booking-{{ $booking->id }}" aria-label="Close approval confirmation">×</button>
                                </div>
                                <p>Approve {{ $booking->customer->name }}'s request for {{ $booking->equipment?->name ?? 'Deleted listing' }}?</p>
                                <form method="POST" action="{{ route('bookings.status', $booking) }}" data-ajax-modal>
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="confirmed">
                                    <p class="modal-form-feedback" data-form-feedback role="status" aria-live="polite"></p>
                                    <div class="modal-actions">
                                        <button class="btn btn-outline" type="button" data-close-modal="approve-booking-{{ $booking->id }}">Cancel</button>
                                        <button class="btn btn-success" type="submit">Approve Booking</button>
                                    </div>
                                </form>
                            </section>
                        </div>
                        <div class="modal hidden" id="decline-booking-{{ $booking->id }}" role="dialog" aria-modal="true" aria-labelledby="decline-booking-title-{{ $booking->id }}">
                            <div class="modal-backdrop" data-close-modal="decline-booking-{{ $booking->id }}" aria-hidden="true"></div>
                            <section class="modal-dialog">
                                <div class="modal-header">
                                    <h3 id="decline-booking-title-{{ $booking->id }}">Decline booking?</h3>
                                    <button class="modal-close" type="button" data-close-modal="decline-booking-{{ $booking->id }}" aria-label="Close decline confirmation">×</button>
                                </div>
                                <p>Decline {{ $booking->customer->name }}'s request for {{ $booking->equipment?->name ?? 'Deleted listing' }}?</p>
                                <form method="POST" action="{{ route('bookings.status', $booking) }}" data-ajax-modal>
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="declined">
                                    <p class="modal-form-feedback" data-form-feedback role="status" aria-live="polite"></p>
                                    <div class="modal-actions">
                                        <button class="btn btn-outline" type="button" data-close-modal="decline-booking-{{ $booking->id }}">Cancel</button>
                                        <button class="btn btn-danger" type="submit">Decline Booking</button>
                                    </div>
                                </form>
                            </section>
                        </div>
                    @endif
                @empty
                    <div class="panel empty-state owner-bookings-empty">{{ $search !== '' ? 'No equipment bookings match your search.' : 'No '.strtolower($bookingStatuses[$selectedStatus]).' bookings found. New customer requests will appear here.' }}</div>
                @endforelse
            </div>
                @if ($bookings->hasPages())
                    <div class="pagination-wrap">{{ $bookings->links() }}</div>
                @endif
                <div class="booking-heading">
                    <strong>Transportation Bookings ({{ $transportationBookings->total() }})</strong>
                </div>
                @include('transportation.booking-cards', [
                    'bookings' => $transportationBookings,
                    'isProvider' => $isProvider,
                    'selectedStatus' => $search !== '' ? 'all' : $selectedStatus,
                ])
                @if ($transportationBookings->hasPages())
                    <div class="pagination-wrap">{{ $transportationBookings->links() }}</div>
                @endif
            </div>
            @endfragment
        </section>
    @else
        @php
            $bookingStatuses = ['all' => 'All', 'approved' => 'Approved', 'pending' => 'Pending', 'completed' => 'Completed', 'declined' => 'Declined', 'cancelled' => 'Cancelled'];
        @endphp
        <section class="customer-bookings">
            <nav class="booking-tabs customer-booking-tabs" aria-label="Filter bookings by status">
                @foreach ($bookingStatuses as $statusValue => $statusLabel)
                    <a href="{{ route('bookings.index', ['status' => $statusValue, 'search' => $search, 'sort' => $sortOrder]) }}" class="{{ $selectedStatus === $statusValue ? 'active' : '' }}" @if ($selectedStatus === $statusValue) aria-current="page" @endif>{{ $statusLabel }}</a>
                @endforeach
            </nav>
            <div class="customer-bookings-toolbar">
                <form method="GET" class="booking-search customer-booking-search" action="{{ route('bookings.index') }}" data-customer-booking-search-form>
                    <input type="hidden" name="status" value="{{ $selectedStatus }}">
                    <label class="sr-only" for="booking-search">Search bookings</label>
                    <input id="booking-search" type="search" name="search" placeholder="Search bookings" value="{{ $search }}" data-customer-booking-search>
                    <label class="customer-booking-sort" for="booking-sort">
                        <svg class="customer-booking-sort-icon" viewBox="0 0 16 16" aria-hidden="true">
                            <path d="M5 2v12m0 0-2.5-2.5M5 14l2.5-2.5M11 14V2m0 0L8.5 4.5M11 2l2.5 2.5"></path>
                        </svg>
                        <span class="sr-only">Sort bookings</span>
                        <select id="booking-sort" name="sort" aria-label="Sort bookings" data-customer-booking-sort>
                            <option value="newest" @selected($sortOrder === 'newest')>Newest first</option>
                            <option value="oldest" @selected($sortOrder === 'oldest')>Oldest first</option>
                        </select>
                    </label>
                </form>
            </div>
            <div class="booking-heading">
                <strong data-customer-booking-total data-label="{{ $bookingStatuses[$selectedStatus] }}">{{ $bookingStatuses[$selectedStatus] }} ({{ $totalBookingCount }} {{ $totalBookingCount === 1 ? 'booking' : 'bookings' }})</strong>
            </div>
            <div class="booking-heading">
                <strong data-customer-booking-section="equipment">Equipment Bookings ({{ $bookings->total() }})</strong>
            </div>
            <div class="booking-list customer-booking-list">
                @forelse ($bookings as $booking)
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
                        $equipment = $booking->equipment;
                        $image = $equipment?->image ?: ($equipment ? ($equipmentImages[$equipment->name] ?? null) : null);
                        $bookingStatus = $booking->status === 'confirmed' ? 'Approved' : ucfirst($booking->status);
                        $detailsId = 'equipment-booking-details-'.$booking->id;
                        $reviewId = 'equipment-booking-review-'.$booking->id;
                        $quantity = (int) ($booking->quantity ?? ($booking->start_date->diffInDays($booking->end_date) + 1));
                        $quantityUnit = $booking->quantity_unit ?? 'day';
                        $quantityUnitLabel = in_array(strtolower($quantityUnit), ['hc', 'hr'], true)
                            ? strtolower($quantityUnit)
                            : strtoupper($quantityUnit);
                    @endphp
                    <article class="customer-booking-card" data-customer-booking-card data-booking-type="equipment">
                        @if ($image)
                            <img class="customer-booking-thumb" src="{{ asset('images/agrihub/'.$image) }}" alt="{{ $equipment?->name ?? 'Deleted listing' }}">
                        @else
                            <div class="customer-booking-thumb customer-booking-placeholder" aria-hidden="true">🚜</div>
                        @endif
                        <div class="customer-booking-summary">
                            @if ($equipment)
                                <h3><a href="{{ route('equipment.show', $equipment) }}">{{ $equipment->name }}</a></h3>
                            @else
                                <h3>Deleted listing</h3>
                                <p>Listing details are no longer available.</p>
                            @endif
                            <p><strong>Date Rented:</strong> {{ $booking->start_date->format('F j, Y') }}@if ($booking->start_date->format('Y-m-d') !== $booking->end_date->format('Y-m-d')) – {{ $booking->end_date->format('F j, Y') }}@endif</p>
                            <p><strong>Quantity:</strong> {{ $quantity }} {{ $quantityUnitLabel }}</p>
                            @if ($equipment)
                                <p><strong>Destination:</strong> {{ $equipment->location }}</p>
                            @endif
                            @if ($booking->farm_location)
                                <p><strong>Farm Location:</strong> {{ $booking->farm_location }}</p>
                            @endif
                            @if ($booking->customer_note)
                                <p><strong>Additional Notes:</strong> {{ $booking->customer_note }}</p>
                            @endif
                            @if ($equipment)
                                <p><strong>Operator:</strong> {{ $equipment->operator_name ?: 'Not provided' }}</p>
                                @php
                                    $providerRatingTotal = (int) ($equipment->provider->provider_ratings_total ?? 0);
                                @endphp
                                <p><strong>Provider:</strong> <span>{{ $equipment->provider->name }} <span aria-label="{{ $providerRatingTotal }} total stars received">★ {{ $providerRatingTotal }}</span></span></p>
                                <p class="booking-rental-rate"><strong>Rental Rate: ₱{{ number_format((float) $equipment->daily_rate, 2) }} / {{ $quantityUnit }}</strong></p>
                            @endif
                        </div>
                        <span class="badge badge-{{ $bookingStatus }} customer-booking-status">{{ $bookingStatus }}</span>
                        <div class="customer-booking-actions">
                            @if ($booking->status === 'pending')
                                <form method="POST" action="{{ route('bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel this equipment request?')">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-warning btn-sm" type="submit">Cancel Request</button>
                                </form>
                            @endif
                            @if ($booking->status === 'completed' && $equipment)
                                <button class="customer-booking-view rate-review-action" type="button" data-open-modal="{{ $reviewId }}">Rate &amp; Review</button>
                            @else
                                <button class="customer-booking-view" type="button" data-open-modal="{{ $detailsId }}">View booking</button>
                            @endif
                        </div>
                    </article>
                    <div class="modal hidden" id="{{ $detailsId }}" role="dialog" aria-modal="true" aria-labelledby="{{ $detailsId }}-title">
                        <div class="modal-backdrop" data-close-modal="{{ $detailsId }}" aria-hidden="true"></div>
                        <section class="modal-dialog equipment-booking-details-dialog">
                            <button class="modal-close customer-booking-close" type="button" data-close-modal="{{ $detailsId }}" aria-label="Close booking details">×</button>
                            <div class="equipment-booking-popup">
                                @if ($image)
                                    <img class="customer-booking-thumb" src="{{ asset('images/agrihub/'.$image) }}" alt="{{ $equipment?->name ?? 'Deleted listing' }}">
                                @else
                                    <div class="customer-booking-thumb customer-booking-placeholder" aria-hidden="true">🚜</div>
                                @endif
                                <div class="customer-booking-summary equipment-booking-popup-info">
                                    <h3 id="{{ $detailsId }}-title">{{ $equipment?->name ?? 'Deleted listing' }}</h3>
                                    <p><strong>Date Rented:</strong> <span>{{ $booking->start_date->format('F j, Y') }}@if ($booking->start_date->format('Y-m-d') !== $booking->end_date->format('Y-m-d')) – {{ $booking->end_date->format('F j, Y') }}@endif</span></p>
                                    <p><strong>Quantity:</strong> <span>{{ $quantity }} {{ $quantityUnitLabel }}</span></p>
                                    @if ($equipment)
                                        <p><strong>Destination:</strong> <span>{{ $equipment->location }}</span></p>
                                    @else
                                        <p>Listing details are no longer available.</p>
                                    @endif
                                    @if ($booking->farm_location)
                                        <p><strong>Farm Location:</strong> <span>{{ $booking->farm_location }}</span></p>
                                    @endif
                                    @if ($equipment)
                                        <p><strong>Operator:</strong> <span>{{ $equipment->operator_name ?: 'Not provided' }}</span></p>
                                        <p><strong>Provider:</strong> <span>{{ $equipment->provider->name }} <span aria-label="{{ $providerRatingTotal }} total stars received">★ {{ $providerRatingTotal }}</span></span></p>
                                        <p class="booking-rental-rate"><strong>Rental Rate: ₱{{ number_format((float) $equipment->daily_rate, 2) }} / {{ $quantityUnit }}</strong></p>
                                    @endif
                                    @if ($booking->customer_note)
                                        <p><strong>Additional Notes:</strong> <span>{{ $booking->customer_note }}</span></p>
                                    @endif
                                </div>
                                <div class="equipment-booking-popup-actions">
                                    <a class="btn btn-primary btn-sm" href="{{ route('bookings.show', $booking) }}">Open booking page</a>
                                    <button class="btn btn-outline btn-sm" type="button" data-close-modal="{{ $detailsId }}">Close</button>
                                </div>
                            </div>
                        </section>
                    </div>
                    @if ($booking->status === 'completed' && $equipment)
                        <div class="modal hidden" id="{{ $reviewId }}" role="dialog" aria-modal="true" aria-labelledby="{{ $reviewId }}-title">
                            <div class="modal-backdrop" data-close-modal="{{ $reviewId }}" aria-hidden="true"></div>
                            <section class="modal-dialog booking-review-modal-dialog">
                                <div class="modal-header">
                                    <h3 id="{{ $reviewId }}-title">Rate the provider</h3>
                                    <button class="modal-close" type="button" data-close-modal="{{ $reviewId }}" aria-label="Close provider review">×</button>
                                </div>
                                <section class="booking-party-review-panel">
                                    @include('bookings.partials.party-review-form', [
                                        'booking' => $booking,
                                        'reviewFormPrefix' => $reviewId,
                                    ])
                                </section>
                            </section>
                        </div>
                    @endif
                @empty
                    <div class="panel empty-state">No matching equipment bookings found.</div>
                @endforelse
            </div>
            <div class="booking-heading">
                <strong data-customer-booking-section="transportation">Transportation Bookings ({{ $transportationBookings->total() }})</strong>
            </div>
            @include('transportation.booking-cards', [
                'bookings' => $transportationBookings,
                'isProvider' => $isProvider,
                'selectedStatus' => $selectedStatus,
            ])
            @if ($bookings->count() + $transportationBookings->count() > 0)
                <div class="panel empty-state customer-booking-search-empty" data-customer-booking-search-empty hidden>No bookings match your search.</div>
            @endif
            @if ($transportationBookings->hasPages())
                <div class="pagination-wrap">{{ $transportationBookings->links() }}</div>
            @endif
        </section>
    @endif

    @if (! $isProvider && $bookings->hasPages())
        <div class="pagination-wrap">{{ $bookings->links() }}</div>
    @endif
@endsection

@if (! $isProvider)
    @push('scripts')
        <script>
            const customerBookingSearchForm = document.querySelector('[data-customer-booking-search-form]');
            const customerBookingSearch = customerBookingSearchForm?.querySelector('[data-customer-booking-search]');
            const customerBookingSort = customerBookingSearchForm?.querySelector('[data-customer-booking-sort]');
            const customerBookingCards = [...document.querySelectorAll('[data-customer-booking-card]')];
            const customerBookingTotal = document.querySelector('[data-customer-booking-total]');
            const customerEquipmentBookingCount = document.querySelector('[data-customer-booking-section="equipment"]');
            const customerTransportationBookingCount = document.querySelector('[data-customer-booking-section="transportation"]');
            const customerBookingSearchEmpty = document.querySelector('[data-customer-booking-search-empty]');

            const filterCustomerBookings = () => {
                const searchQuery = customerBookingSearch?.value.trim().toLocaleLowerCase() ?? '';
                const visibleCounts = { equipment: 0, transportation: 0 };

                customerBookingCards.forEach((card) => {
                    const isVisible = card.textContent.toLocaleLowerCase().includes(searchQuery);
                    card.hidden = !isVisible;

                    if (isVisible) {
                        visibleCounts[card.dataset.bookingType] += 1;
                    }
                });

                const totalVisibleBookings = visibleCounts.equipment + visibleCounts.transportation;

                if (customerBookingTotal) {
                    const label = customerBookingTotal.dataset.label;
                    customerBookingTotal.textContent = `${label} (${totalVisibleBookings} ${totalVisibleBookings === 1 ? 'booking' : 'bookings'})`;
                }

                if (customerEquipmentBookingCount) {
                    customerEquipmentBookingCount.textContent = `Equipment Bookings (${visibleCounts.equipment})`;
                }

                if (customerTransportationBookingCount) {
                    customerTransportationBookingCount.textContent = `Transportation Bookings (${visibleCounts.transportation})`;
                }

                if (customerBookingSearchEmpty) {
                    customerBookingSearchEmpty.hidden = totalVisibleBookings > 0;
                }
            };

            customerBookingSearch?.addEventListener('input', filterCustomerBookings);
            customerBookingSort?.addEventListener('change', () => customerBookingSearchForm.submit());
        </script>
    @endpush
@else
    @push('scripts')
        <script>
            const providerBookingSearchForm = document.querySelector('[data-provider-booking-search-form]');
            const providerBookingSearch = providerBookingSearchForm?.querySelector('[data-provider-booking-search]');
            const providerBookingSearchStatus = providerBookingSearchForm?.querySelector('[data-provider-booking-search-status]');
            const providerBookingSearchFeedback = document.querySelector('[data-provider-booking-search-feedback]');
            let providerBookingSearchTimeout;
            let providerBookingSearchController;

            const requestProviderBookingResults = async (targetUrl, addHistoryEntry = false) => {
                providerBookingSearchController?.abort();
                const controller = new AbortController();
                providerBookingSearchController = controller;

                try {
                    const response = await fetch(targetUrl, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                        signal: controller.signal,
                    });

                    if (!response.ok) {
                        throw new Error('Unable to search bookings. Please try again.');
                    }

                    const results = document.querySelector('[data-provider-booking-results]');
                    const fragment = document.createElement('template');
                    fragment.innerHTML = await response.text();
                    const replacement = fragment.content.firstElementChild;

                    if (providerBookingSearchController === controller && results && replacement) {
                        results.replaceWith(replacement);
                        providerBookingSearchFeedback.textContent = '';
                        const url = new URL(targetUrl, window.location.href);
                        history[addHistoryEntry ? 'pushState' : 'replaceState']({}, '', url);
                    }
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        providerBookingSearchFeedback.textContent = error.message;
                    }
                }
            };

            providerBookingSearch?.addEventListener('input', () => {
                window.clearTimeout(providerBookingSearchTimeout);
                providerBookingSearchController?.abort();
                providerBookingSearchTimeout = window.setTimeout(() => {
                    const url = new URL(providerBookingSearchForm.action, window.location.href);
                    url.searchParams.set('status', providerBookingSearchStatus.value);

                    if (providerBookingSearch.value.trim() !== '') {
                        url.searchParams.set('search', providerBookingSearch.value.trim());
                    }

                    requestProviderBookingResults(url, false);
                }, 300);
            });

            document.addEventListener('click', (event) => {
                const link = event.target instanceof Element
                    ? event.target.closest('[data-provider-booking-results] .pagination-wrap a')
                    : null;

                if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                    return;
                }

                event.preventDefault();
                requestProviderBookingResults(link.href, true);
            });

            window.addEventListener('popstate', () => {
                const url = new URL(window.location.href);
                providerBookingSearch.value = url.searchParams.get('search') ?? '';
                providerBookingSearchStatus.value = url.searchParams.get('status') ?? 'pending';
                requestProviderBookingResults(url, false);
            });
        </script>
    @endpush
@endif
