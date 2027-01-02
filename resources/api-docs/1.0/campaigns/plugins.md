# Marketplace Plugins

---

> {warning} Remember that all endpoints documented here need to be prefixed with `{{version}}/campaigns/{campaign.id}/`.

| Method | URI | Description |
| :- | :- | :- |
| GET | `plugins` | List plugins installed in the campaign |
| GET | `plugins/{plugin.id}` | Get details of a specific installed plugin |
| POST | `plugins/{plugin.id}/enable` | Enable an installed plugin |
| POST | `plugins/{plugin.id}/disable` | Disable an installed plugin |
| POST | `plugins/{plugin.id}/import` | Import entities from a plugin (boosted campaigns; optional `force_private`, `only_new`) |
| POST | `plugins/{plugin.id}/update` | Update an installed plugin to its latest published version |
| DELETE | `plugins/{plugin.id}` | Remove a plugin from the campaign |
