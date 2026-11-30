<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class ComplaintStatusUpdated extends Notification
{
    public function __construct(
        public int $complaintId,
        public string $subject,
        public string $status,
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
        $statusLabel = match ($this->status) {
            'in_review' => 'in review',
            default => ucfirst($this->status),
        };

        return [
            'complaint_id' => $this->complaintId,
            'subject' => $this->subject,
            'status' => $this->status,
            'status_label' => $statusLabel,
            'title' => 'Admin updated your report status',
            'message' => $this->subject.' is now '.$statusLabel.'.',
            'icon' => '📣',
        ];
    }
}
