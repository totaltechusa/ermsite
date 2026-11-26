<?php

namespace App\Http\Controllers;

use App\Events\Chat\ConversationCreated;
use App\Events\Chat\ConversationDeleted;
use App\Events\Chat\GroupMemberAdded;
use App\Events\Chat\GroupMemberRemoved;
use App\Events\Chat\GroupRenamed;
use App\Events\Chat\MessageDeleted;
use App\Events\Chat\MessageRead;
use App\Events\Chat\MessageSent;
use App\Events\Chat\MessageUpdated;
use App\Models\ChatAttachment;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class ChatController extends Controller
{
    public function page(): Response
    {
        return Inertia::render('Chat/Index');
    }

    public function users(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $users = User::query()
            ->where('status', 'active')
            ->whereKeyNot($request->user()->id)
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate($validated['per_page'] ?? 100, ['id', 'name', 'email', 'role', 'profile_photo_path'])
            ->withQueryString();

        return response()->json([
            'data' => $users->getCollection()->map(fn (User $user) => $this->userData($user))->values(),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'from' => $users->firstItem(),
                'to' => $users->lastItem(),
                'has_more_pages' => $users->hasMorePages(),
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');
        $userId = (int) $request->user()->id;
        $query = $request->user()->chatConversations()
            ->withCount(['messages as unread_count' => fn ($messages) => $messages
                ->where('chat_messages.user_id', '!=', $userId)
                ->whereNull('chat_messages.deleted_at')
                ->whereRaw(
                    'chat_messages.id > COALESCE((SELECT chat_conversation_user.last_read_message_id'
                    .' FROM chat_conversation_user'
                    .' WHERE chat_conversation_user.conversation_id = chat_messages.conversation_id'
                    .' AND chat_conversation_user.user_id = ?), 0)',
                    [$userId]
                )])
            ->with([
                'participants:id,name,email,role,profile_photo_path',
                'messages' => fn ($query) => $query->latest('id')->limit(1)
                    ->with([
                        'sender' => fn ($sender) => $sender->withTrashed()->select('id', 'name'),
                        'attachments',
                    ]),
            ])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search, $userId) {
                $query->where('chat_conversations.title', 'like', "%{$search}%")
                    ->orWhereHas('participants', fn ($participants) => $participants
                        ->whereKeyNot($userId)
                        ->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('messages', fn ($messages) => $messages
                        ->where('body', 'like', "%{$search}%"));
            }))
            ->orderByRaw('COALESCE(chat_conversations.last_message_at, chat_conversations.created_at) DESC')
            ->orderByDesc('chat_conversations.id');
        $conversations = $query
            ->paginate($validated['per_page'] ?? 20)
            ->withQueryString();
        $data = $conversations->getCollection()
            ->map(fn (ChatConversation $conversation) => $this->conversationData($conversation, $userId))
            ->values();

        return response()->json([
            'data' => $data,
            'pagination' => [
                'current_page' => $conversations->currentPage(),
                'last_page' => $conversations->lastPage(),
                'per_page' => $conversations->perPage(),
                'total' => $conversations->total(),
                'from' => $conversations->firstItem(),
                'to' => $conversations->lastItem(),
                'has_more_pages' => $conversations->hasMorePages(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:direct,group'],
            'title' => ['required_if:type,group', 'nullable', 'string', 'max:100'],
            'participant_ids' => ['required', 'array', 'min:1', 'max:50'],
            'participant_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $participantIds = collect($validated['participant_ids'])->map(fn ($id) => (int) $id);
        $minimumParticipants = $validated['type'] === 'group' ? 2 : 1;
        if (
            $participantIds->count() < $minimumParticipants
            || ($validated['type'] === 'direct' && $participantIds->count() !== 1)
            || $participantIds->contains($request->user()->id)
        ) {
            throw ValidationException::withMessages([
                'participant_ids' => ['Select the required number of other active users.'],
            ]);
        }

        $participants = User::query()
            ->whereIn('id', $participantIds)
            ->where('status', 'active')
            ->get(['id']);

        if ($participants->count() !== $participantIds->count()) {
            throw ValidationException::withMessages([
                'participant_ids' => ['One or more selected users are unavailable.'],
            ]);
        }

        if ($validated['type'] === 'direct') {
            $existing = ChatConversation::query()
                ->where('type', 'direct')
                ->whereHas('participants', fn ($query) => $query->whereKey($request->user()->id))
                ->whereHas('participants', fn ($query) => $query->whereKey($participantIds->first()))
                ->withCount('participants')
                ->get()
                ->first(fn (ChatConversation $conversation) => $conversation->participants_count === 2);

            if ($existing) {
                $existing->participants()->updateExistingPivot($request->user()->id, [
                    'hidden_at' => null,
                ]);
                $existing->load('participants:id,name,email,role,profile_photo_path');

                return response()->json([
                    'data' => $this->conversationData($existing, $request->user()->id),
                ]);
            }
        }

        $conversation = DB::transaction(function () use ($request, $validated, $participants) {
            $conversation = ChatConversation::create([
                'type' => $validated['type'],
                'title' => $validated['type'] === 'group' ? trim($validated['title']) : null,
                'created_by' => $request->user()->id,
            ]);
            $conversation->participants()->attach(
                $participants->pluck('id')->push($request->user()->id)->unique()->all()
            );

            return $conversation;
        });

        $conversation->load('participants:id,name,email,role,profile_photo_path');
        event(new ConversationCreated(
            conversationId: $conversation->id,
            recipientIds: $conversation->participants->pluck('id')->map(fn ($id) => (int) $id)->all(),
            type: $conversation->type,
            title: $conversation->title,
            createdBy: (int) $request->user()->id,
            createdAt: $conversation->created_at->toISOString(),
        ));

        return response()->json([
            'data' => $this->conversationData($conversation, $request->user()->id),
        ], 201);
    }

    public function addParticipant(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->authorizeGroupManager($request, $conversation);
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);
        $member = User::query()
            ->whereKey($validated['user_id'])
            ->where('status', 'active')
            ->first();

        if (!$member) {
            throw ValidationException::withMessages([
                'user_id' => ['The selected user is unavailable.'],
            ]);
        }

        DB::transaction(function () use ($conversation, $member) {
            $lockedConversation = ChatConversation::query()
                ->whereKey($conversation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedConversation->participants()->whereKey($member->id)->exists()) {
                throw ValidationException::withMessages([
                    'user_id' => ['This user is already a group member.'],
                ]);
            }
            if ($lockedConversation->participants()->count() >= 51) {
                throw ValidationException::withMessages([
                    'user_id' => ['A group can contain up to 50 invited members.'],
                ]);
            }

            $lockedConversation->participants()->attach($member->id);
        });

        $this->loadConversationDetails($conversation);
        $recipientIds = $conversation->participants
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
        event(new GroupMemberAdded(
            conversationId: (int) $conversation->id,
            recipientIds: $recipientIds,
            member: $this->userData($member),
            addedBy: (int) $request->user()->id,
            addedAt: now()->toISOString(),
        ));

        return response()->json([
            'data' => $this->conversationData($conversation, (int) $request->user()->id),
        ], 201);
    }

    public function removeParticipant(Request $request, ChatConversation $conversation, User $participant): JsonResponse
    {
        $this->ensureGroupConversation($conversation);
        $requestingUserId = (int) $request->user()->id;
        $isSelfRemoval = (int) $participant->id === $requestingUserId;

        if (!$isSelfRemoval) {
            $this->authorizeGroupManager($request, $conversation);
        }

        abort_unless($conversation->participants()->whereKey($participant->id)->exists(), 404);
        $conversation->participants()->detach($participant->id);
        $remainingParticipantIds = $conversation->participants()
            ->pluck('users.id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $recipientIds = array_values(array_unique([
            ...$remainingParticipantIds,
            (int) $participant->id,
        ]));
        event(new GroupMemberRemoved(
            conversationId: (int) $conversation->id,
            recipientIds: $recipientIds,
            userId: (int) $participant->id,
            removedBy: $requestingUserId,
            removedAt: now()->toISOString(),
        ));

        $this->loadConversationDetails($conversation);

        return response()->json([
            'message' => $isSelfRemoval ? 'You left the group.' : 'Group member removed.',
            'data' => $this->conversationData($conversation, $requestingUserId),
        ]);
    }

    public function renameGroup(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->authorizeGroupManager($request, $conversation);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
        ]);
        $title = trim($validated['title']);
        if ($title === '') {
            throw ValidationException::withMessages([
                'title' => ['A group name is required.'],
            ]);
        }

        $conversation->update(['title' => $title]);
        $this->loadConversationDetails($conversation);
        event(new GroupRenamed(
            conversationId: (int) $conversation->id,
            recipientIds: $conversation->participants->pluck('id')->map(fn ($id) => (int) $id)->all(),
            title: $title,
            renamedBy: (int) $request->user()->id,
            renamedAt: now()->toISOString(),
        ));

        return response()->json([
            'data' => $this->conversationData($conversation, (int) $request->user()->id),
        ]);
    }

    public function messages(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);
        $validated = $request->validate([
            'after_id' => ['nullable', 'integer', 'min:0'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $query = $conversation->messages()->with([
            'sender' => fn ($sender) => $sender->withTrashed()->select('id', 'name'),
            'attachments',
        ])->when(trim($validated['search'] ?? '') !== '', function ($query) use ($validated) {
            $search = trim($validated['search']);
            $query->where(function ($query) use ($search) {
                $query->where('body', 'like', "%{$search}%")
                    ->orWhereHas('attachments', fn ($attachments) => $attachments
                        ->where('original_name', 'like', "%{$search}%"));
            });
        });
        if ($request->filled('after_id')) {
            $messages = $query->where('id', '>', $validated['after_id'])->orderBy('id')->limit(100)->get();

            return response()->json([
                'data' => $messages->map(fn ($message) => $this->messageData($message)),
            ]);
        }

        $messages = $query->orderByDesc('id')->paginate($validated['per_page'] ?? 50);
        $data = $messages->getCollection()
            ->sortBy('id')
            ->values()
            ->map(fn ($message) => $this->messageData($message));

        return response()->json([
            'data' => $data,
            'pagination' => [
                'current_page' => $messages->currentPage(),
                'last_page' => $messages->lastPage(),
                'per_page' => $messages->perPage(),
                'total' => $messages->total(),
                'from' => $messages->firstItem(),
                'to' => $messages->lastItem(),
                'has_more_pages' => $messages->hasMorePages(),
            ],
        ]);
    }

    public function markRead(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);
        $validated = $request->validate([
            'message_id' => ['required', 'integer', 'min:1'],
        ]);
        $message = $conversation->messages()->whereKey($validated['message_id'])->firstOrFail();
        $userId = (int) $request->user()->id;
        $readAt = now();

        $updated = DB::table('chat_conversation_user')
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $userId)
            ->where(fn ($query) => $query
                ->whereNull('last_read_message_id')
                ->orWhere('last_read_message_id', '<', $message->id))
            ->update([
                'last_read_message_id' => $message->id,
                'last_read_at' => $readAt,
                'updated_at' => $readAt,
            ]);
        $lastReadMessageId = (int) DB::table('chat_conversation_user')
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $userId)
            ->value('last_read_message_id');

        if ($updated > 0) {
            event(new MessageRead(
                conversationId: (int) $conversation->id,
                recipientIds: $this->participantIds($conversation),
                userId: $userId,
                lastReadMessageId: $lastReadMessageId,
                readAt: $readAt->toISOString(),
            ));
        }

        $unreadCount = $conversation->messages()
            ->where('user_id', '!=', $userId)
            ->whereNull('deleted_at')
            ->where('id', '>', $lastReadMessageId)
            ->count();

        return response()->json([
            'data' => [
                'conversation_id' => (int) $conversation->id,
                'user_id' => $userId,
                'last_read_message_id' => $lastReadMessageId,
                'read_at' => $updated > 0 ? $readAt->toISOString() : null,
                'unread_count' => $unreadCount,
            ],
        ]);
    }

    public function showAttachment(Request $request, ChatConversation $conversation, ChatAttachment $attachment)
    {
        $this->authorizeParticipant($request, $conversation);
        $attachment->load('message');
        abort_unless(
            $attachment->message
                && $attachment->message->conversation_id === $conversation->id
                && !$attachment->message->deleted_at,
            404
        );

        $disk = Storage::disk('local');
        abort_unless($disk->exists($attachment->path), 404);
        $headers = [
            'Content-Type' => $attachment->mime_type ?: 'application/octet-stream',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ];
        if ($request->boolean('download') || !$this->isPreviewableImage($attachment->mime_type)) {
            return $disk->download($attachment->path, $attachment->original_name, $headers);
        }

        return $disk->response($attachment->path, null, $headers, 'inline');
    }

    public function deleteConversation(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);
        $deletedAt = now();
        DB::table('chat_conversation_user')
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $request->user()->id)
            ->update([
                'hidden_at' => $deletedAt,
                'updated_at' => $deletedAt,
            ]);
        event(new ConversationDeleted(
            conversationId: $conversation->id,
            recipientIds: [(int) $request->user()->id],
            deletedBy: (int) $request->user()->id,
            deletedAt: $deletedAt->toISOString(),
        ));

        return response()->json(['message' => 'Conversation hidden for you.']);
    }

    public function sendMessage(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);
        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:4000'],
            'attachments' => ['sometimes', 'array', 'max:10'],
            'attachments.*' => ['required', 'file', 'max:10240'],
        ]);
        $body = trim((string) ($validated['body'] ?? ''));
        $uploadedFiles = $request->file('attachments', []);
        if ($body === '' && $uploadedFiles === []) {
            throw ValidationException::withMessages([
                'body' => ['Write a message or attach at least one file.'],
            ]);
        }

        $storedPaths = [];
        try {
            $message = DB::transaction(function () use ($request, $conversation, $body, $uploadedFiles, &$storedPaths) {
                $message = $conversation->messages()->create([
                    'user_id' => $request->user()->id,
                    'body' => $body,
                ]);
                foreach ($uploadedFiles as $uploadedFile) {
                    $path = $uploadedFile->store("chat/{$conversation->id}", 'local');
                    if (!is_string($path)) {
                        throw new RuntimeException('Unable to store a chat attachment.');
                    }
                    $storedPaths[] = $path;
                    $message->attachments()->create([
                        'original_name' => mb_substr($uploadedFile->getClientOriginalName(), 0, 255),
                        'path' => $path,
                        'mime_type' => $uploadedFile->getMimeType() ?: 'application/octet-stream',
                        'size' => $uploadedFile->getSize(),
                    ]);
                }
                $conversation->update(['last_message_at' => $message->created_at]);
                DB::table('chat_conversation_user')
                    ->where('conversation_id', $conversation->id)
                    ->update([
                        'hidden_at' => null,
                        'updated_at' => now(),
                    ]);
                DB::table('chat_conversation_user')
                    ->where('conversation_id', $conversation->id)
                    ->where('user_id', $request->user()->id)
                    ->update([
                        'last_read_message_id' => $message->id,
                        'last_read_at' => $message->created_at,
                    ]);

                return $message;
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== [] && !Storage::disk('local')->delete($storedPaths)) {
                Log::error('Failed to clean up chat attachments after message creation failed.', [
                    'conversation_id' => $conversation->id,
                ]);
            }
            throw $exception;
        }

        $message->load(['sender:id,name', 'attachments']);
        event(new MessageSent(
            conversationId: $conversation->id,
            recipientIds: $this->participantIds($conversation),
            message: $this->messageData($message),
        ));

        return response()->json([
            'data' => $this->messageData($message),
        ], 201);
    }

    public function updateMessage(Request $request, ChatConversation $conversation, ChatMessage $message): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);
        $this->authorizeMessageOwner($request, $conversation, $message);
        abort_if($message->deleted_at, 409, 'Deleted messages cannot be edited.');

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:4000'],
        ]);
        $body = trim($validated['body']);
        if ($body === '') {
            throw ValidationException::withMessages([
                'body' => ['A message cannot be empty.'],
            ]);
        }

        $message->update([
            'body' => $body,
            'edited_at' => now(),
        ]);
        $message->load([
            'sender' => fn ($sender) => $sender->withTrashed()->select('id', 'name'),
            'attachments',
        ]);
        event(new MessageUpdated(
            conversationId: $conversation->id,
            recipientIds: $this->participantIds($conversation),
            message: $this->messageData($message),
        ));

        return response()->json([
            'data' => $this->messageData($message),
        ]);
    }

    public function deleteMessage(Request $request, ChatConversation $conversation, ChatMessage $message): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);
        $this->authorizeMessageOwner($request, $conversation, $message);
        abort_if($message->deleted_at, 409, 'This message has already been deleted.');

        $attachments = $message->attachments()->get();
        $paths = $attachments->pluck('path')->all();
        if ($paths !== [] && !Storage::disk('local')->delete($paths)) {
            Log::warning('Failed to remove one or more deleted chat message attachments.', [
                'message_id' => $message->id,
            ]);
        }
        $message->attachments()->delete();
        $message->update([
            'body' => '',
            'deleted_at' => now(),
        ]);
        $message->load([
            'sender' => fn ($sender) => $sender->withTrashed()->select('id', 'name'),
            'attachments',
        ]);
        event(new MessageDeleted(
            conversationId: $conversation->id,
            recipientIds: $this->participantIds($conversation),
            message: $this->messageData($message),
        ));

        return response()->json([
            'data' => $this->messageData($message),
        ]);
    }

    private function authorizeParticipant(Request $request, ChatConversation $conversation): void
    {
        abort_unless(
            $conversation->participants()->whereKey($request->user()->id)->exists(),
            404
        );
    }

    private function ensureGroupConversation(ChatConversation $conversation): void
    {
        abort_unless($conversation->type === 'group', 404);
    }

    private function authorizeGroupManager(Request $request, ChatConversation $conversation): void
    {
        $this->ensureGroupConversation($conversation);
        $isSystemAdmin = strtolower((string) $request->user()->role) === 'admin';
        abort_unless(
            $isSystemAdmin || (int) $conversation->created_by === (int) $request->user()->id,
            403
        );
    }

    private function loadConversationDetails(ChatConversation $conversation): void
    {
        $conversation->load('participants:id,name,email,role,profile_photo_path');
        $latestMessage = $conversation->messages()
            ->with([
                'sender' => fn ($sender) => $sender->withTrashed()->select('id', 'name'),
                'attachments',
            ])
            ->latest('id')
            ->limit(1)
            ->get();
        $conversation->setRelation('messages', $latestMessage);
    }

    private function participantIds(ChatConversation $conversation): array
    {
        return $conversation->participants()
            ->pluck('users.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function authorizeMessageOwner(Request $request, ChatConversation $conversation, ChatMessage $message): void
    {
        abort_unless($message->conversation_id === $conversation->id, 404);
        abort_unless($message->user_id === $request->user()->id, 403);
    }

    private function conversationData(ChatConversation $conversation, int $currentUserId): array
    {
        $participants = $conversation->participants;
        $lastMessage = $conversation->messages->first();

        return [
            'id' => $conversation->id,
            'type' => $conversation->type,
            'title' => $conversation->title,
            'created_by' => (int) $conversation->created_by,
            'name' => $conversation->type === 'direct'
                ? ($participants->firstWhere('id', '!=', $currentUserId)?->name ?? 'Direct chat')
                : $conversation->title,
            'participants' => $participants->map(fn (User $user) => array_merge(
                $this->userData($user),
                [
                    'last_read_message_id' => (int) ($user->pivot->last_read_message_id ?? 0),
                    'last_read_at' => $user->pivot->last_read_at ?? null,
                ]
            )),
            'last_message' => $lastMessage ? $this->messageData($lastMessage) : null,
            'last_message_at' => $conversation->last_message_at,
            'last_read_message_id' => (int) ($participants->firstWhere('id', $currentUserId)?->pivot?->last_read_message_id ?? 0),
            'unread_count' => (int) ($conversation->unread_count ?? 0),
        ];
    }

    private function messageData($message): array
    {
        return [
            'id' => $message->id,
            'body' => $message->deleted_at ? 'This message was deleted' : $message->body,
            'attachments' => $message->deleted_at
                ? []
                : $message->attachments->map(fn (ChatAttachment $attachment) => $this->attachmentData($attachment, $message->conversation_id))->values(),
            'created_at' => $message->created_at,
            'updated_at' => $message->updated_at,
            'edited_at' => $message->edited_at,
            'deleted_at' => $message->deleted_at,
            'sender' => [
                'id' => $message->sender->id,
                'name' => $message->sender->name,
            ],
        ];
    }

    private function attachmentData(ChatAttachment $attachment, int $conversationId): array
    {
        $url = route('api.v1.chat.attachments.show', [
            'conversation' => $conversationId,
            'attachment' => $attachment->id,
        ]);

        return [
            'id' => $attachment->id,
            'name' => $attachment->original_name,
            'mime_type' => $attachment->mime_type,
            'size' => $attachment->size,
            'is_image' => $this->isPreviewableImage($attachment->mime_type),
            'url' => $url,
            'download_url' => $url.'?download=1',
        ];
    }

    private function isPreviewableImage(?string $mimeType): bool
    {
        return is_string($mimeType)
            && str_starts_with($mimeType, 'image/')
            && !in_array($mimeType, ['image/svg+xml', 'image/svg'], true);
    }

    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'profile_photo_url' => $user->profile_photo_url,
        ];
    }
}
