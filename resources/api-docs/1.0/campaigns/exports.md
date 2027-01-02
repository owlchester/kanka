# Exports & Imports

---

- [Campaign Exports](#campaign-exports)
- [Campaign Imports](#campaign-imports)
- [Single Entity Exports](#entity-exports)

> {warning} Remember that all endpoints documented here need to be prefixed with `{{version}}/campaigns/{campaign.id}/`.

<a name="campaign-exports"></a>
## Campaign Exports

| Method | URI | Description |
| :- | :- | :- |
| GET | `exports` | List campaign exports |
| GET | `exports/{export.id}` | Get status and download URL for an export |
| POST | `exports` | Queue a new export (`type`: `1` standard, `2` markdown/premium) |
| GET | `exports/{export.id}/download` | Get the download URL for a finished export |

<a name="campaign-imports"></a>
## Campaign Imports

| Method | URI | Description |
| :- | :- | :- |
| GET | `imports` | List campaign imports |
| GET | `imports/{import.id}` | Get a single import status, logs, and errors |
| POST | `imports/prepare` | Prepare a new import session and obtain its ID |
| POST | `imports/{import.id}/presign` | Obtain a presigned upload URL (`ext`: `zip` or `csv`; `type`: `backup`, `csv`, or `markdown`) |
| POST | `imports/{import.id}/confirm` | Confirm upload completion and queue processing |

<a name="entity-exports"></a>
## Single Entity Exports

| Method | URI | Description |
| :- | :- | :- |
| GET | `entities/{entity.id}/export/json` | Export an entity as JSON |
| GET | `entities/{entity.id}/export/markdown` | Export an entity as Markdown |
| GET | `entities/{entity.id}/export/html` | Export an entity as printable HTML (or transcript for conversations) |
