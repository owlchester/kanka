<?php

namespace App\Services\Mentions;

use App\Facades\CampaignLocalization;
use App\Models\Attribute;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\EntityAsset;
use App\Models\Post;
use App\Traits\MentionTrait;
use Illuminate\Support\Arr;

class MentionRepository
{
    use MentionTrait;

    /** @var array<int, ?Entity> */
    protected array $entities = [];

    /** @var array<int, ?Entity> */
    protected array $privateEntities = [];

    /** @var array<int, ?Post> */
    protected array $posts = [];

    /** @var array<int, ?EntityAsset> */
    protected array $aliases = [];

    /** @var array<int, ?Attribute> */
    protected array $attributes = [];

    public function preloadEntity(Entity $entity): void
    {
        if (isset($this->entities[$entity->id])) {
            return;
        }

        $this->entities[$entity->id] = $entity;
    }

    /**
     * Pre-fetch all mentioned entities, hidden entities, posts, and aliases in a text.
     */
    public function preloadFromText(string $text, ?Campaign $campaign = null, bool $includeHidden = true): void
    {
        if ($text === '' || ! preg_match_all(self::MENTION_PATTERN, $text, $matches, PREG_SET_ORDER)) {
            return;
        }

        $entityIds = [];
        $postIds = [];
        $aliasIds = [];

        foreach ($matches as $match) {
            if ($match[1] === 'icon') {
                continue;
            }

            $data = $this->extractData($match);
            $id = (int) $data['id'];

            if ($data['type'] === 'post') {
                if (! array_key_exists($id, $this->posts)) {
                    $postIds[$id] = $id;
                }

                continue;
            }

            if (! array_key_exists($id, $this->entities)) {
                $entityIds[$id] = $id;
            }

            if (! empty($data['alias'])) {
                $aliasId = (int) $data['alias'];
                if (! array_key_exists($aliasId, $this->aliases)) {
                    $aliasIds[$aliasId] = $aliasId;
                }
            }
        }

        $this->batchLoadEntities(array_values($entityIds), $campaign, $includeHidden);
        $this->batchLoadPosts(array_values($postIds));
        $this->batchLoadAliases(array_values($aliasIds));
    }

    /**
     * Pre-fetch all mentioned attributes in a text.
     */
    public function preloadAttributesFromText(string $text): void
    {
        if ($text === '' || ! preg_match_all('`\{attribute:(.*?)\}`i', $text, $matches)) {
            return;
        }

        $ids = [];
        foreach ($matches[1] as $rawId) {
            $id = (int) $rawId;
            if (! array_key_exists($id, $this->attributes)) {
                $ids[$id] = $id;
            }
        }

        if ($ids === []) {
            return;
        }

        $loaded = Attribute::whereIn('id', array_values($ids))->get();
        foreach ($loaded as $attribute) {
            $this->attributes[$attribute->id] = $attribute;
            unset($ids[$attribute->id]);
        }

        foreach ($ids as $missingId) {
            $this->attributes[$missingId] = null;
        }
    }

    public function entity(int $id, ?Campaign $campaign = null, bool $isCopying = false): ?Entity
    {
        if (! array_key_exists($id, $this->entities) && ! array_key_exists($id, $this->privateEntities)) {
            if ($isCopying && $campaign !== null) {
                CampaignLocalization::forceCampaign($campaign);
            }

            $this->entities[$id] = Entity::where(['id' => $id])->first();
        }

        return Arr::get($this->entities, $id);
    }

    public function hiddenEntity(int $id, ?Campaign $campaign = null): ?Entity
    {
        if ($campaign !== null && ! $campaign->showPrivateEntityMentions()) {
            return null;
        }

        if (! array_key_exists($id, $this->entities) && ! array_key_exists($id, $this->privateEntities)) {
            // @phpstan-ignore-next-line
            $this->privateEntities[$id] = Entity::where(['id' => $id])->withInvisible()->first();
        }

        return Arr::get($this->privateEntities, $id);
    }

