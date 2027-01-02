# Campaign Invites

---

> {warning} Remember that all endpoints documented here need to be prefixed with `{{version}}/campaigns/{campaign.id}/`.

| Method | URI | Description |
| :- | :- | :- |
| GET | `invites` | List all invite links for the campaign |
| GET | `invites/{invite.id}` | Get details of a single invite link |
| POST | `invites` | Create an invite link (`role_id` required, `validity` optional integer) |
| DELETE | `invites/{invite.id}` | Revoke/delete an invite link |

### Results
```json
{
    "data": {
        "id": 12,
        "campaign_id": 1,
        "role_id": 3,
        "token": "abc123...",
        "join_url": "https://app.kanka.io/invitation/join/abc123...",
        "is_active": true,
        "validity": 1,
        "created_by": 1,
        "created_at": "2027-01-02T12:00:00.000000Z",
        "updated_at": "2027-01-02T12:00:00.000000Z"
    }
}
```
