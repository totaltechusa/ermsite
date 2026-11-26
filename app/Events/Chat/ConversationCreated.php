<?php

namespace App\Events\Chat;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class ConversationCreated implements ShouldBroadcastNow
{
    public function __construct(
        public int $conversationId,
        public array $recipientIds,
        public string $type,
        public ?string $title,
        public int $createdBy,
        public string $createdAt,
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
        return 'chat.conversation.created';
    }

    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->conversationId,
            'type' => $this->type,
            'title' => $this->title,
            'created_by' => $this->createdBy,
            'created_at' => $this->createdAt,
        ];
    }
}
