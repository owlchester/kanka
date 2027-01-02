# Campaign Roles

---

- [Campaign Roles](#campaign-roles)

<a name="campaign-roles"></a>
## Campaign roles

To get a list of all the roles of a campaign, use the following endpoint.

| Method | URI | Headers |
| :- |   :-   |  :-  |
| GET | `{{version}}/campaigns/{id}/roles` | Default |

### Results
```json
{
    "data": [
        {
            "id": 114,
            "name": "Admin",
            "is_admin": true
        },
        {
            "id": 115,
            "name": "Public",
            "is_admin": false
        },
        {
            "id": 116,
            "name": "Player",
            "is_admin": false
        }
    ]
}
```

## Manage Roles

> {info} Free campaigns are subject to the campaign role limit; exceeding it returns `403`.

| Method | URI | Description |
| :- | :- | :- |
| GET | `{{version}}/campaigns/{id}/roles/{role.id}` | Get a single role with its role-level permissions |
| POST | `{{version}}/campaigns/{id}/roles` | Create a role (`name` required, optional `duplicate_role_id`) |
| PUT/PATCH | `{{version}}/campaigns/{id}/roles/{role.id}` | Rename a role (`name` required) |
| DELETE | `{{version}}/campaigns/{id}/roles/{role.id}` | Delete a non-admin, non-public role |
| POST | `{{version}}/campaigns/{id}/roles/{role.id}/duplicate` | Duplicate a role and its permissions (`name` required) |

## Role-Level Permissions

| Method | URI | Description |
| :- | :- | :- |
| GET | `{{version}}/campaigns/{id}/roles/{role.id}/permissions` | List all role-level permissions |
| PUT | `{{version}}/campaigns/{id}/roles/{role.id}/permissions` | Replace role-level permissions (`permissions`: array of `{entity_type_id, action}` or key map) |
| POST | `{{version}}/campaigns/{id}/roles/{role.id}/permissions/toggle` | Toggle a single permission (`entity_type_id`, `action`) |

## Role Members

| Method | URI | Description |
| :- | :- | :- |
| GET | `{{version}}/campaigns/{id}/roles/{role.id}/users` | List members assigned to a role |
| POST | `{{version}}/campaigns/{id}/roles/{role.id}/users` | Add a campaign member to a role (`user_id` required) |
| DELETE | `{{version}}/campaigns/{id}/roles/{role.id}/users/{user.id}` | Remove a campaign member from a role |
