@php
    $myBookingReview = $booking->reviews->firstWhere('reviewer_id', auth()->id());
    $reviewTarget = auth()->user()->role === 'user' ? 'provider' : 'customer';
@endphp

@if (! $booking->equipment)
    <p>The listing was removed, so new booking reviews are unavailable.</p>
@elseif ($myBookingReview)
    <p>Your review has already been submitted and cannot be edited.</p>
    <div class="booking-party-review">
        <div><strong>Your rating</strong><span>{{ $myBookingReview->rating }} out of 5</span></div>
        <p><strong>Your review:</strong> {{ $myBookingReview->review }}</p>
    </div>
@else
    <p>Share your experience with this {{ $reviewTarget }}.</p>
    <form class="booking-party-review-form" method="POST" action="{{ route('bookings.party-review.store', $booking) }}">
        @csrf
        <fieldset class="booking-star-rating">
            <legend>Rating</legend>
            @foreach ([5, 4, 3, 2, 1] as $rating)
                <input
                    id="{{ $reviewFormPrefix }}-rating-{{ $rating }}"
                    type="radio"
                    name="rating"
                    value="{{ $rating }}"
                    aria-label="{{ $rating }} star{{ $rating === 1 ? '' : 's' }}"
                    @checked((int) old('rating') === $rating)
                    required
                >
                <label for="{{ $reviewFormPrefix }}-rating-{{ $rating }}" title="{{ $rating }} star{{ $rating === 1 ? '' : 's' }}">★</label>
            @endforeach
        </fieldset>
        <div class="field">
            <label for="{{ $reviewFormPrefix }}-comment">Review</label>
            <textarea id="{{ $reviewFormPrefix }}-comment" name="review" rows="3" maxlength="2000" required>{{ old('review') }}</textarea>
        </div>
        <button class="btn btn-primary" type="submit">Submit Review</button>
    </form>
@endif
