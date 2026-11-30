<?php

namespace App\Notifications;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Notifications\Notification;

class ComplaintSubmitted extends Notification
{
    public function __construct(
        public Complaint $complaint,
        public User $reporter,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'complaint_id' => $this->complaint->id,
            'subject' => $this->complaint->subject,
            'message' => $this->complaint->message,
            'reporter_name' => $this->reporter->name,
            'reporter_role' => $this->complaint->reporter_role,
        ];
    }
}
