# Campaign Defaults

---

> {warning} Remember that all endpoints documented here need to be prefixed with `{{version}}/campaigns/{campaign.id}/`.

| Method | URI | Description |
| :- | :- | :- |
| GET | `defaults` | Get campaign default visibility, settings, and UI settings |
| PUT/PATCH | `defaults` | Update campaign defaults |

### Body

| Parameter | Type | Detail |
| :- | :- | :- |
| `entity_visibility` | `boolean` | Default entity privacy |
| `entity_personality_visibility` | `boolean` | Default character personality visibility |
| `settings` | `object` | `default_visibility`, `gallery_visibility` (`admin`, `members`, `self`, `admin-self`), `private_mention_visibility` (`boolean`) |
| `ui_settings` | `object` | `connections` (`0`, `1`, `2`), `connections_mode` (`0`, `1`, `2`, `3`), `post_collapsed` (`boolean`), `descendants` (`boolean`) |
