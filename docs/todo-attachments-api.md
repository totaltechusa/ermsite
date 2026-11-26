# Todo file attachments

Todo attachments are private and require the normal authenticated API request. They are visible to system administrators and users assigned to the task.

## Create a todo with files

Send `POST /api/v1/todos` as `multipart/form-data`. Use repeated `attachments[]` parts for files and include the normal todo fields, such as `title`, `due_date`, `status`, and `user_ids[]`.

## Add files

Send `POST /api/v1/todos/{todoId}` as `multipart/form-data` with `_method=PUT`. Add files using `attachments[]`. The response contains the updated `data.attachments` list.

Each task can have up to 10 files, each up to 10 MB. Existing attachments count toward the limit. Files are stored privately; use the authenticated `url` returned for each attachment to download it:

```http
GET /api/v1/todos/{todoId}/attachments/{attachmentId}
Authorization: Bearer <Sanctum token>
Accept: application/json
```

## Delete one file

Delete a single attachment without updating the rest of the task:

```http
DELETE /api/v1/todos/{todoId}/attachments/{attachmentId}
Authorization: Bearer <Sanctum token>
Accept: application/json
```

The response contains the todo ID and its remaining `data.attachments` list. A file ID must belong to the specified todo.

Non-admin users can manage files only on tasks assigned to them. On shared tasks, assigned users may add or remove files, but task fields and assignees remain restricted by the existing update permissions.
