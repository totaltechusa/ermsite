# Chat broadcast integration

Chat updates are pushed through Laravel Reverb. Clients should not poll chat APIs.

## Private channel and authentication

Subscribe to the authenticated user's private inbox channel:

```text
private-chat.user.{userId}
```

Authorize subscriptions with `POST /broadcasting/auth`. Send the Reverb/Pusher `socket_id` and `channel_name` values. Mobile clients must include:

```http
Authorization: Bearer <Sanctum token>
Accept: application/json
```

The server authorizes a user only for their own inbox channel. A successful conversation API response is not a substitute for channel authorization.

For mobile clients, configure the Reverb websocket host and port to an address reachable from the device. Do not use `127.0.0.1` or `localhost` on a phone; those addresses point to the phone itself. Laravel's `REVERB_HOST` must reach the Reverb server, and the mobile client's host must reach that server as well. Share the Reverb app key with the client as required by the Pusher-compatible protocol; never put `REVERB_APP_SECRET` in a mobile app.

## Event contract

All event names below are sent on the user's private inbox channel. The literal event names are sent by the server without a leading dot. Laravel Echo clients use a leading dot when listening to these custom broadcast names; native Pusher/Reverb clients bind to the literal names.

| Event | Payload | Client action |
| --- | --- | --- |
| `chat.conversation.created` | `conversation_id`, `type`, `title`, `created_by`, `created_at` | Refresh `GET /api/v1/chat/conversations`. Fetch messages when the user opens the conversation. |
| `chat.conversation.deleted` | `conversation_id`, `deleted_by`, `deleted_at` | Remove the conversation from the deleting user's inbox only. Other participants keep their conversation and messages. |
| `chat.group.member.added` | `conversation_id`, `member`, `added_by`, `added_at` | Refresh the conversation and participant list. |
| `chat.group.member.removed` | `conversation_id`, `user_id`, `removed_by`, `removed_at` | Refresh the conversation; if `user_id` is the current user, remove it from their inbox. |
| `chat.group.renamed` | `conversation_id`, `title`, `renamed_by`, `renamed_at` | Update the conversation title. |
| `chat.message.sent` | `conversation_id`, `message` | Insert/upsert the message and update the conversation preview. |
| `chat.message.read` | `conversation_id`, `user_id`, `last_read_message_id`, `read_at` | Update the reader's read position and clear their unread badge. |
| `chat.message.updated` | `conversation_id`, `message` | Replace the message with the same `message.id`. |
| `chat.message.deleted` | `conversation_id`, `message` | Replace the message with the deletion placeholder using the same `message.id`. |

For group membership changes, `chat.group.member.added` is delivered to every current participant, including the newly added user. `chat.group.member.removed` is delivered to the removed user and every remaining participant. In both cases, the receiver should update or remove the conversation from its local list; fetch the message history only when opening the conversation.

Example Laravel Echo listeners:

```js
Echo.private(`chat.user.${userId}`)
    .listen('.chat.group.member.added', (event) => {
        // event.member.id is the new participant
        refreshConversationList(event.conversation_id);
    })
    .listen('.chat.group.member.removed', (event) => {
        if (Number(event.user_id) === Number(userId)) {
            removeConversation(event.conversation_id);
        } else {
            refreshConversationList(event.conversation_id);
        }
    })
    .listen('.chat.message.read', (event) => {
        updateReadPosition(event.conversation_id, event.user_id, event.last_read_message_id);
    });
```

`chat.group.member.added` payload:

```json
{
  "conversation_id": 21,
  "member": {
    "id": 45,
    "name": "Alex",
    "email": "alex@example.test",
    "role": "user",
    "profile_photo_url": null
  },
  "added_by": 3,
  "added_at": "2026-11-20T12:00:00.000000Z"
}
```

`chat.group.member.removed` payload:

```json
{
  "conversation_id": 21,
  "user_id": 45,
  "removed_by": 3,
  "removed_at": "2026-11-20T12:00:00.000000Z"
}
```

`chat.message.read` payload:

```json
{
  "conversation_id": 21,
  "user_id": 45,
  "last_read_message_id": 123,
  "read_at": "2026-11-21T12:00:00.000000Z"
}
```

`message` has the same shape as the chat messages API. Its `attachments` array contains file metadata and authenticated URLs:

```json
{
  "id": 123,
  "body": "Hello",
  "created_at": "2026-11-18T12:00:00.000000Z",
  "updated_at": "2026-11-18T12:00:00.000000Z",
  "edited_at": null,
  "deleted_at": null,
  "attachments": [
    {
      "id": 456,
      "name": "photo.png",
      "mime_type": "image/png",
      "size": 2048,
      "is_image": true,
      "url": "https://example.test/api/v1/chat/conversations/123/attachments/456",
      "download_url": "https://example.test/api/v1/chat/conversations/123/attachments/456?download=1"
    }
  ],
  "sender": {
    "id": 45,
    "name": "Alex"
  }
}
```

