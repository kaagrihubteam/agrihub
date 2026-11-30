<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class MessageReceived extends Notification
{
    public function __construct(
        public int $conversationId,
        public User $sender,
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
        $senderRole = $this->sender->role === 'provider' ? 'Provider' : 'Farmer';

        return [
            'conversation_id' => $this->conversationId,
            'sender_name' => $this->sender->name,
            'sender_role' => $senderRole,
            'title' => 'New message from '.$senderRole,
            'message' => $this->sender->name.': '.Str::limit($this->body, 120),
            'icon' => '💬',
        ];
    }
}
