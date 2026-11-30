<?php

namespace App\Http\Controllers;

use App\Notifications\AdminResponseReceived;
use App\Notifications\BookingRequestReceived;
use App\Notifications\BookingReviewReceived;
use App\Notifications\BookingStatusChanged;
use App\Notifications\ComplaintStatusUpdated;
use App\Notifications\ComplaintSubmitted;
use App\Notifications\MessageReceived;
use App\Notifications\TransportationBookingRequestReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function open(Request $request, string $notificationId): RedirectResponse
    {
        $notification = $request->user()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();
        $notification->markAsRead();
        $data = $notification->data;

        $destination = match ($notification->type) {
            BookingRequestReceived::class => route('bookings.index', ['status' => 'pending'])
                .'#booking-'.(int) ($data['booking_id'] ?? 0),
            TransportationBookingRequestReceived::class => route('bookings.index', ['status' => 'pending'])
                .'#transportation-booking-'.(int) ($data['booking_id'] ?? 0),
            BookingStatusChanged::class => route('bookings.index', [
                'status' => match ($data['status'] ?? null) {
                    'confirmed' => 'approved',
                    'declined' => 'declined',
                    'completed' => 'completed',
                    'cancelled' => 'cancelled',
                    default => 'pending',
                },
            ]),
            MessageReceived::class => route('messages.show', (int) ($data['conversation_id'] ?? 0)),
            AdminResponseReceived::class => route('messages.support.show', (int) ($data['complaint_id'] ?? 0)),
            ComplaintStatusUpdated::class => route('profile.edit', ['section' => 'support']),
            ComplaintSubmitted::class => route('admin.complaints.index')
                .'#complaint-'.(int) ($data['complaint_id'] ?? 0),
            BookingReviewReceived::class => route('profile.edit'),
            default => route('profile.edit'),
        };

        return redirect()->to($destination);
    }

    public function markReviewAsRead(Request $request, string $notificationId): RedirectResponse
    {
        $request->user()
            ->unreadNotifications()
            ->where('id', $notificationId)
            ->where('type', BookingReviewReceived::class)
            ->firstOrFail()
            ->markAsRead();

        return redirect()->route('profile.edit');
    }
}
