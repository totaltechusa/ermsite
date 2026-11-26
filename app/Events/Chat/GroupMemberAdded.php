<?php

namespace App\Events\Chat;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class GroupMemberAdded implements ShouldBroadcastNow
{
    public function __construct(
        public int $conversationId,
        public array $recipientIds,
        public array $member,
        public int $addedBy,
        public string $addedAt,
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
        return 'chat.group.member.added';
    }

    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->conversationId,
            'member' => $this->member,
            'added_by' => $this->addedBy,
            'added_at' => $this->addedAt,
        ];
    }
}