    public function post(int $id): ?Post
    {
        if (! array_key_exists($id, $this->posts)) {
            $this->posts[$id] = Post::with(['entity', 'entity.tags', 'entity.entityType'])
                ->has('entity')
                ->find($id);
        }

        return Arr::get($this->posts, $id);
    }

    public function alias(int $id): ?EntityAsset
    {
        if (! array_key_exists($id, $this->aliases)) {
            $this->aliases[$id] = EntityAsset::alias()
                ->with('entity')
                ->where(['id' => $id])
                ->first();
        }

        return Arr::get($this->aliases, $id);
    }

    public function aliasForEntity(int $id, int $entityId): ?EntityAsset
    {
        $alias = $this->alias($id);
        if ($alias === null || $alias->entity_id !== $entityId) {
            return null;
        }

        return $alias;
    }

    public function attribute(int $id): ?Attribute
    {
        if (! array_key_exists($id, $this->attributes)) {
            $this->attributes[$id] = Attribute::where(['id' => $id])->first();
        }

        return Arr::get($this->attributes, $id);
    }

    /**
     * @param  array<int, int>  $ids
     */
    protected function batchLoadEntities(array $ids, ?Campaign $campaign, bool $includeHidden): void
    {
        if ($ids === []) {
            return;
        }

        $missingIds = array_combine($ids, $ids);
        $entities = Entity::whereIn('id', $ids)
            ->with(['tags:id,name,slug', 'entityType:id,code,is_special,icon,campaign_id', 'child'])
            ->get();

        foreach ($entities as $entity) {
            $entity->child?->setRelation('entity', $entity);
            $this->entities[$entity->id] = $entity;
            unset($missingIds[$entity->id]);
        }

        foreach ($missingIds as $missingId) {
            $this->entities[$missingId] = null;
        }

        if (! $includeHidden || $missingIds === []) {
            return;
        }

        if ($campaign !== null && ! $campaign->showPrivateEntityMentions()) {
            return;
        }

        $hiddenIdsToLoad = [];
        foreach ($missingIds as $missingId) {
            if (! array_key_exists($missingId, $this->privateEntities)) {
                $hiddenIdsToLoad[$missingId] = $missingId;
            }
        }

        if ($hiddenIdsToLoad === []) {
            return;
        }

        $hiddenEntities = Entity::whereIn('id', array_values($hiddenIdsToLoad))
            ->with(['entityType:id,code,is_special,icon,campaign_id'])
            // @phpstan-ignore-next-line
            ->withInvisible()
            ->get();

        foreach ($hiddenEntities as $entity) {
            $this->privateEntities[$entity->id] = $entity;
            unset($hiddenIdsToLoad[$entity->id]);
        }

        foreach ($hiddenIdsToLoad as $missingHiddenId) {
            $this->privateEntities[$missingHiddenId] = null;
        }
    }

    /**
     * @param  array<int, int>  $ids
     */
    protected function batchLoadPosts(array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $missingIds = array_combine($ids, $ids);
        $posts = Post::with(['entity', 'entity.tags', 'entity.entityType'])
            ->has('entity')
            ->whereIn('id', $ids)
            ->get();

        foreach ($posts as $post) {
            $this->posts[$post->id] = $post;
            unset($missingIds[$post->id]);
        }

        foreach ($missingIds as $missingId) {
            $this->posts[$missingId] = null;
        }
    }

    /**
     * @param  array<int, int>  $ids
     */
    protected function batchLoadAliases(array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $missingIds = array_combine($ids, $ids);
        $aliases = EntityAsset::alias()
            ->with('entity')
            ->whereIn('id', $ids)
            ->get();

        foreach ($aliases as $alias) {
            $this->aliases[$alias->id] = $alias;
            unset($missingIds[$alias->id]);
        }

        foreach ($missingIds as $missingId) {
            $this->aliases[$missingId] = null;
        }
    }
}
