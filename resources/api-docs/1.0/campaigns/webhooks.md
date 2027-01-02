# Webhooks

---

- [All Webhooks](#all-webhooks)
- [Single Webhook](#single-webhook)
- [Create a Webhook](#create-webhook)
- [Update a Webhook](#update-webhook)
- [Delete a Webhook](#delete-webhook)
- [Toggle & Test](#toggle-test)

> {warning} Remember that all endpoints documented here need to be prefixed with `{{version}}/campaigns/{campaign.id}/`.

> {info} Creating and testing webhooks requires a premium campaign.

<a name="all-webhooks"></a>
## All Webhooks

| Method | URI | Headers |
| :- | :- | :- |
| GET | `webhooks` | Default |

<a name="single-webhook"></a>
## Single Webhook

| Method | URI | Headers |
| :- | :- | :- |
| GET | `webhooks/{webhook.id}` | Default |

<a name="create-webhook"></a>
## Create a Webhook

| Method | URI | Headers |
| :- | :- | :- |
| POST | `webhooks` | Default |

### Body

| Parameter | Type | Detail |
| :- | :- | :- |
| `action` | `integer` (Required) | Webhook action ID (created, edited, deleted) |
| `type` | `integer` (Required) | Webhook payload type (`1` custom, `2` payload) |
| `url` | `string` (Required) | Target URL |
| `message` | `string` | Custom message template |
| `status` | `boolean` | Enabled status |
| `tags` | `array` | Optional array of tag IDs |

<a name="update-webhook"></a>
## Update a Webhook

| Method | URI | Headers |
| :- | :- | :- |
| PUT/PATCH | `webhooks/{webhook.id}` | Default |

<a name="delete-webhook"></a>
## Delete a Webhook

| Method | URI | Headers |
| :- | :- | :- |
| DELETE | `webhooks/{webhook.id}` | Default |

<a name="toggle-test"></a>
## Toggle & Test

| Method | URI | Description |
| :- | :- | :- |
| POST | `webhooks/{webhook.id}/toggle` | Toggle a webhook's active status |
| POST | `webhooks/{webhook.id}/test` | Dispatch a test delivery for the webhook |
