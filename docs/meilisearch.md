# ✨ Meilisearch setup

Before importing entities to meilisearch is important to do some setup, first of all there are some .ENV
parameters to be set.

`SCOUT_DRIVER` tells scout which search engine to use, it should be set to `meilisearch`.

`SCOUT_QUEUE` tells scout if it should use the jobs queue if set to true or not if set to false/not set.

`SCOUT_SEARCH_MAINTENANCE` temporarily disables full-text search reads when set to `true` (defaults to `false`). SQL/name searches and indexing continue to work. Enable it before maintenance and set it back to `false` when ready. If configuration is cached, refresh it with `sail artisan config:cache` (or clear it with `sail artisan config:clear`) and reload long-running web/queue workers so they load the new configuration. Index updates are queued/asynchronous when `SCOUT_QUEUE=true`; wait for queued indexing to finish before re-enabling full-text reads.

While enabled, the full-text API endpoint (`/1.0/campaigns/{campaign}/fulltext-search`) returns HTTP `503` with a JSON `message` containing the localized maintenance notice. Before disabling the flag, confirm both queued jobs have drained and Meilisearch reports its index update tasks as successful.

### Server Reinstall & Re-index Procedure

1. **Reinstalling Meilisearch**: Set `SCOUT_DRIVER=null` and `SCOUT_SEARCH_MAINTENANCE=true` (refresh config cache with `sail artisan config:cache` or `sail artisan config:clear`, and restart queue workers) so neither search reads nor index writes/cleanups contact Meilisearch.
2. **Re-indexing**: Set `SCOUT_DRIVER=meilisearch`, keep `SCOUT_SEARCH_MAINTENANCE=true` (and set `FULLTEXT_PREMIUM_ONLY=true` if only indexing premium campaigns), refresh config cache & restart workers, then run `sail artisan setup:meilisearch` and wait for queued jobs and Meilisearch tasks to finish.
3. **Re-enabling search**: Set `SCOUT_SEARCH_MAINTENANCE=false` (refresh config cache & restart workers).

`MEILISEARCH_HOST` is the url of the meilisearch server, where the requests will be sent to, by default its set to: `http://localhost:7700` which is usually the route for a local test setup.

`MEILISEARCH_KEY` is the key/password which authorizes read/write to the meilisearch database, information on how to set it up can be found on Meilisearch's docs: `https://www.meilisearch.com/docs/learn/security/master_api_keys`.

Now we can start importing the entities.  

## Importing entities

To import all entities that are setup to work with meilisearch, run:

> sail artisan setup:meilisearch

### Individual models

To import entities from an individual model, run:

> sail artisan scout:import "App\Models\ModelName"

This has to be run for each model type we wish to import to the Meilisearch database, for example if we wish to import TimelineElements and Characters we would do:

> sail artisan scout:import "App\Models\TimelineElements"

> sail artisan scout:import "App\Models\Characters"

## Config change

It's also important to run this following command the first time meilisearch is set up and whenever any of the index settings on `config/scout.php` are modified:

> sail artisan scout:sync-index-settings

## Testing

Call the following api endpoint with a valid token

> http://api.kanka.test:8081/1.0/campaigns/xxx/fulltext-search?term=adam
