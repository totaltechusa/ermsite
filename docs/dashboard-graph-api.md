# Dashboard graph API

Both dashboard graph endpoints require authentication. Mobile clients should send the signed-in user's Sanctum token:

```http
Authorization: Bearer <Sanctum token>
Accept: application/json
```

## Personal dashboard

```http
GET /api/v1/dashboard?period=30days
```

This endpoint returns activity for the authenticated user only. `activity` contains `todos`, `folders`, and `files`; todos include tasks assigned to the user as well as tasks owned by them. Folder and file counts are scoped to that user. A `user_id` query parameter does not change the scope.

## Admin dashboard

```http
GET /api/v1/admin/dashboard?period=30days
```

This endpoint is restricted to system administrators. `activity` contains system-wide `users`, `todos`, `folders`, and `files`.

## Date filters

Both endpoints accept the following `period` values:

| `period` | Range |
| --- | --- |
| `7days` | Today and the previous 6 days |
| `30days` | Today and the previous 29 days |
| `90days` | Today and the previous 89 days |
| `alltime` | All available history |
| `custom` | Requires `from_date` and `to_date` in `YYYY-MM-DD` format |

Example custom range:

```http
GET /api/v1/admin/dashboard?period=custom&from_date=2026-11-01&to_date=2026-11-20
```

The `activity` response is an array of date buckets. Buckets are daily for ranges up to 90 days, monthly for longer ranges up to 10 years, and yearly for larger ranges. Missing metric values are returned as `0`.

```json
{
  "status": "success",
  "data": {
    "filters": {
      "period": "30days",
      "from_date": "2026-10-22",
      "to_date": "2026-11-20"
    },
    "activity": [
      {
        "date": "2026-11-19",
        "users": 2,
        "todos": 4,
        "folders": 1,
        "files": 5
      },
      {
        "date": "2026-11-20",
        "users": 0,
        "todos": 1,
        "folders": 0,
        "files": 2
      }
    ]
  }
}
```

The `users` property is present only on the admin endpoint. Personal dashboard points contain `date`, `todos`, `folders`, and `files`. Each endpoint also returns its existing dashboard `stats` and list data alongside `activity`.

For chart libraries, the same response also includes `data.graph` with labels and parallel dataset arrays. Each dataset's `data[index]` matches `labels[index]`. The response preserves `data.activity` for clients using row-based data.

```json
{
  "graph": {
    "labels": ["2026-11-19", "2026-11-20"],
    "datasets": [
      {
        "key": "users",
        "label": "Users",
        "data": [2, 0],
        "borderColor": "#0A3161",
        "backgroundColor": "#0A316122"
      },
      {
        "key": "todos",
        "label": "Todos",
        "data": [4, 1],
        "borderColor": "#B31942",
        "backgroundColor": "#B3194222"
      }
    ]
  }
}
```

The admin datasets are `users`, `todos`, `folders`, and `files`; personal datasets are `todos`, `folders`, and `files`. `key` and `label` identify the series, while colors are presentation hints that clients may override.
