# Search

---

A search API is available at the following endpoints.

> {warning} Remember that all endpoints documented here need to be prefixed with `{{version}}/campaigns/{campaign.id}/`.

## Entity Name Search

| Method | URI | Headers |
| :- |   :-   |  :-  |
| GET | `search/{search_term}` | Default |

### Results

```json
    {
        "data": [
            {
                "id": 5,
                "child_id": 1,
                "child_type": "App\Models\Character",
                "name": "Tyrion Lannister",
                "image": "{url}",
                "image_thumb": "{url}",
                "type": "NCP",
                "type_id": 1,
                "entity_type": "character",
                "tooltip": "Lorem Ipsum",
                "url": "{url}",
                "is_private": false,
                "created_at":  "2019-01-30T00:01:44.000000Z",
                "created_by": null,
                "updated_at":  "2019-08-29T13:48:54.000000Z",
                "updated_by": null
            }
        ]
    }
```

## Full-Text Search

Searches across entity names, entries, posts, quest elements, and timeline elements in boosted campaigns.

> {info} Full-text search requires a boosted campaign. A `403` error is returned for non-boosted campaigns, and `503` if full-text search is temporarily under maintenance.

| Method | URI | Headers |
| :- | :- | :- |
| GET | `fulltext-search?term={search_term}` | Default |

### Parameters

| Name | Type | Description |
| :- | :- | :- |
| `term` | `string` (Required) | The search query to match against entity content. |

### Results

Returns a JSON object keyed by entity ID:

```json
{
    "5": {
        "id": 5,
        "entity": "Tyrion Lannister",
        "url": "https://app.kanka.io/w/1/entities/5"
    }
}
```
