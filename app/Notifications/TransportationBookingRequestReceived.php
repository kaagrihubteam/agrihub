<?php

namespace App\Notifications;

use App\Models\TransportationBooking;
use Illuminate\Notifications\Notification;

class TransportationBookingRequestReceived extends Notification
{
    public function __construct(public TransportationBooking $booking) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'customer_name' => $this->booking->customer->name,
            'service_name' => $this->booking->transportationService->name,
            'service_date' => $this->booking->service_date->toDateString(),
        ];
    }
}
