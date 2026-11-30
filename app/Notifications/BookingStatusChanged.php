<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class BookingStatusChanged extends Notification
{
    public function __construct(
        public string $bookingType,
        public int $bookingId,
        public string $listingName,
        public string $status,
        public string $actorRole,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $bookingLabel = $this->bookingType === 'transportation' ? 'transportation' : 'equipment';
        $statusLabel = match ($this->status) {
            'confirmed' => 'approved',
            'declined' => 'declined',
            'completed' => 'completed',
            'cancelled' => 'cancelled',
            default => ucfirst($this->status),
        };
        $cancelledByFarmer = $this->actorRole === 'user';
        $message = $cancelledByFarmer
            ? "Farmer cancelled the {$bookingLabel} booking for {$this->listingName}."
            : "Your {$bookingLabel} booking for {$this->listingName} was {$statusLabel} by your provider.";

        if ($this->status === 'completed' && ! $cancelledByFarmer) {
            $message .= ' You can now rate and review your provider.';
        }

        return [
            'booking_type' => $this->bookingType,
            'booking_id' => $this->bookingId,
            'listing_name' => $this->listingName,
            'status' => $this->status,
            'status_label' => $statusLabel,
            'actor_role' => $this->actorRole,
            'title' => $cancelledByFarmer ? 'Farmer cancelled a booking' : 'Booking status updated',
            'message' => $message,
            'icon' => $this->bookingType === 'transportation' ? '🚚' : '🚜',
        ];
    }
}
