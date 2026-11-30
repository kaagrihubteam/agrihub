@extends('layouts.dashboard')

@section('title', 'Booking Details')

@section('content')
    @php
        $bookingStatus = $booking->status === 'confirmed' ? 'Approved' : ucfirst($booking->status);
        $quantity = (int) ($booking->quantity ?? ($booking->start_date->diffInDays($booking->end_date) + 1));
        $quantityUnit = $booking->quantity_unit ?? 'day';
        $quantityUnitLabel = in_array(strtolower($quantityUnit), ['hc', 'hr'], true)
            ? strtolower($quantityUnit)
            : match ($quantityUnit) {
                'day' => $quantity === 1 ? 'day' : 'days',
                'trip' => $quantity === 1 ? 'trip' : 'trips',
                default => $quantityUnit,
            };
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
        $equipmentImage = $equipment?->image ?: ($equipment ? ($equipmentImages[$equipment->name] ?? null) : null);
        $todayInManila = today('Asia/Manila')->toDateString();
    @endphp

    <section class="panel booking-detail-panel">
        <div class="booking-page-heading">
            <div>
                <h2>{{ $equipment?->name ?? 'Deleted listing' }}</h2>
                <span class="badge badge-{{ $bookingStatus }}">{{ $bookingStatus }}</span>
            </div>
            <div class="booking-detail-actions">
                @if (auth()->user()->role === 'user' && $booking->status === 'pending')
                    <form method="POST" action="{{ route('bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel this equipment request?')">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-warning btn-sm" type="submit">Cancel Request</button>
                    </form>
                @endif
                @if (auth()->user()->role === 'provider' && $booking->status === 'confirmed' && $booking->end_date->toDateString() <= $todayInManila)
                    <form method="POST" action="{{ route('bookings.status', $booking) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="completed">
                        <button class="btn btn-success btn-sm" type="submit">Mark Completed</button>
                    </form>
                @endif
                <a class="btn btn-outline btn-sm" href="{{ route('bookings.index') }}">Back to Bookings</a>
            </div>
        </div>

        @if (auth()->user()->role === 'provider' && $booking->status === 'confirmed' && $booking->end_date->toDateString() > $todayInManila)
            <p class="booking-completion-note">This rental is scheduled through {{ $booking->end_date->format('F j, Y') }}. You can mark it completed on or after that date; both parties can then submit a review.</p>
        @elseif (auth()->user()->role === 'user' && $booking->status === 'confirmed')
            <p class="booking-completion-note">Ratings are available after the rental ends and the provider marks this booking completed ({{ $booking->end_date->format('F j, Y') }}).</p>
        @endif

        @if ($equipmentImage)
            <div class="booking-detail-image">
                <img src="{{ asset('images/agrihub/'.$equipmentImage) }}" alt="{{ $equipment->name }}">
            </div>
        @elseif ($equipment)
            <div class="booking-detail-image booking-detail-image-placeholder" aria-hidden="true">🚜</div>
        @endif

        <dl class="equipment-detail-list">
            <div>
                <dt>Date Rented</dt>
                <dd>{{ $booking->start_date->format('F j, Y') }}@if ($booking->start_date->format('Y-m-d') !== $booking->end_date->format('Y-m-d')) – {{ $booking->end_date->format('F j, Y') }}@endif</dd>
            </div>
            <div>
                <dt>Quantity</dt>
                <dd>{{ $quantity }} {{ $quantityUnitLabel }}</dd>
            </div>
            @if ($booking->farm_location)
                <div>
                    <dt>Farm Location</dt>
                    <dd>{{ $booking->farm_location }}</dd>
                </div>
            @endif
            @if ($booking->customer_note)
                <div>
                    <dt>Additional Notes</dt>
                    <dd>{{ $booking->customer_note }}</dd>
                </div>
            @endif
            @if ($equipment)
                <div>
                    <dt>Destination</dt>
                    <dd>{{ $equipment->location }}</dd>
                </div>
                <div>
                    <dt>Operator</dt>
                    <dd>{{ $equipment->operator_name ?: 'Not provided' }}</dd>
                </div>
                <div>
                    <dt>Provider</dt>
                    <dd>{{ $equipment->provider->name }}</dd>
                </div>
                <div>
                    <dt>Rental Rate</dt>
                    <dd>₱{{ number_format((float) $equipment->daily_rate, 2) }} / {{ $booking->quantity_unit ?? $equipment->price_type }}</dd>
                </div>
            @else
                <div>
                    <dt>Equipment</dt>
                    <dd>Deleted listing</dd>
                </div>
            @endif
            <div>
                <dt>Total</dt>
                <dd>₱{{ number_format((float) $booking->total_price, 2) }}</dd>
            </div>
        </dl>

        @if ($booking->status === 'completed' && in_array(auth()->user()->role, ['user', 'provider'], true))
            @php($myBookingReview = $booking->reviews->firstWhere('reviewer_id', auth()->id()))
            <section class="booking-party-review-panel">
                <h3>{{ auth()->user()->role === 'user' ? 'Rate the provider' : 'Rate the customer' }}</h3>
                @include('bookings.partials.party-review-form', [
                    'booking' => $booking,
                    'reviewFormPrefix' => 'booking-detail-review',
                ])
                @if ($booking->reviews->isNotEmpty())
                    <div class="booking-party-reviews">
                        @foreach ($booking->reviews as $review)
                            <article class="booking-party-review">
                                <div>
                                    <strong>{{ $review->reviewer->name }}</strong>
                                    <span>{{ $review->reviewer_role === 'user' ? 'Farmer' : 'Provider' }}</span>
                                </div>
                                <p class="booking-review-stars" aria-label="{{ $review->rating }} out of 5 stars">
                                    @for ($star = 1; $star <= 5; $star++)
                                        <span class="{{ $star <= $review->rating ? 'filled-star' : 'empty-star' }}" aria-hidden="true">{{ $star <= $review->rating ? '★' : '☆' }}</span>
                                    @endfor
                                </p>
                                <p>{{ $review->review }}</p>
                                <time datetime="{{ $review->created_at->toAtomString() }}">{{ $review->created_at->format('M j, Y') }}</time>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

    </section>
@endsection
