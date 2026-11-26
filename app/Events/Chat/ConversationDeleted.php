<?php

namespace App\Events\Chat;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class ConversationDeleted implements ShouldBroadcastNow
{
    public function __construct(
        public int $conversationId,
        public array $recipientIds,
        public int $deletedBy,
        public string $deletedAt,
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
        return 'chat.conversation.deleted';
    }

    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->conversationId,
            'deleted_by' => $this->deletedBy,
            'deleted_at' => $this->deletedAt,
        ];
    }
}