Deleted messages have `body: "This message was deleted"` and a non-null `deleted_at`. Events are delivered to all participants, including the sender's other signed-in devices; apply message events idempotently by `message.id` because an API response and its broadcast can arrive in either order.

## API bootstrap and recovery

Load `GET /api/v1/chat/conversations` when opening chat. The conversation list accepts `page` (default `1`), `per_page` (default `20`, maximum `100`), and `search` query parameters. Search matches conversation titles, other participant names, and message bodies. The response includes a `pagination` object with `current_page`, `last_page`, `per_page`, `total`, `from`, `to`, and `has_more_pages`.

Each conversation also includes `unread_count` for the authenticated user and their `last_read_message_id`. Each participant entry includes their `last_read_message_id` and `last_read_at`. A message is seen by a participant when their read marker is greater than or equal to that message's ID; exclude the current user when showing recipients. Unread counts exclude the current user's messages and deleted messages. Display a badge when `unread_count` is greater than zero.

Load `GET /api/v1/chat/conversations/{conversationId}/messages` when a conversation is selected. This endpoint accepts `page` (default `1`), `per_page` (default `50`, maximum `100`), and `search`. Page 1 contains the newest messages; each page is returned in chronological order, so request the next page to load older messages. Search matches message text and attachment file names. The response includes the same `pagination` fields as the conversation list. The existing `after_id` parameter remains available for incremental recovery and returns matching new messages without pagination metadata.

When a participant views messages, mark the newest message they have actually read:

```http
PATCH /api/v1/chat/conversations/{conversationId}/read
Content-Type: application/json

{"message_id": 123}
```

The endpoint advances that participant's read position monotonically and returns `last_read_message_id` and the remaining `unread_count`. It broadcasts `chat.message.read` to every participant's private inbox. Send this request when a conversation is opened or when new messages are viewed; do not poll it.

After a private-channel reconnect, refresh the conversation list and reload the currently open conversation to recover events missed while offline. Do not poll these endpoints on a timer.

Deleting a conversation hides it only for the authenticated user; it does not delete the shared conversation or its messages. A later message makes it visible again for participants who had hidden it.

The group member picker uses `GET /api/v1/chat/users`, which accepts `search`, `page`, and `per_page` (maximum `100`) and returns pagination metadata. Create a group with `POST /api/v1/chat/conversations`, passing `type: "group"`, a `title`, and `participant_ids` containing at least two active users other than the authenticated user (maximum `50`). The creator is added automatically.

## Group management API

Only the group creator or a system administrator (`role: admin`) can add members, remove other members, or rename a group. Any group participant may remove themselves to leave. These endpoints return `404` for direct conversations. Membership changes are delivered to each affected user's private inbox channel using the events above.

Add one active member:

```http
POST /api/v1/chat/conversations/{conversationId}/participants
Content-Type: application/json

{"user_id": 45}
```

Returns `201` with `data` containing the updated conversation, including its participants. A group can contain up to 50 invited members plus its creator.

Remove a member or leave a group:

```http
DELETE /api/v1/chat/conversations/{conversationId}/participants/{userId}
```

Returns `200` with a message and the updated conversation. A non-manager may only remove themselves.

Rename a group:

```http
PATCH /api/v1/chat/conversations/{conversationId}
Content-Type: application/json

{"title": "Project team"}
```

Returns `200` with `data` containing the updated conversation.

## File and image attachments

Send a message with `POST /api/v1/chat/conversations/{conversationId}/messages` as `multipart/form-data`. The optional text field is `body`; attach files using the repeated multipart key `attachments[]`. A message may contain up to 10 files, each up to 10 MB. The `body` may be omitted when at least one attachment is present.

Message responses and chat message events include an `attachments` array. Use each attachment's `url` for inline image display and `download_url` to force a file download. These URLs require the normal authenticated API request and are authorized against the conversation; clients must send their Sanctum bearer token. Deleted messages no longer expose or serve their attachments.

To allow all 10 maximum-size files in one request, configure PHP `upload_max_filesize` to at least `10M`, `post_max_size` to at least `110M`, and `max_file_uploads` to at least `10`. Any web server or proxy request-body limit must also be at least `110M`.

## Reverb configuration

Set `BROADCAST_CONNECTION=reverb` and configure `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST`, `REVERB_PORT`, and `REVERB_SCHEME`. The Vite client variables mirror the host, port, scheme, and app key. For device testing, set the host to a LAN-reachable server address; `127.0.0.1` refers to the device itself. The local development command starts Reverb on port `8081`.
