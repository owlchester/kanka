<?php

namespace App\Services;

use App\Models\Attribute;
use App\Models\Entity;
use App\Models\EntityAsset;
use App\Models\Post;
use App\Traits\CampaignAware;
use App\Traits\MentionTrait;
use App\Traits\UserAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class MarkdownMentionsService
{
    use CampaignAware;
    use MentionTrait;
    use UserAware;

    /** The text that is being parsed, usually an entry field */
    protected ?string $text = '';

    protected bool $isSingle = false;

    /** @var array|Entity[] List of entities */
    protected array $entities = [];

    /** @var array|Post[] List of posts */
    protected array $posts = [];

    /** @var array|Entity[] List of private entities */
    protected array $privateEntities = [];

    /** @var array|EntityAsset[] List of entity aliases */
    protected array $aliases = [];

    /** @var array|Attribute[] List of attributes */
    protected array $attributes = [];

    public function single(bool $isSingle = true)
    {
        $this->isSingle = $isSingle;

        return $this;
    }

    /**
     * Parse a model's text for markdown export
     */
    public function parseForMarkdown(Model $model, string $field = 'entry'): string
    {
        return $this->prepareEntity($model, $field);
    }

    protected function prepareEntity(Model $model, string $field): string
    {
        // We have to cast to a string for when the entity was created in the API with a NULL entry
        $this->text = (string) $model->$field;

        return $this->replaceForMarkdown();
    }

    protected function replaceForMarkdown(): string
    {
        $text = (string) $this->text;
        $this->preloadFromText($text);

        // Extract links from the entry to foreign
        if (str_contains($text, '[')) {
            $this->parseMentions();
        }
        if (stripos($text, '{attribute:') !== false) {
            $this->parseAttributes();
        }

        return (string) $this->text;
    }

    protected function preloadFromText(string $text): void
    {
        if (str_contains($text, '[') && preg_match_all(self::MENTION_PATTERN, $text, $matches, PREG_SET_ORDER)) {
            $entityIds = [];
            $postIds = [];
            $aliasIds = [];

            foreach ($matches as $match) {
                $data = $this->extractData($match);
                $id = (int) ($data['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }

                if (($data['type'] ?? null) === 'post') {
                    if (! array_key_exists($id, $this->posts)) {
                        $postIds[$id] = $id;
                    }
                } elseif (Arr::has($data, 'alias')) {
                    if (! array_key_exists($id, $this->aliases)) {
                        $aliasIds[$id] = $id;
                    }
                } elseif (! array_key_exists($id, $this->entities) && ! array_key_exists($id, $this->privateEntities)) {
                    $entityIds[$id] = $id;
                }
            }

            if ($entityIds !== []) {
                $loaded = Entity::with(['entityType', 'child'])->whereIn('id', array_values($entityIds))->get()->keyBy('id');
                foreach ($entityIds as $id) {
                    $this->entities[$id] = $loaded->get($id);
                }
            }

            if ($aliasIds !== []) {
                $loaded = EntityAsset::with(['entity', 'entity.tags', 'entity.entityType'])->alias()->whereIn('id', array_values($aliasIds))->get()->keyBy('id');
                foreach ($aliasIds as $id) {
                    $this->aliases[$id] = $loaded->get($id);
                }
            }

            if ($postIds !== []) {
                $loaded = Post::with(['entity', 'entity.entityType', 'entity.child'])->has('entity')->whereIn('id', array_values($postIds))->get()->keyBy('id');
                foreach ($postIds as $id) {
                    $this->posts[$id] = $loaded->get($id);
                }
            }
        }

        if (stripos($text, '{attribute:') !== false && preg_match_all('`\{attribute:(.*?)\}`i', $text, $attrMatches)) {
            $attributeIds = [];
            foreach ($attrMatches[1] as $rawId) {
                $id = (int) $rawId;
                if ($id > 0 && ! array_key_exists($id, $this->attributes)) {
                    $attributeIds[$id] = $id;
                }
            }

            if ($attributeIds !== []) {
                $loaded = Attribute::with(['entity', 'entity.entityType'])->whereIn('id', array_values($attributeIds))->get()->keyBy('id');
                foreach ($attributeIds as $id) {
                    $this->attributes[$id] = $loaded->get($id);
                }
            }
        }
    }

    /**
     * Replace mentions of entities to a supported markdown converter link
     */
    protected function parseMentions(): self
    {
        $this->text = preg_replace_callback(self::MENTION_PATTERN, function ($matches) {
            $data = $this->extractData($matches);

            if ($data['type'] === 'post') {
                return $this->parsePost($data);
            }
            $hasCustom = Arr::has($data, 'custom');

            // If the user always wants advanced mentions, we force the [] syntax upon them
            if ($hasCustom || (isset($this->user) && $this->user->alwaysAdvancedMentions())) {

                // Get entity
                $entity = $this->entity($data['id']);
                if (! empty($entity) && $entity->entityType->isCustom()) {
                    $moduleName = Str::slug($entity->entityType->plural() . '_' . $entity->entityType->id);
                } elseif (! empty($entity)) {
                    $moduleName = Str::slug($entity->entityType->pluralCode());
                }

                // If no entity then render as unknown
                if (empty($entity) || ($entity->hasChild() && $entity->isMissingChild())) {
                    return __('crud.history.unknown');
                }

                if ($this->isSingle) {
                    $url = $entity->url();
                } else {
                    $url = str_replace(' ', '-', $moduleName) . '/'
                        . str_replace(' ', '-', Str::slug($entity->name)) . '_' . $entity->id;
                }

                // If field, render that.
                if (Arr::has($data, 'field')) {
                    $name = $entity->name;
                    $field = $data['field'];
                    // Check for field
                    if (isset($entity->$field)) {
                        $name = $entity->$field;
                    }

                    return '<a href="'
                        . $url
                        . '">'
                        . $name
                        . '</a>';
                }

                // If no alias, render name
                if (! Arr::has($data, 'alias')) {

                    $name = $entity->name;

                    // Check for custom name
                    if (isset($data['text'])) {
                        $name = $data['text'];
                    }

                    return '<a href="'
                        . $url
                        . '">'
                        . $name
                        . '</a>';
                }

                // An alias was attached, try loading that too
                $alias = $this->alias($data['alias']);
                if (empty($alias) || empty($alias->entity)) {

                    return '<a href="'
                        . $url
                        . '">' . $entity->name . '</a>';
                }

                // If alias use that.
                return '<a href="'
                    . $url
                    . '">'
                    . $alias->name
                    . '</a>';
            }

            $entity = $this->entity($data['id']);

            // No entity found, the user might not be allowed to see it
            if (empty($entity) || ($entity->hasChild() && $entity->isMissingChild())) {
                return __('crud.history.unknown');
            } else {

                if ($this->isSingle) {
                    $url = $entity->url();
                } else {
                    // Get module name
                    if ($entity->entityType->isCustom()) {
                        $moduleName = Str::slug($entity->entityType->plural() . '_' . $entity->entityType->id);
                    } else {
                        $moduleName = Str::slug($entity->entityType->pluralCode());
                    }

                    $url = str_replace(' ', '-', $moduleName) . '/'
                        . str_replace(' ', '-', Str::slug($entity->name)) . '_' . $entity->id;
                }

                // Render normally
                return '<a href="'
                    . $url
                    . '">'
                    . $entity->name
                    . '</a>';
            }

        }, $this->text);

        return $this;
    }

    /**
     * Replace mentions of attributes to supported markdown converter link
     */
    protected function parseAttributes(): self
    {
        // Extract links from the entry to attribute
        $this->text = preg_replace_callback('`\{attribute:(.*?)\}`i', function ($matches) {
            $id = (int) $matches[1];

            /** @var ?Attribute $attribute */
            $attribute = $this->attribute($id);

            // No entity found, the user might not be allowed to see it
            if (empty($attribute) || ! $attribute->entity) {
                return __('crud.history.unknown');
            }

            if ($this->isSingle) {
                $url = $attribute->entity->url();
            } else {
                // Get entity type for linking
                if ($attribute->entity->entityType->isCustom()) {
                    $moduleName = Str::slug($attribute->entity->entityType->plural() . '_' . $attribute->entity->entityType->id);
                } else {
                    $moduleName = Str::slug($attribute->entity->entityType->pluralCode());
                }
                $url = str_replace(' ', '-', $moduleName) . '/'
                    . str_replace(' ', '-', Str::slug($attribute->entity->name)) . '_' . $attribute->entity->id;
            }

            // Render attribute.
            return '<a href="'
                . $url
                . '">'
                . $attribute->value
                . '</a>';

        }, $this->text);

        return $this;
    }

    protected function parsePost(array $data): string
    {
        $post = $this->post($data['id']);

        // If no post then render unknown
        if (empty($post) || $post->entity->isMissingChild()) {
            return __('crud.history.unknown');
        }

        if ($this->isSingle) {
            $url = $post->entity->url();
        } else {
            // Get entitytype from the post
            if ($post->entity->entityType->isCustom()) {
                $moduleName = Str::slug($post->entity->entityType->plural() . '_' . $post->entity->entityType->id);
            } else {
                $moduleName = Str::slug($post->entity->entityType->pluralCode());
            }

            $url = str_replace(' ', '-', $moduleName) . '/'
                . str_replace(' ', '-', Str::slug($post->entity->name)) . '_' . $post->entity->id;
        }

        // If transcluding a post, render its entry
        if (Arr::has($data, 'text') && $data['text'] == 'transclude') {
            return '<a href="'
                . $url
                . '">'
                . $post->entry
                . '</a>';
        }

        // Render normally
        return '<a href="'
            . $url
            . '">'
            . $post->name
            . '</a>';
    }

    protected function entity(int $id): ?Entity
    {
        if (! array_key_exists($id, $this->entities) && ! array_key_exists($id, $this->privateEntities)) {
            $this->entities[$id] = Entity::with(['entityType', 'child'])->where(['id' => $id])->first();
        }

        return $this->entities[$id] ?? null;
    }

    protected function alias(int $id): ?EntityAsset
    {
        if (! array_key_exists($id, $this->aliases)) {
            $this->aliases[$id] = EntityAsset::with(['entity', 'entity.tags', 'entity.entityType'])
                ->alias()
                ->where(['id' => $id])->first();
        }

        return $this->aliases[$id] ?? null;
    }

    protected function attribute(int $id): ?Attribute
    {
        if (! array_key_exists($id, $this->attributes)) {
            $this->attributes[$id] = Attribute::with(['entity', 'entity.entityType'])
                ->where(['id' => $id])->first();
        }

        return $this->attributes[$id] ?? null;
    }

    protected function post(int $id): ?Post
    {
        if (! array_key_exists($id, $this->posts)) {
            $this->posts[$id] = Post::with(['entity', 'entity.entityType', 'entity.child'])
                ->has('entity')
                ->find($id);
        }

        return $this->posts[$id] ?? null;
    }
}
