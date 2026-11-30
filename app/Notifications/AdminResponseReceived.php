<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class AdminResponseReceived extends Notification
{
    public function __construct(
        public int $complaintId,
        public string $subject,
        public string $body,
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
        return [
            'complaint_id' => $this->complaintId,
            'subject' => $this->subject,
            'title' => 'Admin replied to your report',
            'message' => $this->subject.': '.Str::limit($this->body, 120),
            'icon' => '📣',
        ];
    }
}
