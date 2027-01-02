# Campaign Dashboards

---

> {warning} Remember that all endpoints documented here need to be prefixed with `{{version}}/campaigns/{campaign.id}/`.

> {info} Creating additional custom dashboards requires a boosted campaign.

| Method | URI | Description |
| :- | :- | :- |
| GET | `dashboards` | List all dashboards with their role assignments and widgets |
| GET | `dashboards/{dashboard.id}` | Get a single dashboard |
| POST | `dashboards` | Create a dashboard (`name`, `roles` map of `role_id => "visible"|"default"`, optional `source` and `copy_widgets`) |
| PUT/PATCH | `dashboards/{dashboard.id}` | Update a dashboard's name and role visibility/defaults |
| DELETE | `dashboards/{dashboard.id}` | Delete a dashboard |
| POST | `campaign_dashboard_widgets/reorder` | Reorder dashboard widgets (`widgets`: ordered array of widget IDs) |
