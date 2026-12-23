<?php

namespace App\Jobs\Search;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Jobs\RemoveFromSearch as ScoutRemoveFromSearch;
use Meilisearch\Client;

class RemoveFromSearch extends ScoutRemoveFromSearch
{
    /**
     * @var array<string, array<int, mixed>>
     */
    public array $shardedKeys = [];

    /**
     * @param  Collection<int, Model>  $models
     */
    public function __construct($models)
    {
        foreach ($models as $model) {
            /** @phpstan-ignore method.notFound */
            $index = $model->indexableAs();
            /** @phpstan-ignore method.notFound */
            $this->shardedKeys[$index][] = $model->getScoutKey();
        }

        parent::__construct($models);
    }

    public function handle(): void
    {
        if (empty($this->shardedKeys)) {
            return;
        }

        if (config('scout.driver') !== 'meilisearch') {
            parent::handle();

            return;
        }

        $client = app(Client::class);
        foreach ($this->shardedKeys as $index => $keys) {
            $client->index($index)->deleteDocuments(array_values($keys));
        }
    }
}
