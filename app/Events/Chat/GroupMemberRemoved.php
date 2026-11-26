<?php

namespace App\Events\Chat;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class GroupMemberRemoved implements ShouldBroadcastNow
{
    public function __construct(
        public int $conversationId,
        public array $recipientIds,
        public int $userId,
        public int $removedBy,
        public string $removedAt,
    ) {}

    public function broadcastOn(): array
    {
        return array_map(
            fn (int $userId) => new PrivateChannel("chat.user.{$userId}"),
            $this->recipientIds
        );
    }

    public function broadcastAs(): string
    {
        return 'chat.group.member.removed';
    }

    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->conversationId,
            'user_id' => $this->userId,
            'removed_by' => $this->removedBy,
            'removed_at' => $this->removedAt,
        ];
    }
}
