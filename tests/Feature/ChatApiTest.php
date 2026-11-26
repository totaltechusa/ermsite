<?php

namespace Tests\Feature;

use App\Events\Chat\ConversationCreated;
use App\Events\Chat\ConversationDeleted;
use App\Events\Chat\GroupMemberAdded;
use App\Events\Chat\GroupMemberRemoved;
use App\Events\Chat\GroupRenamed;
use App\Events\Chat\MessageDeleted;
use App\Events\Chat\MessageRead;
use App\Events\Chat\MessageSent;
use App\Events\Chat\MessageUpdated;
use App\Models\ChatConversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_direct_and_group_chats_are_available_to_authenticated_users_through_the_shared_api(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $anotherUser = User::factory()->create(['role' => 'user']);

        $this->getJson('/api/v1/chat/conversations')->assertUnauthorized();
        $this->actingAs($admin)
            ->get('/chat')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Chat/Index'));

        $created = $this->actingAs($admin)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'direct',
                'participant_ids' => [$user->id],
            ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'direct')
            ->assertJsonPath('data.name', $user->name);
        $directId = $created->json('data.id');

        $this->postJson('/api/v1/chat/conversations', [
            'type' => 'direct',
            'participant_ids' => [$user->id],
        ])->assertOk()->assertJsonPath('data.id', $directId);

        $this->postJson("/api/v1/chat/conversations/{$directId}/messages", [
            'body' => 'Hello from admin',
        ])->assertCreated()
            ->assertJsonPath('data.body', 'Hello from admin')
            ->assertJsonPath('data.sender.id', $admin->id);

        $this->actingAs($user)
            ->getJson("/api/v1/chat/conversations/{$directId}/messages")
            ->assertOk()
            ->assertJsonPath('data.0.body', 'Hello from admin');

        $group = $this->actingAs($admin)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'group',
                'title' => 'Project team',
                'participant_ids' => [$user->id, $anotherUser->id],
            ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'group')
            ->assertJsonPath('data.title', 'Project team')
            ->assertJsonPath('data.created_by', $admin->id)
            ->assertJsonCount(3, 'data.participants');
        $groupId = $group->json('data.id');

        $this->actingAs($anotherUser)
            ->getJson('/api/v1/chat/conversations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $groupId);
        $this->actingAs($anotherUser)
            ->postJson("/api/v1/chat/conversations/{$groupId}/messages", ['body' => 'Group hello'])
            ->assertCreated();

        $this->assertDatabaseHas('chat_messages', [
            'conversation_id' => $groupId,
            'user_id' => $anotherUser->id,
            'body' => 'Group hello',
        ]);
    }

    public function test_users_cannot_read_or_send_messages_in_conversations_they_do_not_belong_to(): void
    {
        $creator = User::factory()->create();
        $participant = User::factory()->create();
        $outsider = User::factory()->create();

        $conversationId = $this->actingAs($creator)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'direct',
                'participant_ids' => [$participant->id],
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($outsider)
            ->getJson("/api/v1/chat/conversations/{$conversationId}/messages")
            ->assertNotFound();
        $this->postJson("/api/v1/chat/conversations/{$conversationId}/messages", ['body' => 'Not allowed'])
            ->assertNotFound();
    }

    public function test_chat_user_search_and_pagination_support_group_member_selection(): void
    {
        $owner = User::factory()->create();
        foreach (['Aaron Picker', 'Mia Picker', 'Zoe Picker'] as $name) {
            User::factory()->create(['name' => $name]);
        }

        $this->actingAs($owner)
            ->getJson('/api/v1/chat/users?page=1&per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.last_page', 2)
            ->assertJsonPath('pagination.total', 3);

        $this->getJson('/api/v1/chat/users?page=2&per_page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Zoe Picker');

        $this->getJson('/api/v1/chat/users?search=Mia')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Mia Picker')
            ->assertJsonPath('pagination.total', 1);
    }

    public function test_chat_messages_can_include_private_image_and_file_attachments(): void
    {
        Storage::fake('local');
        Event::fake([MessageSent::class]);
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $outsider = User::factory()->create();

        $conversationId = $this->actingAs($sender)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'direct',
                'participant_ids' => [$receiver->id],
            ])
            ->assertCreated()
            ->json('data.id');
        $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l54AAAAASUVORK5CYII=');

        $response = $this->post("/api/v1/chat/conversations/{$conversationId}/messages", [
            'attachments' => [
                UploadedFile::fake()->createWithContent('photo.png', $pngContent),
                UploadedFile::fake()->createWithContent('brief.txt', 'Private attachment'),
            ],
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.body', '')
            ->assertJsonCount(2, 'data.attachments');

        $messageId = $response->json('data.id');
        $image = $response->json('data.attachments.0');
        $document = $response->json('data.attachments.1');
        $imagePath = DB::table('chat_attachments')->where('id', $image['id'])->value('path');
        Storage::disk('local')->assertExists($imagePath);
        Event::assertDispatched(MessageSent::class, fn (MessageSent $event) =>
            count($event->broadcastWith()['message']['attachments']) === 2
        );

        $this->actingAs($receiver)
            ->getJson("/api/v1/chat/conversations/{$conversationId}/messages")
            ->assertOk()
            ->assertJsonCount(2, 'data.0.attachments');
        $this->getJson("/api/v1/chat/conversations/{$conversationId}/messages?search=brief")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $messageId);
        $this->get("/api/v1/chat/conversations/{$conversationId}/attachments/{$image['id']}")
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $downloadResponse = $this->get("/api/v1/chat/conversations/{$conversationId}/attachments/{$document['id']}?download=1")
            ->assertOk();
        $this->assertStringContainsString('attachment', $downloadResponse->headers->get('Content-Disposition'));

        $this->actingAs($outsider)
            ->getJson("/api/v1/chat/conversations/{$conversationId}/attachments/{$image['id']}")
            ->assertNotFound();

        $this->actingAs($sender)
            ->deleteJson("/api/v1/chat/conversations/{$conversationId}/messages/{$messageId}")
            ->assertOk()
            ->assertJsonCount(0, 'data.attachments');
        Storage::disk('local')->assertMissing($imagePath);
        $this->actingAs($receiver)
            ->getJson("/api/v1/chat/conversations/{$conversationId}/attachments/{$image['id']}")
            ->assertNotFound();
    }

    public function test_chat_attachment_count_and_size_limits_are_validated(): void
    {
        Storage::fake('local');
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversationId = $this->actingAs($sender)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'direct',
                'participant_ids' => [$receiver->id],
            ])
            ->assertCreated()
            ->json('data.id');

        $tooManyFiles = [];
        for ($index = 0; $index < 11; $index++) {
            $tooManyFiles[] = UploadedFile::fake()->create("file-{$index}.txt", 1, 'text/plain');
        }
        $this->post("/api/v1/chat/conversations/{$conversationId}/messages", [
            'attachments' => $tooManyFiles,
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attachments');

        $this->post("/api/v1/chat/conversations/{$conversationId}/messages", [
            'attachments' => [UploadedFile::fake()->create('large.txt', 10241, 'text/plain')],
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attachments.0');
    }

    public function test_message_list_supports_search_and_pagination_with_newest_page_first(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversationId = $this->actingAs($sender)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'direct',
                'participant_ids' => [$receiver->id],
            ])
            ->assertCreated()
            ->json('data.id');

        $firstMessageId = null;
        foreach (['First older message', 'Second middle message', 'Third Needle message'] as $index => $body) {
            $message = $this->postJson("/api/v1/chat/conversations/{$conversationId}/messages", ['body' => $body])
                ->assertCreated();
            if ($index === 0) {
                $firstMessageId = $message->json('data.id');
            }
        }

        $this->getJson("/api/v1/chat/conversations/{$conversationId}/messages?page=1&per_page=2")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.body', 'Second middle message')
            ->assertJsonPath('data.1.body', 'Third Needle message')
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.last_page', 2)
            ->assertJsonPath('pagination.total', 3);

        $this->getJson("/api/v1/chat/conversations/{$conversationId}/messages?page=2&per_page=2")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.body', 'First older message');

        $this->getJson("/api/v1/chat/conversations/{$conversationId}/messages?search=Needle")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.body', 'Third Needle message')
            ->assertJsonPath('pagination.total', 1);

        $this->getJson("/api/v1/chat/conversations/{$conversationId}/messages?after_id={$firstMessageId}")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonMissingPath('pagination');
    }

    public function test_conversation_unread_counts_clear_as_messages_are_marked_read_and_broadcast_read_events(): void
    {
        Event::fake();
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $outsider = User::factory()->create();

        $conversationId = $this->actingAs($sender)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'direct',
                'participant_ids' => [$receiver->id],
            ])
            ->assertCreated()
            ->json('data.id');

        $firstMessageId = $this->postJson("/api/v1/chat/conversations/{$conversationId}/messages", [
            'body' => 'First unread',
        ])->assertCreated()->json('data.id');
        $secondMessageId = $this->postJson("/api/v1/chat/conversations/{$conversationId}/messages", [
            'body' => 'Second unread',
        ])->assertCreated()->json('data.id');

        $this->actingAs($receiver)
            ->getJson('/api/v1/chat/conversations')
            ->assertOk()
            ->assertJsonPath('data.0.unread_count', 2)
            ->assertJsonPath('data.0.last_read_message_id', 0);

        $this->patchJson("/api/v1/chat/conversations/{$conversationId}/read", [
            'message_id' => $firstMessageId,
        ])->assertOk()
            ->assertJsonPath('data.last_read_message_id', $firstMessageId)
            ->assertJsonPath('data.unread_count', 1);

        Event::assertDispatched(MessageRead::class, fn (MessageRead $event) =>
            $event->conversationId === $conversationId
            && $event->userId === $receiver->id
            && $event->lastReadMessageId === $firstMessageId
            && $event->broadcastAs() === 'chat.message.read'
            && $event->broadcastWith()['last_read_message_id'] === $firstMessageId
            && collect($event->broadcastOn())->every(
                fn ($channel) => $channel instanceof \Illuminate\Broadcasting\PrivateChannel
            )
        );

        $this->patchJson("/api/v1/chat/conversations/{$conversationId}/read", [
            'message_id' => $secondMessageId,
        ])->assertOk()
            ->assertJsonPath('data.unread_count', 0);
        Event::assertDispatchedTimes(MessageRead::class, 2);

        $this->getJson('/api/v1/chat/conversations')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $receiver->id,
                'last_read_message_id' => $secondMessageId,
            ]);

        $this->actingAs($outsider)
            ->patchJson("/api/v1/chat/conversations/{$conversationId}/read", [
                'message_id' => $secondMessageId,
            ])
            ->assertNotFound();
    }

    public function test_only_message_authors_can_edit_or_delete_and_deletion_is_shared(): void
    {
        $author = User::factory()->create();
        $participant = User::factory()->create();
        $outsider = User::factory()->create();

        $conversationId = $this->actingAs($author)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'direct',
                'participant_ids' => [$participant->id],
            ])
            ->assertCreated()
            ->json('data.id');

        $messageId = $this->postJson("/api/v1/chat/conversations/{$conversationId}/messages", [
            'body' => 'Original text',
        ])->assertCreated()->json('data.id');

        $this->actingAs($participant)
            ->patchJson("/api/v1/chat/conversations/{$conversationId}/messages/{$messageId}", [
                'body' => 'Unauthorized edit',
            ])
            ->assertForbidden();

        $this->actingAs($author)
            ->patchJson("/api/v1/chat/conversations/{$conversationId}/messages/{$messageId}", [
                'body' => 'Edited text',
            ])
            ->assertOk()
            ->assertJsonPath('data.body', 'Edited text')
            ->assertJsonPath('data.edited_at', fn ($value) => $value !== null);
        $this->actingAs($participant)
            ->getJson("/api/v1/chat/conversations/{$conversationId}/messages")
            ->assertOk()
            ->assertJsonPath('data.0.body', 'Edited text');

        $this->actingAs($outsider)
            ->deleteJson("/api/v1/chat/conversations/{$conversationId}/messages/{$messageId}")
            ->assertNotFound();

        $this->actingAs($author)
            ->deleteJson("/api/v1/chat/conversations/{$conversationId}/messages/{$messageId}")
            ->assertOk()
            ->assertJsonPath('data.body', 'This message was deleted')
            ->assertJsonPath('data.deleted_at', fn ($value) => $value !== null);

        $this->actingAs($participant)
            ->getJson("/api/v1/chat/conversations/{$conversationId}/messages")
            ->assertOk()
            ->assertJsonPath('data.0.body', 'This message was deleted');

        $this->assertDatabaseHas('chat_messages', [
            'id' => $messageId,
            'body' => '',
        ]);
    }

    public function test_a_participant_can_hide_a_conversation_without_deleting_it_for_others(): void
    {
        $author = User::factory()->create();
        $participant = User::factory()->create();
        $outsider = User::factory()->create();

        $conversationId = $this->actingAs($author)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'direct',
                'participant_ids' => [$participant->id],
            ])
            ->assertCreated()
            ->json('data.id');
        $messageId = $this->postJson("/api/v1/chat/conversations/{$conversationId}/messages", [
            'body' => 'Conversation message',
        ])->assertCreated()->json('data.id');

        $this->actingAs($outsider)
            ->deleteJson("/api/v1/chat/conversations/{$conversationId}")
            ->assertNotFound();

        $this->actingAs($participant)
            ->deleteJson("/api/v1/chat/conversations/{$conversationId}")
            ->assertOk();

        $this->actingAs($participant)
            ->getJson('/api/v1/chat/conversations')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/chat/conversations/{$conversationId}/messages")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($author);
        $this->getJson('/api/v1/chat/conversations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $conversationId);
        $this->getJson("/api/v1/chat/conversations/{$conversationId}/messages")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertDatabaseHas('chat_conversations', ['id' => $conversationId]);
        $this->assertDatabaseHas('chat_messages', ['id' => $messageId]);
        $this->assertNotNull(DB::table('chat_conversation_user')
            ->where('conversation_id', $conversationId)
            ->where('user_id', $participant->id)
            ->value('hidden_at'));
        $this->assertNull(DB::table('chat_conversation_user')
            ->where('conversation_id', $conversationId)
            ->where('user_id', $author->id)
            ->value('hidden_at'));
    }

    public function test_a_new_message_makes_a_hidden_conversation_visible_again(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversationId = $this->actingAs($sender)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'direct',
                'participant_ids' => [$receiver->id],
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($receiver)
            ->deleteJson("/api/v1/chat/conversations/{$conversationId}")
            ->assertOk();
        $this->getJson('/api/v1/chat/conversations')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($sender)
            ->postJson("/api/v1/chat/conversations/{$conversationId}/messages", [
                'body' => 'A new message',
            ])
            ->assertCreated();

        $this->actingAs($receiver)
            ->getJson('/api/v1/chat/conversations')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_hiding_a_group_chat_only_hides_it_for_that_participant(): void
    {
        $creator = User::factory()->create();
        $firstParticipant = User::factory()->create();
        $secondParticipant = User::factory()->create();
        $conversationId = $this->actingAs($creator)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'group',
                'title' => 'Shared group',
                'participant_ids' => [$firstParticipant->id, $secondParticipant->id],
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($firstParticipant)
            ->deleteJson("/api/v1/chat/conversations/{$conversationId}")
            ->assertOk();
        $this->getJson('/api/v1/chat/conversations')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($creator)
            ->getJson('/api/v1/chat/conversations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $conversationId);
        $this->actingAs($secondParticipant)
            ->getJson('/api/v1/chat/conversations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $conversationId);
    }

    public function test_conversation_list_supports_search_and_pagination(): void
    {
        $owner = User::factory()->create();
        foreach (['Search Needle', 'Another Contact', 'Third Contact'] as $name) {
            $contact = User::factory()->create(['name' => $name]);
            $this->actingAs($owner)
                ->postJson('/api/v1/chat/conversations', [
                    'type' => 'direct',
                    'participant_ids' => [$contact->id],
                ])
                ->assertCreated();
        }

        $this->actingAs($owner)
            ->getJson('/api/v1/chat/conversations?page=1&per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.last_page', 2)
            ->assertJsonPath('pagination.total', 3)
            ->assertJsonPath('pagination.has_more_pages', true);

        $this->getJson('/api/v1/chat/conversations?page=2&per_page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('pagination.current_page', 2);

        $this->getJson('/api/v1/chat/conversations?search=Needle')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Search Needle')
            ->assertJsonPath('pagination.total', 1);
    }

    public function test_new_group_conversation_appears_first_for_invitees_with_many_existing_chats(): void
    {
        $creator = User::factory()->create();
        $invitee = User::factory()->create();
        $anotherInvitee = User::factory()->create();

        for ($index = 0; $index < 21; $index++) {
            $conversation = ChatConversation::create([
                'type' => 'direct',
                'created_by' => $creator->id,
                'last_message_at' => now()->subDay(),
            ]);
            $conversation->participants()->attach([$creator->id, $invitee->id]);
        }

        $groupId = $this->actingAs($creator)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'group',
                'title' => 'New group',
                'participant_ids' => [$invitee->id, $anotherInvitee->id],
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($invitee)
            ->getJson('/api/v1/chat/conversations?per_page=20')
            ->assertOk()
            ->assertJsonPath('data.0.id', $groupId)
            ->assertJsonPath('data.0.title', 'New group')
            ->assertJsonPath('pagination.total', 22);
    }

    public function test_group_creator_can_add_remove_and_rename_members_with_private_events(): void
    {
        Event::fake([GroupMemberAdded::class, GroupMemberRemoved::class, GroupRenamed::class, MessageSent::class]);
        $creator = User::factory()->create();
        $firstMember = User::factory()->create();
        $secondMember = User::factory()->create();
        $newMember = User::factory()->create();

        $conversationId = $this->actingAs($creator)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'group',
                'title' => 'Original name',
                'participant_ids' => [$firstMember->id, $secondMember->id],
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($creator)
            ->postJson("/api/v1/chat/conversations/{$conversationId}/messages", [
                'body' => 'Message before member joined',
            ])
            ->assertCreated();

        $this->postJson("/api/v1/chat/conversations/{$conversationId}/participants", [
            'user_id' => $newMember->id,
        ])->assertCreated()
            ->assertJsonPath('data.id', $conversationId)
            ->assertJsonFragment(['id' => $newMember->id]);
        $expectedAddedRecipients = [$creator->id, $firstMember->id, $secondMember->id, $newMember->id];
        sort($expectedAddedRecipients);
        Event::assertDispatched(GroupMemberAdded::class, function (GroupMemberAdded $event) use (
            $conversationId,
            $creator,
            $newMember,
            $expectedAddedRecipients
        ) {
            $recipientIds = $event->recipientIds;
            sort($recipientIds);

            return $event->conversationId === $conversationId
                && $recipientIds === $expectedAddedRecipients
                && $event->broadcastAs() === 'chat.group.member.added'
                && $event->broadcastWith()['member']['id'] === $newMember->id
                && $event->broadcastWith()['added_by'] === $creator->id
                && in_array("private-chat.user.{$newMember->id}", array_map(
                    fn ($channel) => $channel->name,
                    $event->broadcastOn()
                ), true);
        });

        $this->actingAs($newMember)
            ->getJson('/api/v1/chat/conversations')
            ->assertOk()
            ->assertJsonPath('data.0.unread_count', 1)
            ->assertJsonFragment([
                'id' => $newMember->id,
                'last_read_message_id' => 0,
            ]);

        $this->actingAs($creator);
        $this->patchJson("/api/v1/chat/conversations/{$conversationId}", [
            'title' => 'Renamed group',
        ])->assertOk()
            ->assertJsonPath('data.title', 'Renamed group');
        Event::assertDispatched(GroupRenamed::class, fn (GroupRenamed $event) =>
            $event->conversationId === $conversationId
            && $event->title === 'Renamed group'
            && in_array($newMember->id, $event->recipientIds, true)
        );

        $this->deleteJson("/api/v1/chat/conversations/{$conversationId}/participants/{$firstMember->id}")
            ->assertOk()
            ->assertJsonCount(3, 'data.participants');
        $expectedRemovedRecipients = [$creator->id, $secondMember->id, $newMember->id, $firstMember->id];
        sort($expectedRemovedRecipients);
        Event::assertDispatched(GroupMemberRemoved::class, function (GroupMemberRemoved $event) use (
            $conversationId,
            $creator,
            $firstMember,
            $expectedRemovedRecipients
        ) {
            $recipientIds = $event->recipientIds;
            sort($recipientIds);

            return $event->conversationId === $conversationId
                && $event->userId === $firstMember->id
                && $recipientIds === $expectedRemovedRecipients
                && $event->broadcastAs() === 'chat.group.member.removed'
                && $event->broadcastWith()['user_id'] === $firstMember->id
                && $event->broadcastWith()['removed_by'] === $creator->id
                && in_array("private-chat.user.{$firstMember->id}", array_map(
                    fn ($channel) => $channel->name,
                    $event->broadcastOn()
                ), true);
        });

        $this->actingAs($firstMember)
            ->getJson('/api/v1/chat/conversations')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_only_group_creator_or_system_admin_can_manage_others_but_members_can_leave(): void
    {
        Event::fake([GroupMemberRemoved::class, GroupRenamed::class]);
        $creator = User::factory()->create();
        $member = User::factory()->create();
        $otherMember = User::factory()->create();
        $newUser = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $conversationId = $this->actingAs($creator)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'group',
                'title' => 'Team',
                'participant_ids' => [$member->id, $otherMember->id],
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($member)
            ->postJson("/api/v1/chat/conversations/{$conversationId}/participants", [
                'user_id' => $newUser->id,
            ])->assertForbidden();
        $this->patchJson("/api/v1/chat/conversations/{$conversationId}", [
            'title' => 'Not allowed',
        ])->assertForbidden();
        $this->deleteJson("/api/v1/chat/conversations/{$conversationId}/participants/{$otherMember->id}")
            ->assertForbidden();

        $this->deleteJson("/api/v1/chat/conversations/{$conversationId}/participants/{$member->id}")
            ->assertOk()
            ->assertJsonPath('message', 'You left the group.');
        Event::assertDispatched(GroupMemberRemoved::class, fn (GroupMemberRemoved $event) =>
            $event->userId === $member->id
            && $event->removedBy === $member->id
        );

        $this->actingAs($admin)
            ->patchJson("/api/v1/chat/conversations/{$conversationId}", [
                'title' => 'Admin renamed',
            ])->assertOk()
            ->assertJsonPath('data.title', 'Admin renamed');
        Event::assertDispatched(GroupRenamed::class, fn (GroupRenamed $event) =>
            $event->renamedBy === $admin->id
        );
    }

    public function test_chat_mutations_broadcast_private_inbox_events_with_api_shaped_messages(): void
    {
        Event::fake([
            ConversationCreated::class,
            ConversationDeleted::class,
            MessageDeleted::class,
            MessageSent::class,
            MessageUpdated::class,
        ]);
        $sender = User::factory()->create();
        $receiver = User::factory()->create();

        $conversationId = $this->actingAs($sender)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'direct',
                'participant_ids' => [$receiver->id],
            ])
            ->assertCreated()
            ->json('data.id');

        Event::assertDispatched(ConversationCreated::class, function (ConversationCreated $event) use ($receiver, $conversationId) {
            return $event->broadcastWith()['conversation_id'] === $conversationId
                && in_array($receiver->id, $event->recipientIds, true)
                && in_array("private-chat.user.{$receiver->id}", array_map(
                    fn ($channel) => $channel->name,
                    $event->broadcastOn()
                ), true);
        });

        $messageId = $this->postJson("/api/v1/chat/conversations/{$conversationId}/messages", [
            'body' => 'Initial body',
        ])->assertCreated()->json('data.id');
        Event::assertDispatched(MessageSent::class, fn (MessageSent $event) =>
            $event->broadcastWith()['message']['body'] === 'Initial body'
            && in_array("private-chat.user.{$receiver->id}", array_map(
                fn ($channel) => $channel->name,
                $event->broadcastOn()
            ), true)
        );

        $this->patchJson("/api/v1/chat/conversations/{$conversationId}/messages/{$messageId}", [
            'body' => 'Updated body',
        ])->assertOk();
        Event::assertDispatched(MessageUpdated::class, fn (MessageUpdated $event) =>
            $event->broadcastWith()['message']['body'] === 'Updated body'
        );

        $this->deleteJson("/api/v1/chat/conversations/{$conversationId}/messages/{$messageId}")
            ->assertOk();
        Event::assertDispatched(MessageDeleted::class, fn (MessageDeleted $event) =>
            $event->broadcastWith()['message']['body'] === 'This message was deleted'
        );

        $this->deleteJson("/api/v1/chat/conversations/{$conversationId}")
            ->assertOk();
        Event::assertDispatched(ConversationDeleted::class, fn (ConversationDeleted $event) =>
            $event->broadcastWith()['conversation_id'] === $conversationId
            && $event->recipientIds === [$sender->id]
            && in_array("private-chat.user.{$sender->id}", array_map(
                fn ($channel) => $channel->name,
                $event->broadcastOn()
            ), true)
            && !in_array("private-chat.user.{$receiver->id}", array_map(
                fn ($channel) => $channel->name,
                $event->broadcastOn()
            ), true)
        );
    }

    public function test_private_chat_inbox_auth_accepts_a_user_token_only_for_that_users_channel(): void
    {
        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher.key' => 'test-key',
            'broadcasting.connections.pusher.secret' => 'test-secret',
            'broadcasting.connections.pusher.app_id' => 'test-app',
            'broadcasting.connections.pusher.options' => [
                'cluster' => 'mt1',
                'host' => '127.0.0.1',
                'port' => 6001,
                'scheme' => 'http',
                'useTLS' => false,
            ],
        ]);
        Broadcast::setDefaultDriver('pusher');
        require base_path('routes/channels.php');

        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $token = $user->createToken('broadcast-auth-test')->plainTextToken;

        $this->withToken($token)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '123.456',
                'channel_name' => "private-chat.user.{$user->id}",
            ])
            ->assertOk();

        $this->postJson('/broadcasting/auth', [
            'socket_id' => '123.456',
            'channel_name' => "private-chat.user.{$otherUser->id}",
        ])->assertForbidden();
    }

    public function test_mobile_bearer_tokens_can_list_users_and_create_group_conversations(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $firstInvitee = User::factory()->create(['role' => 'admin']);
        $secondInvitee = User::factory()->create(['role' => 'user']);
        $inactiveUser = User::factory()->create(['status' => 'inactive']);
        $token = $user->createToken('chat-test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/chat/users')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonMissing(['id' => $user->id])
            ->assertJsonMissing(['id' => $inactiveUser->id]);

        $this->postJson('/api/v1/chat/conversations', [
            'type' => 'group',
            'title' => 'Mobile group',
            'participant_ids' => [$firstInvitee->id, $secondInvitee->id],
        ])->assertCreated()
            ->assertJsonPath('data.title', 'Mobile group')
            ->assertJsonCount(3, 'data.participants');
    }

    public function test_conversation_creation_rejects_self_inactive_and_invalid_group_participants(): void
    {
        $user = User::factory()->create();
        $inactiveUser = User::factory()->create(['status' => 'inactive']);
        $activeUser = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/v1/chat/conversations', [
                'type' => 'direct',
                'participant_ids' => [$user->id],
            ])
            ->assertUnprocessable();

        $this->postJson('/api/v1/chat/conversations', [
            'type' => 'direct',
            'participant_ids' => [$inactiveUser->id],
        ])->assertUnprocessable();

        $this->postJson('/api/v1/chat/conversations', [
            'type' => 'direct',
            'participant_ids' => [$activeUser->id, $inactiveUser->id],
        ])->assertUnprocessable();

        $this->postJson('/api/v1/chat/conversations', [
            'type' => 'group',
            'title' => 'Too small',
            'participant_ids' => [$activeUser->id],
        ])->assertUnprocessable();
    }
}
