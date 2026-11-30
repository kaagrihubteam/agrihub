<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Notifications\Notification;

class BookingRequestReceived extends Notification
{
    public function __construct(
        public Booking $booking,
        public User $customer,
        public Equipment $equipment,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'customer_name' => $this->customer->name,
            'equipment_name' => $this->equipment->name,
            'start_date' => $this->booking->start_date->toDateString(),
            'end_date' => $this->booking->end_date->toDateString(),
            'farm_location' => $this->booking->farm_location,
            'customer_note' => $this->booking->customer_note,
        ];
    }
}
