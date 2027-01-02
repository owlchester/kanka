<?php

namespace App\Services\Search;

use App\Facades\Mentions;
use App\Models\Entity;
use App\Models\EntityAsset;
use App\Models\EntityType;
use App\Models\MiscModel;
use App\Services\Entity\NewService;
use App\Services\EntityTypeService;
use App\Services\Images\Avatar;
use App\Traits\CampaignAware;
use App\Traits\UserAware;
use Illuminate\Database\Connection;
use Illuminate\Support\Str;

/**
 * Legacy SQL name and alias lookup for Summernote and TinyMCE mention dropdowns.
 */
class LegacyMentionLookupService
{
    use CampaignAware;
    use UserAware;

    /** The search term */
    protected string $term = '';

    /** Amount of results (sql limit) */
    protected int $limit = 10;

    /** List of excluded entity ids */
    protected array $excludeIds = [];

    /** Set to true to return new entity options */
    protected bool $new = false;

    /** Set to true to return posts */
    protected bool $posts = false;

    public function __construct(
        protected EntityTypeService $entityTypeService,
        protected NewService $newService
    ) {}

    public function term(?string $term = null): self
    {
        $this->term = $term ?? '';

        return $this;
    }

    public function new(bool $new = false): self
    {
        $this->new = $new;

        return $this;
    }

    public function posts(bool $posts = true): self
    {
        $this->posts = $posts;

        return $this;
    }

    public function excludeIds($ids): self
    {
        if (empty($ids)) {
            $this->excludeIds = [];

            return $this;
        }
        if (! is_array($ids)) {
            $ids = [$ids];
        }
        $this->excludeIds = $ids;

        return $this;
    }

