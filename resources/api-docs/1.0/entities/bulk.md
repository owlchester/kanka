# Bulk Operations

---

> {warning} Remember that all endpoints documented here need to be prefixed with `{{version}}/campaigns/{campaign.id}/`.

| Method | URI | Description |
| :- | :- | :- |
| POST | `bulk/delete` | Bulk delete entities (`entities`: array of entity IDs, optional `entity_type_id`) |
| POST | `bulk/permissions` | Bulk set/override permissions (`entities`, `user`, `role`, optional `override` boolean) |
| POST | `bulk/transform` | Bulk transform entities to another category (`entities`, `target` entity type ID) |
| POST | `bulk/templates` | Bulk apply an attribute template (`entities`, `template_id`) |

### Results
```json
{
    "success": true,
    "count": 3
}
```
