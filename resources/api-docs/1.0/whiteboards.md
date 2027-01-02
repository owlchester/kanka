# Whiteboards

---

- [All Whiteboards](#all-whiteboards)
- [Single Whiteboard](#whiteboard)
- [Create a Whiteboard](#create-whiteboard)
- [Update a Whiteboard](#update-whiteboard)
- [Delete a Whiteboard](#delete-whiteboard)
- [Whiteboard Shapes & Strokes](#whiteboard-shapes)

<a name="all-whiteboards"></a>
## All Whiteboards

> {warning} Remember that all endpoints documented here need to be prefixed with `{{version}}/campaigns/{campaign.id}/`.

| Method | URI | Headers |
| :- | :- | :- |
| GET/HEAD | `whiteboards` | Default |

### Results
```json
{
    "data": [
        {
            "id": 1,
            "name": "Session 12 Battle Plan",
            "entry": "<p>Notes</p>",
            "is_private": false,
            "entity_id": 42,
            "tags": [],
            "board_data": null,
            "created_at": "2027-01-02T12:00:00.000000Z",
            "updated_at": "2027-01-02T12:00:00.000000Z"
        }
    ]
}
```

<a name="whiteboard"></a>
## Single Whiteboard

| Method | URI | Headers |
| :- | :- | :- |
| GET/HEAD | `whiteboards/{whiteboard.id}` | Default |

<a name="create-whiteboard"></a>
## Create a Whiteboard

| Method | URI | Headers |
| :- | :- | :- |
| POST | `whiteboards` | Default |

### Body

| Parameter | Type | Detail |
| :- | :- | :- |
| `name` | `string` (Required) | Name of the whiteboard |
| `type` | `string` | Optional type label |
| `entry` | `string` | Optional HTML description |
| `is_private` | `boolean` | Only visible to admins |
| `tags` | `array` | Array of tag IDs |

<a name="update-whiteboard"></a>
## Update a Whiteboard

| Method | URI | Headers |
| :- | :- | :- |
| PUT/PATCH | `whiteboards/{whiteboard.id}` | Default |

<a name="delete-whiteboard"></a>
## Delete a Whiteboard

| Method | URI | Headers |
| :- | :- | :- |
| DELETE | `whiteboards/{whiteboard.id}` | Default |

<a name="whiteboard-shapes"></a>
## Whiteboard Shapes & Strokes

| Method | URI | Description |
| :- | :- | :- |
| GET | `whiteboards/{whiteboard.id}/shapes` | List all shapes (with strokes) ordered by `z_index` |
| GET | `whiteboards/{whiteboard.id}/shapes/{shape.id}` | Get a single shape with its strokes |
| POST | `whiteboards/{whiteboard.id}/shapes` | Create a shape (`type`, `x`, `y`, `width`, `height`, optional `rotation`, `is_locked`, `z_index`) |
| PUT/PATCH | `whiteboards/{whiteboard.id}/shapes/{shape.id}` | Update a shape |
| DELETE | `whiteboards/{whiteboard.id}/shapes/{shape.id}` | Delete a shape |
| POST | `whiteboards/{whiteboard.id}/shapes/{shape.id}/strokes` | Add a drawing stroke (`points` array, optional `fill`, `width`) |
| DELETE | `whiteboards/{whiteboard.id}/shapes/{shape.id}/strokes/{stroke.id}` | Delete a stroke |