    /**
     * List of entities matching the request in the legacy mention format.
     */
    public function find(): array
    {
        $availableEntityTypes = $this->entityTypeService
            ->campaign($this->campaign)
            ->available()
            ->pluck('id')
            ->toArray();

        $entityColumns = [
            'entities.id',
            'entities.campaign_id',
            'entities.entity_id',
            'entities.child_type',
            'entities.type_id',
            'entities.name',
            'entities.is_private',
            'entities.image_uuid',
            'entities.image_path',
            'entities.focus_x',
            'entities.focus_y',
            'entities.updated_at',
        ];

        $cleanTerm = mb_ltrim(str_replace('_', ' ', $this->term), '=');
        $query = Entity::inTypes($availableEntityTypes)
            ->where('entities.campaign_id', $this->campaign->id)
            ->whereNull('archived_at');

        if (empty($this->term)) {
            $query->select($entityColumns)
                ->orderBy('updated_at', 'desc');
        } else {
            $query
                ->select([...$entityColumns, 'ea.id as alias_id', 'ea.name as alias_name'])
                ->distinct()
                ->leftJoinSub(EntityAsset::alias()->select(['id', 'entity_id', 'name']), 'ea', function ($join) use ($cleanTerm) {
                    $join->on('ea.entity_id', '=', 'entities.id');
                    if (Str::startsWith($this->term, '=')) {
                        $join->where('ea.name', $cleanTerm);
                    } else {
                        $join->where('ea.name', 'like', '%' . $this->term . '%');
                    }
                })
                ->where(function ($sub) use ($cleanTerm) {
                    if (Str::startsWith($this->term, '=')) {
                        $sub->where('entities.name', $cleanTerm)
                            ->orWhere('ea.name', $cleanTerm);
                    } else {
                        $sub->where('entities.name', 'like', '%' . $this->term . '%')
                            ->orWhere('ea.name', 'like', '%' . $this->term . '%');
                    }
                });
        }

        if (! empty($this->excludeIds)) {
            $query->whereNotIn('entities.id', $this->excludeIds);
        }

        if (! empty($this->term)) {
            $cleanTerm = preg_replace("/[^a-zA-Z0-9_\-\.\s]/", '', $cleanTerm);
            $connection = $query->getConnection();
            if ($connection instanceof Connection && $connection->getDriverName() === 'sqlite') {
                $query->orderBy('entities.name', 'asc');
            } elseif (mb_strlen($cleanTerm, 'UTF-8') === mb_strlen($cleanTerm)) {
                $escapedTerm = preg_replace('/&/', '\\&', preg_quote($cleanTerm));
                $query->orderByRaw('FIELD(entities.name, ?) DESC', [$cleanTerm]);
                $query->orderByRaw('FIELD(ea.name, ?) DESC', [$cleanTerm]);

                // Name word-start match, so when looking for 'Morley', entities named 'Momorley' appear at the end
                $query->orderByRaw('entities.name RLIKE ? DESC', ["[[:<:]]{$escapedTerm}"]);
                $query->orderByRaw('ea.name RLIKE ? DESC', ["[[:<:]]{$escapedTerm}"]);

                // Partial name match
                $query->orderByRaw('entities.name LIKE ? DESC', ["%{$cleanTerm}%"]);
                $query->orderByRaw('ea.name LIKE ? DESC', ["%{$cleanTerm}%"]);
            }
            $query->orderBy('entities.id', 'asc');
        }

        $with = ['image', 'entityType', 'child'];
        if ($this->posts) {
            $with[] = 'posts';
        }
        $query->with($with)->limit($this->limit);

        $searchResults = $foundEntityIds = [];
        /** @var Entity $model */
        foreach ($query->get() as $model) {
            /** @var ?MiscModel $child */
            // Force having a child for "ghost" entities.
            if ($model->entityType->isStandard()) {
                $child = $model->child;
                $child?->setRelation('entity', $model);
                if ($child === null || in_array($model->id, $foundEntityIds)) {
                    continue;
                }
            }

            $img = '';
            if ($model->hasImage()) {
                $img = '<span class="entity-image cover-background w-8 h-8" style="background-image: url(\''
                    . Avatar::for($model)->size(192)->thumbnail() . '\');"></span> ';
            }

            $parsedName = str_replace(['&#039;', '&amp;'], ['\'', '&'], $model->name);
            $parsedNameAlias = $parsedName;

            // @phpstan-ignore-next-line
            if ($model->alias_name) {
                $parsedNameAlias = $parsedName . ' - ' . str_replace(['&#039;', '&amp;'], ['\'', '&'], e($model->alias_name));
            }

            $searchResults[] = [
                'id' => $model->id,
                'fullname' => $parsedNameAlias,
                'image' => $img,
                'name' => $parsedName,
                'type' => $model->entityType->name(),
                'model_type' => $model->entityType->code,
                'url' => $model->url(),
                'alias_id' => $model->alias_id, // @phpstan-ignore-line
                'advanced_mention' => Mentions::advancedMentionHelper($model->name),
                'advanced_mention_alias' => $model->alias_name ? Mentions::advancedMentionHelper($model->alias_name) : null,
            ];
            $foundEntityIds[] = $model->id;

            if (! $this->posts) {
                continue;
            }
            foreach ($model->posts as $post) {
                $postName = str_replace(['&#039;', '&amp;'], ['\'', '&'], $post->name);
                $searchResults[] = [
                    'id' => $post->id,
                    'fullname' => $postName,
                    'image' => null,
                    'name' => $postName,
                    'type' => '',
                    'model_type' => 'post',
                    'url' => route('entities.show', [$this->campaign, $model]) . '#post-' . $post->id,
                    'alias_id' => null,
                    'advanced_mention' => Mentions::advancedMentionHelper($post->name),
                    'advanced_mention_alias' => null,
                ];
            }
        }

        if (! $this->new) {
            return $searchResults;
        }
        if (empty($searchResults)) {
            return $this->newOptions();
        }

        $lowerCleanTerm = mb_strtolower($cleanTerm);
        foreach ($searchResults as $result) {
            if (mb_strtolower($result['name']) == $lowerCleanTerm) {
                return $searchResults;
            }
        }

        return array_merge($searchResults, $this->newOptions());
    }

    /**
     * List of elements that can be created on the fly.
     */
    protected function newOptions(): array
    {
        $options = [];
        if (! isset($this->user)) {
            return $options;
        }
        $term = str_replace('_', ' ', $this->term);
        $available = $this->newService->campaign($this->campaign)->user($this->user)->available();

        $available = $available->sortBy(fn (EntityType $a) => $a->isStandard() . '.' . $a->name());

        foreach ($available as $entityType) {
            $options[] = [
                'new' => true,
                'inject' => '[new:' . $entityType->code . '|' . $term . ']',
                'fullname' => $term,
                'type' => __('crud.titles.new', ['module' => $entityType->name()]),
                'text' => $term,
                'name' => $term,
            ];
        }

        return $options;
    }
}
