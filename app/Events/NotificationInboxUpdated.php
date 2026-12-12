<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class NotificationInboxUpdated implements ShouldBroadcastNow
{
    public function __construct(private array $userIds, private ?string $noticeKey = null) {}

    public function broadcastOn(): array
    {
        return array_map(fn (int $id) => new PrivateChannel('notifications.'.$id), $this->userIds);
    }

    public function broadcastAs(): string
    {
        return 'notifications.updated';
    }

    public function broadcastWith(): array
    {
        return $this->noticeKey === null ? [] : ['notice_key' => $this->noticeKey];
    }
}
