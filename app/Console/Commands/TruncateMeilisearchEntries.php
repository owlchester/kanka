<?php

namespace App\Console\Commands;

use App\Models\Entity;
use App\Models\Post;
use App\Models\QuestElement;
use App\Models\TimelineElement;
use Illuminate\Console\Command;

class TruncateMeilisearchEntries extends Command
{
    protected $signature = 'meilisearch:truncate-entries';

    protected $description = 'Re-index records with oversized entries so Meilisearch stores the truncated version.';

    public function handle(): void
    {
        $models = [
            'entities' => [Entity::class, 'entry', 50000, 'campaign'],
            'posts' => [Post::class, 'entry', 50000, 'entity.campaign'],
            'quest elements' => [QuestElement::class, 'entry', 50000, 'quest.campaign'],
            'timeline elements' => [TimelineElement::class, 'entry', 50000, 'timeline.campaign'],
        ];

        foreach ($models as $label => [$model, $column, $limit, $campaignRelation]) {
            $query = $model::whereRaw("CHAR_LENGTH({$column}) > {$limit}");

            if (config('entities.fulltext_premium_only', false)) {
                $query->whereHas($campaignRelation, fn ($q) => $q->where('boost_count', '>=', 4));
            }

            $count = (clone $query)->count();

            if ($count === 0) {
                $this->line("No oversized {$label}.");

                continue;
            }

            $this->info("Re-indexing {$count} {$label}...");

            $query->chunkById(500, fn ($records) => $records->searchable());

            $this->info('Done.');
        }
    }
}
