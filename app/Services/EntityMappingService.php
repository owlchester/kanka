<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Entity;
use App\Models\EntityMention;
use App\Models\Image;
use App\Models\ImageMention;
use App\Models\MapMarker;
use App\Models\Post;
use App\Models\QuestElement;
use App\Models\TimelineElement;
use App\Traits\MentionTrait;
use Exception;
use Illuminate\Database\Eloquent\Model;

class EntityMappingService
{
    use MentionTrait;

    protected Model|Post|Entity|QuestElement|TimelineElement|Campaign|MapMarker $model;

    protected int $entities;

    protected int $createdImages = 0;

    protected int $updatedImages = 0;

    protected int $deletedImages = 0;

    /**
     * If exceptions should be thrown. Probably not.
     */
    protected bool $throwExceptions = true;

    /**
     * If the app is verbose
     */
    public bool $verbose = false;

    protected array $existingTargets = [];

    /**
     * Set errors and verbose to silent
     */
    public function silent(): self
    {
        $this->throwExceptions = false;
        $this->verbose = false;

        return $this;
    }

    public function with(Model|Post|Entity|QuestElement|TimelineElement|Campaign|MapMarker $model): self
    {
        $this->model = $model;

        return $this;
    }

    /**
     * @throws Exception
     */
    public function map(): self
    {
        return $this
            ->images()
            ->entry();
    }

    protected function isSelfTarget(int $target): bool
    {
        if ($this->model instanceof Post) {
            return $this->model->entity_id == $target;
        }
        if ($this->model instanceof TimelineElement) {
            return $this->model->timeline_id == $target;
        }
        if ($this->model instanceof QuestElement) {
            return $this->model->quest_id == $target;
        }
        if (! $this->model instanceof Campaign && ! $this->model instanceof MapMarker) {
            // @phpstan-ignore-next-line
            return $this->model->id == $target;
        }

        return false;
    }

    protected function resolveEntityId(): ?int
    {
        if ($this->model instanceof Campaign || $this->model instanceof MapMarker) {
            return null;
        } elseif ($this->model instanceof Post) {
            return $this->post()->entity_id;
        } elseif ($this->model instanceof TimelineElement) {
            return $this->model->timeline->entity->id;
        } elseif ($this->model instanceof QuestElement) {
            return $this->model->quest->entity->id;
        }

        // @phpstan-ignore-next-line
        return $this->model->id;
    }

