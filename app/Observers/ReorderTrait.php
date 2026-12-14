<?php

namespace App\Observers;

use App\Models\MapGroup;
use App\Models\MapLayer;
use App\Models\Post;
use App\Models\TimelineElement;
use Illuminate\Support\Facades\DB;

/**
 * Trait ReorderTrait
 */
trait ReorderTrait
{
    public function reorder(mixed $model)
    {
        $position = 1;
        $updates = [];

        if ($model instanceof MapGroup) {
            foreach ($model->map->groups()->orderBy('position')->get(['id', 'position']) as $group) {
                if ((int) $group->position !== $position) {
                    $updates[(int) $group->id] = $position;
                }
                $position++;
            }
            $this->batchUpdatePositions($model->getTable(), $updates);
        } elseif ($model instanceof MapLayer) {
            foreach ($model->map->layers()->orderBy('position')->get(['id', 'position']) as $layer) {
                if ((int) $layer->position !== $position) {
                    $updates[(int) $layer->id] = $position;
                }
                $position++;
            }
            $this->batchUpdatePositions($model->getTable(), $updates);
        } elseif ($model instanceof TimelineElement) {
            foreach ($model->era->elements()->orderBy('position')->orderBy('updated_at', 'desc')->get(['id', 'position']) as $element) {
                if ((int) $element->position !== $position) {
                    $updates[(int) $element->id] = $position;
                }
                $position++;
            }
            $this->batchUpdatePositions($model->getTable(), $updates);
        } elseif ($model instanceof Post) {
            $this->reorderPosts($model);
        }
    }

    protected function reorderPosts(Post $model)
    {
        if (! $model->entity) {
            return;
        }

        // Placing it first, this makes it a bit complicated
        $position = $model->position;
        $updates = [];

        // If it's placed after the entry (positive position)
        if ($model->position > 0) {
            /** @var Post[] $posts */
            $posts = $model->entity->posts()
                ->where('position', '>', 0)
                ->whereNot('id', $model->id)
                ->orderBy('position')
                ->get(['id', 'position']);
            foreach ($posts as $post) {
                // Ignore things that come "before". Could be moved into the query
                if ($post->position < $model->position) {
                    continue;
                }
                $position++;
                if ((int) $post->position !== $position) {
                    $updates[(int) $post->id] = $position;
                }
            }
        } else {
            /** @var Post[] $posts */
            $posts = $model->entity->posts()
                ->where('position', '<', 0)
                ->whereNot('id', $model->id)
                ->orderByDesc('position')
                ->get(['id', 'position']);
            foreach ($posts as $post) {
                // Ignore things that come "after". Could be moved into the query
                if ($post->position > $model->position) {
                    continue;
                }
                $position--;
                if ((int) $post->position !== $position) {
                    $updates[(int) $post->id] = $position;
                }
            }
        }

        $this->batchUpdatePositions($model->getTable(), $updates);
    }

    /**
     * @param  array<int, int>  $updates  Map of row ID => new position
     */
    protected function batchUpdatePositions(string $table, array $updates): void
    {
        if ($updates === []) {
            return;
        }

        $cases = [];
        $bindings = [];
        foreach ($updates as $id => $pos) {
            $cases[] = 'WHEN ? THEN ?';
            $bindings[] = $id;
            $bindings[] = $pos;
        }

        $ids = array_keys($updates);
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $bindings = array_merge($bindings, $ids);

        DB::update(
            "UPDATE {$table} SET position = CASE id " . implode(' ', $cases) . " END WHERE id IN ({$placeholders})",
            $bindings
        );
    }
}
