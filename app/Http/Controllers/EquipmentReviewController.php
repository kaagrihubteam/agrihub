<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EquipmentReviewController extends Controller
{
    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $customer = $request->user();
        abort_unless($customer?->role === 'user' && $booking->user_id === $customer->id, 404);

        $validated = $request->validate([
            'rating' => ['required', 'integer', Rule::in([1, 2, 3, 4, 5])],
            'review' => ['nullable', 'string', 'max:2000'],
        ]);

        $failure = DB::transaction(function () use ($booking, $customer, $validated): ?string {
            $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            abort_unless($lockedBooking->equipment_id !== null, 404);

            if ($lockedBooking->status !== 'completed') {
                return 'You can only review completed rentals.';
            }

            if ($lockedBooking->equipmentReview()->exists()) {
                return 'You have already reviewed this rental.';
            }

            $lockedBooking->equipmentReview()->create([
                ...$validated,
                'equipment_id' => $lockedBooking->equipment_id,
                'reviewer_id' => $customer->id,
            ]);

            return null;
        });

        if ($failure !== null) {
            return back()->withErrors(['rating' => $failure]);
        }

        return redirect()
            ->route('bookings.show', $booking)
            ->with('status', 'Your equipment review was submitted.');
    }
}
