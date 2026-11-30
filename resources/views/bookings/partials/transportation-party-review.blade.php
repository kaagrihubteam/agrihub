@if ($booking->status === 'completed' && $service)
    @php
        $myBookingReview = $booking->reviews->firstWhere('reviewer_id', auth()->id());
        $reviewTitle = auth()->user()->role === 'provider' ? 'Rate the customer' : 'Rate the provider';
    @endphp
    <section class="provider-modal-rating" aria-label="{{ $reviewTitle }}">
        <h4>{{ $reviewTitle }}</h4>
        @if ($myBookingReview)
            <p>Your review has already been submitted and cannot be edited.</p>
            <div class="booking-party-review">
                <div><strong>Your rating</strong><span>{{ $myBookingReview->rating }} out of 5</span></div>
                <p><strong>Your review:</strong> {{ $myBookingReview->review }}</p>
            </div>
        @else
            <form method="POST" action="{{ route('transportation.bookings.party-review.store', $booking) }}" class="provider-modal-rating-form">
                @csrf
                <fieldset class="booking-star-rating">
                    <legend>Rating</legend>
                    @foreach ([5, 4, 3, 2, 1] as $rating)
                        <input
                            id="transportation-review-rating-{{ $booking->id }}-{{ $rating }}"
                            type="radio"
                            name="rating"
                            value="{{ $rating }}"
                            aria-label="{{ $rating }} star{{ $rating === 1 ? '' : 's' }}"
                            @checked((int) old('rating') === $rating)
                            required
                        >
                        <label for="transportation-review-rating-{{ $booking->id }}-{{ $rating }}" title="{{ $rating }} star{{ $rating === 1 ? '' : 's' }}">★</label>
                    @endforeach
                </fieldset>
                <div class="field">
                    <label for="transportation-review-comment-{{ $booking->id }}">Review</label>
                    <textarea id="transportation-review-comment-{{ $booking->id }}" name="review" rows="3" maxlength="2000" required>{{ old('review') }}</textarea>
                </div>
                <button class="btn btn-primary" type="submit">Submit Review</button>
            </form>
        @endif
    </section>
@endif