    /**
     * Entities and Posts will track gallery images uses in their text
     */
    protected function images(): self
    {
        if (! method_exists($this->model, 'imageMentions')) {
            return $this;
        }

        $images = [];
        if ($this->model instanceof Entity) {
            $images = $this->extractImages($this->entity()->entry);
        } elseif ($this->model instanceof Post) {
            $images = $this->extractImages($this->post()->entry);
        }

        $this->existingTargets = [];
        if ($this->model instanceof Entity) {
            /** @var ImageMention $map */
            foreach ($this->model->imageMentions()->whereNull('post_id')->get() as $map) {
                $this->existingTargets[$map->image_id] = $map;
            }
        } else {
            foreach ($this->model->imageMentions as $map) {
                $this->existingTargets[$map->image_id] = $map;
            }
        }

        $imageIds = array_values(array_unique(array_filter($images)));
        if ($imageIds !== []) {
            $campaignId = $this->model instanceof Post
                ? $this->post()->entity->campaign_id
                : $this->entity()->campaign_id;

            $validIds = Image::where('campaign_id', $campaignId)
                ->whereIn('id', $imageIds)
                ->pluck('id')
                ->all();

            $now = now();
            $postId = $this->model instanceof Post ? $this->model->id : null;
            $entityId = $this->model instanceof Post ? $this->model->entity_id : $this->model->id;
            $toInsert = [];

            foreach ($validIds as $targetId) {
                if (! empty($this->existingTargets[$targetId])) {
                    $existing = $this->existingTargets[$targetId];
                    if (
                        ($this->model instanceof Post && $existing->post_id == $this->model->id)
                        || ($this->model instanceof Entity && ! $existing->post_id)
                    ) {
                        unset($this->existingTargets[$targetId]);
                        $this->updatedImages++;

                        continue;
                    }
                }

                $toInsert[] = [
                    'image_id' => $targetId,
                    'entity_id' => $entityId,
                    'post_id' => $postId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $this->createdImages++;
            }

            if ($toInsert !== []) {
                ImageMention::insert($toInsert);
            }
        }

        if ($this->existingTargets !== []) {
            $staleIds = array_map(fn (ImageMention $map): int => $map->id, $this->existingTargets);
            ImageMention::whereIn('id', $staleIds)->delete();
            $this->deletedImages += count($staleIds);
        }

        return $this;
    }

    protected function entry(): self
    {
        // Build a list of existing targets, so that we delete the unused ones
        $this->existingTargets = $alreadyMentioned = [];
        // @phpstan-ignore-next-line
        foreach ($this->model->mentions as $map) {
            $this->existingTargets[$map->target_id] = $map;
        }

        // @phpstan-ignore-next-line
        $entryMentions = $this->extract($this->model->{$this->model->entryFieldName()});
        // @phpstan-ignore-next-line
        $tooltipMentions = $this->extract($this->model->{$this->model->tooltipFieldName()});
        $mentions = array_merge($tooltipMentions, $entryMentions);

        $orderedTargets = [];
        $entityIds = [];
        $postIds = [];

        foreach ($mentions as $data) {
            $type = $data['type'];
            $id = $data['id'];

            // Old redirects or mapping to something else (like the map of a location) that doesn't have a tooltip
            // But a link to a mention without a title will also break here.
            if ($id == 'redirect') {
                continue;
            }
            $id = (int) $id;
            if (empty($id) || $type == 'campaign') {
                continue;
            }

            $isPost = $type === 'post';
            $orderedTargets[] = ['id' => $id, 'is_post' => $isPost];
            if ($isPost) {
                $postIds[$id] = $id;
            } else {
                $entityIds[$id] = $id;
            }
        }

        if ($orderedTargets !== []) {
            $campaignId = $this->campaignID();

            $validEntityIds = $entityIds !== []
                ? array_flip(
                    Entity::where('campaign_id', $campaignId)
                        ->whereIn('id', array_values($entityIds))
                        ->pluck('id')
                        ->all()
                )
                : [];

            $postTargetMap = [];
            if ($postIds !== []) {
                $posts = Post::whereIn('id', array_values($postIds))
                    ->with('entity:id,campaign_id')
                    ->get();
                foreach ($posts as $post) {
                    if ($post->entity && $post->entity->campaign_id === $campaignId) {
                        $postTargetMap[$post->id] = $post->entity->id;
                    }
                }
            }

            $now = now();
            $resolvedEntityId = $this->resolveEntityId();
            $mentionableType = $this->model->getMorphClass();
            $mentionableId = $this->model->getKey();
            $toInsert = [];

            foreach ($orderedTargets as $entry) {
                $targetId = $entry['is_post']
                    ? ($postTargetMap[$entry['id']] ?? null)
                    : (isset($validEntityIds[$entry['id']]) ? $entry['id'] : null);

                if ($targetId === null || isset($alreadyMentioned[$targetId])) {
                    continue;
                }

                $alreadyMentioned[$targetId] = true;

                if (! empty($this->existingTargets[$targetId])) {
                    unset($this->existingTargets[$targetId]);

                    continue;
                }

                if ($this->isSelfTarget($targetId)) {
                    continue;
                }

                $toInsert[] = [
                    'mentionable_type' => $mentionableType,
                    'mentionable_id' => $mentionableId,
                    'entity_id' => $resolvedEntityId,
                    'target_id' => $targetId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($toInsert !== []) {
                EntityMention::insert($toInsert);
            }
        }

        if ($this->existingTargets !== []) {
            $staleIds = array_map(fn (EntityMention $map): int => $map->id, $this->existingTargets);
            EntityMention::whereIn('id', $staleIds)->delete();
        }

        return $this;
    }

    protected function campaignID(): int
    {
        // Todo: should be a method on the object or something, not the service's job to figure out
        if ($this->model instanceof Campaign) {
            return $this->model->id;
        } elseif ($this->model instanceof Post) {
            return $this->model->entity->campaign_id;
        } elseif ($this->model instanceof TimelineElement) {
            return $this->model->timeline->campaign_id;
        } elseif ($this->model instanceof QuestElement) {
            return $this->model->quest->campaign_id;
        } elseif ($this->model instanceof MapMarker) {
            return $this->model->map->campaign_id;
        }

        // @phpstan-ignore-next-line
        return $this->model->campaign_id;
    }

    protected function log(?string $message = null)
    {
        if (! $this->verbose) {
            return;
        }
        echo $message;
        if (app()->runningInConsole()) {
            echo "\n";
        } else {
            echo '<br />';
        }
    }

    protected function post(): Post
    {
        // @phpstan-ignore-next-line
        return $this->model;
    }

    protected function entity(): Entity
    {
        // @phpstan-ignore-next-line
        return $this->model;
    }
}
