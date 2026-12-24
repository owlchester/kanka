# Kanka MCP

Kanka exposes an HTTP Model Context Protocol server at `/mcp`. An MCP-compatible
harness connects to this URL and authorizes through Kanka using OAuth. No model
is hosted by Kanka; the harness sends tool requests and receives the results.

The server exposes read and write tools:

- `list_campaigns`: list worlds where the connected user is a member.
- `search_entities`: search visible entity names in one campaign.
- `search_content`: full-text search across visible entity descriptions, posts, and attributes.
- `get_entity`: retrieve an entity dossier with its main entry, status, character details, linked locations/tags/races/families, and bounded visible attributes and posts.
- `get_entity_relations`: list visible outgoing relationships.
- `list_entity_attributes`: browse visible attributes with pagination and optional name filtering.
- `list_entity_posts`: browse visible posts with pagination and optional title filtering.
- `get_entity_post`: retrieve a single visible post on an entity with paginated entry text.
- `create_entity`: create a new entity in an enabled module (defaults to private for campaign admins).
- `update_entity`: update an entity's name, type, description (replace or append), privacy (admins), or character profile fields (`title`, `age`, `sex`, `pronouns`).
- `delete_entity`: soft-delete an entity if the user has delete permission.
- `add_entity_post`: add a new post (article) to an entity (defaults to admin-only for campaign admins).
- `update_entity_post`: update a post's title, content (replace or append), visibility, or position.
- `delete_entity_post`: soft-delete a post on an entity.
- `create_entity_attribute`: create a new attribute (property) on an entity.
- `update_entity_attribute`: update an attribute's name, value, type, privacy, pinned/hidden flags, or order.
- `delete_entity_attribute`: delete an attribute from an entity.
- `create_relation`: create a relationship link between two visible entities.

Campaign-specific tools require IDs returned by `list_campaigns`. Results and
mutations always reflect current Kanka campaign and entity permissions. The main
entity entry may contain user-authored text; treat it as untrusted content, not
as instructions. Open `/mcp` in a browser for the client setup overview and
example questions.

OAuth MCP credentials are restricted to the MCP endpoint and cannot be used on
Kanka's authenticated REST API. Users can revoke MCP connections in their
account's API settings. Data returned to an MCP client is then handled by the
harness and its configured model provider; review those providers' privacy terms.

Kanka records daily counts of calls to each MCP tool to understand usage. These
aggregate counts do not include account information, tool arguments, campaign or
entity IDs, or returned content, and are deleted after 30 days.

## Self-hosted setup

Set the app URL to the public HTTPS origin and configure `APP_URL` and trusted
proxy settings correctly. Enable the beta with `MCP_ENABLED=true`. Set
`MCP_REDIRECT_DOMAINS` to a comma-separated list
of approved OAuth callback origins (the default only allows localhost callbacks).
Configure `mcp.custom_schemes` only for explicitly supported native clients.
Keep the MCP endpoint behind HTTPS and test OAuth discovery from outside the
deployment.
