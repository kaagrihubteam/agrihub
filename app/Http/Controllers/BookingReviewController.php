<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\TransportationBooking;
use App\Models\User;
use App\Notifications\BookingReviewReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookingReviewController extends Controller
{
    public function store(Request $request, Booking $booking): RedirectResponse
    {
        return $this->storeForBooking($request, $booking);
    }

    public function storeTransportation(Request $request, TransportationBooking $transportationBooking): RedirectResponse
    {
        return $this->storeForBooking($request, $transportationBooking);
    }

    private function storeForBooking(Request $request, Booking|TransportationBooking $booking): RedirectResponse
    {
        $reviewer = $request->user();
        $this->loadBookingProvider($booking);
        $reviewedUserId = $this->reviewedUserId($booking, $reviewer->id, $reviewer->role);
        abort_unless($reviewedUserId !== null, 404);

        $validated = $request->validate([
            'rating' => ['required', 'integer', Rule::in([1, 2, 3, 4, 5])],
            'review' => ['required', 'string', 'max:2000'],
        ]);

        $failure = DB::transaction(function () use ($booking, $reviewer, $reviewedUserId, $validated): ?string {
            $lockedBooking = match (true) {
                $booking instanceof Booking => Booking::query()
                    ->with('equipment')
                    ->lockForUpdate()
                    ->findOrFail($booking->id),
                default => TransportationBooking::query()
                    ->with('transportationService')
                    ->lockForUpdate()
                    ->findOrFail($booking->id),
            };

            if ($lockedBooking->status !== 'completed') {
                return 'You can only review completed bookings.';
            }

            $this->loadBookingProvider($lockedBooking);

            if ($this->reviewedUserId($lockedBooking, $reviewer->id, $reviewer->role) !== $reviewedUserId) {
                abort(404);
            }

            $existingReview = $lockedBooking->reviews()->where('reviewer_id', $reviewer->id)->first();

            if ($existingReview) {
                return 'You have already submitted a review for this booking. Reviews cannot be edited.';
            }

            $lockedBooking->reviews()->create([
                ...$validated,
                'reviewer_id' => $reviewer->id,
                'reviewed_user_id' => $reviewedUserId,
                'reviewer_role' => $reviewer->role,
            ]);

            return null;
        });

        if ($failure !== null) {
            return back()->withErrors(['rating' => $failure]);
        }

        $recipient = User::query()->findOrFail($reviewedUserId);

        if ($recipient->notifications_enabled) {
            $review = $booking->reviews()
                ->where('reviewer_id', $reviewer->id)
                ->firstOrFail();
            $bookingLabel = $booking instanceof Booking
                ? 'Equipment booking · '.($booking->equipment?->name ?? 'Equipment')
                : 'Transportation booking · '.($booking->transportationService?->name ?? 'Transportation service');

            $recipient->notify(new BookingReviewReceived($review, $reviewer, $bookingLabel));
        }

        $redirect = $booking instanceof Booking
            ? redirect()->route('bookings.show', $booking)
            : redirect()->route('bookings.index', ['status' => 'completed']);

        return $redirect->with('status', 'Your review was submitted.');
    }

    private function loadBookingProvider(Booking|TransportationBooking $booking): void
    {
        if ($booking instanceof Booking) {
            $booking->loadMissing('equipment');

            return;
        }

        $booking->loadMissing('transportationService');
    }

    private function reviewedUserId(Booking|TransportationBooking $booking, int $reviewerId, string $reviewerRole): ?int
    {
        $providerId = $booking instanceof Booking
            ? $booking->equipment?->provider_id
            : $booking->transportationService?->provider_id;

        if ($providerId === null) {
            return null;
        }

        $customerId = (int) $booking->user_id;
        $providerId = (int) $providerId;

        return match ($reviewerRole) {
            'user' => $customerId === $reviewerId
                ? $providerId
                : null,
            'provider' => $providerId === $reviewerId
                ? $customerId
                : null,
            default => null,
        };
    }
}
