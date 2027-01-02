<?php

namespace App\Services\Mentions;

use App\Facades\Domain;
use App\Models\Calendar;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\Entity;
use App\Models\Map;
use App\Models\MiscModel;
use App\Models\Quest;
use App\Traits\MentionTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class MentionRenderer
{
    use MentionTrait;

    /** @var array<int, string> */
    protected const array ICON_PREFIXES = [
        'fa ',
        'fas ',
        'far ',
        'fab ',
        'ra ',
        'fa-solid ',
        'fa-regular ',
        'fa-brands ',
    ];

    /** @var array<int, string> */
    protected const array ENTITY_PAGES = [
        'inventory',
        'abilities',
        'relations',
        'attributes',
        'assets',
    ];

    /**
     * Guards against infinite recursion when rendering nested field:entry or post|transclude mentions.
     */
    protected bool $transcluding = false;

    public function __construct(
        protected MentionRepository $repository,
    ) {}

    public function render(string $text, ?Campaign $campaign, MentionRenderOptions $options): string
    {
        if ($text === '') {
            return '';
        }

        $this->repository->preloadFromText($text, $campaign);

        return (string) preg_replace_callback(
            self::MENTION_PATTERN,
            fn (array $matches): string => $this->renderMatch($matches, $campaign, $options),
            $text
        );
    }

    /**
     * @param  array<int, string>  $matches
     */
    protected function renderMatch(array $matches, ?Campaign $campaign, MentionRenderOptions $options): string
    {
        if ($this->isIconMention($matches[1], $matches[2])) {
            return '<i class="' . e($matches[2]) . '" aria-hidden="true"></i>';
        }

        $data = $this->extractData($matches);
        if (Arr::get($data, 'type') === 'post') {
            return $this->renderPost($data, $campaign, $options);
        }

        $entity = $this->repository->entity($data['id'], $campaign, $options->isCopying);
        if (empty($entity)) {
            return $this->renderMissingEntity($data, $campaign, $options);
        }

        return $this->renderEntity($entity, $data, $campaign, $options);
    }

    protected function isIconMention(string $type, string $payload): bool
    {
        return $type === 'icon' && Str::startsWith($payload, self::ICON_PREFIXES);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function renderMissingEntity(array $data, ?Campaign $campaign, MentionRenderOptions $options): string
    {
        $hiddenEntity = $this->repository->hiddenEntity($data['id'], $campaign);
        if (empty($hiddenEntity)) {
            if ($options->onlyName) {
                return __('crud.history.unknown');
            }

            return Arr::get(
                $data,
                'text',
                '<i class="unknown-mention unknown-entity">' . __('crud.history.unknown') . '</i>'
            );
        }

        // An alias was used for this mention, so let's try and find it. ACL is handled directly
        // on the EntityAlias object.
        if (! empty($data['alias'])) {
            $alias = $this->repository->aliasForEntity((int) $data['alias'], $hiddenEntity->id);
            if ($alias !== null) {
                $data['text'] = $alias->name;
            }
        }

        if ($options->onlyName) {
            return Arr::get($data, 'text', $hiddenEntity->name);
        }

        return '<i class="unknown-mention unknown-entity" data-entity-type="'
            . $hiddenEntity->entityType->code . '">'
            . Arr::get($data, 'text', $hiddenEntity->name) . '</i>';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function renderEntity(
        Entity $entity,
        array $data,
        ?Campaign $campaign,
        MentionRenderOptions $options
    ): string {
        $routeOptions = $this->parseRouteOptions((string) ($data['params'] ?? ''));
        $url = $this->buildEntityUrl($entity, $data, $routeOptions, $campaign);

        // An alias was used for this mention, so let's try and find it. ACL is handled directly
        // on the EntityAlias object.
        if (! empty($data['alias'])) {
            $alias = $this->repository->aliasForEntity((int) $data['alias'], $entity->id);
            if ($alias !== null) {
                $data['text'] = $alias->name;
            }
        }

        $dataUrl = $this->buildTooltipUrl($entity, $data, $campaign);
        $tagClasses = $this->tagClasses($entity);
        $cssClasses = ['entity-mention'];

        if (! $options->inlineOnly && ! empty($data['field'])) {
            $renderedField = $this->applyOrRenderEntityField(
                $entity,
                $data,
                $url,
                $dataUrl,
                $routeOptions,
                $tagClasses,
                $cssClasses,
                $campaign,
                $options->renderMapPreview
            );

            if ($renderedField !== null) {
                return $renderedField;
            }
        }

        $displayText = Arr::get($data, 'text', $entity->name);

        if ($options->onlyName) {
            return $displayText;
        }

        if ($options->isCopying) {
            return $this->renderCopiedLink($url, $entity, $displayText);
        }

        return $this->renderEntityLink($url, $dataUrl, $entity, $displayText, $cssClasses, $tagClasses);
    }

    /**
     * @return array<string, string>
     */
    protected function parseRouteOptions(string $params): array
    {
        if ($params === '') {
            return [];
        }

        $routeOptions = [];
        foreach (explode('&amp;', $params) as $routeParam) {
            if (mb_strlen($routeParam) > 20) {
                continue;
            }

            $paramOptions = explode('=', $routeParam);
            if (count($paramOptions) !== 2) {
                continue;
            }

            $routeOptions[$paramOptions[0]] = $paramOptions[1];
        }

        return $routeOptions;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $routeOptions
     */
    protected function buildEntityUrl(
        Entity $entity,
        array $data,
        array $routeOptions,
        ?Campaign $campaign
    ): string {
        $url = $entity->url('show', $routeOptions);

        if (! empty($data['page'])) {
            if ($data['page'] === 'explore' && $entity->isMap()) {
                $url = route('entities.map', [$campaign, $entity->id] + $routeOptions);
            } elseif (in_array($data['page'], self::ENTITY_PAGES, true)) {
                $page = match ($data['page']) {
                    'relations' => 'relations.index',
                    'assets' => 'entity_assets.index',
                    default => $data['page'],
                };
                $url = route('entities.' . $page, [$campaign, $entity->id] + $routeOptions);
            } else {
                $url = $entity->url($data['page'], [$campaign] + $routeOptions);
            }
        }

        if (! empty($data['anchor'])) {
            $url .= '#' . ltrim((string) $data['anchor'], '#');
        }

        if (Domain::isApi()) {
            $url = Str::replaceFirst('/campaign/', '/w/', $url);
        }

        return $url;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function buildTooltipUrl(Entity $entity, array $data, ?Campaign $campaign): string
    {
        $dataUrl = route('entities.tooltip', [$campaign?->id, $entity->id]);
        if (! empty($data['tooltip']) && $data['tooltip'] === 'attributes') {
            $dataUrl = route('entities.tooltip', [$campaign, $entity, 'render' => 'attributes']);
        }

        if (Domain::isApi()) {
            $dataUrl = Str::replaceFirst('/w/', '/w/', $dataUrl);
        }

        return $dataUrl;
    }

    /**
     * Resolves a custom `field:` mention on an entity. Returns rendered HTML for block/embed
     * fields (`entry`, `attributes`, `map`), or `null` after updating `$data['text']` for inline fields.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $routeOptions
     * @param  array<int, string>  $tagClasses
     * @param  array<int, string>  $cssClasses
     */
    protected function applyOrRenderEntityField(
        Entity $entity,
        array &$data,
        string $url,
        string $dataUrl,
        array $routeOptions,
        array $tagClasses,
        array &$cssClasses,
        ?Campaign $campaign,
        bool $renderMapPreview
    ): ?string {
        $field = $data['field'] === 'gender' ? 'sex' : $data['field'];
        $child = ($entity->hasChild() && ! $entity->isMissingChild()) ? $entity->child : null;

        if ($child !== null) {
            /** @var Character|Map|Quest $child */
            if ($field === 'family' && ! $child->families->isEmpty()) {
                $data['text'] = $child->characterFamilies->first()->family->entity->name;
            }
            if ($field === 'race' && ! $child->characterRaces->isEmpty()) {
                $data['text'] = $child->characterRaces->first()->race->entity->name;
            }
            if ($field === 'calendar_date' && $child->calendar_id) {
                $data['text'] = $entity->calendarReminder()->readableDate();
            }
        }

        if ($field === 'entry' && method_exists($entity, 'parsedEntry')) {
            $parsedTargetEntry = $this->transclude(
                fn (): string => (string) $entity->parsedEntry(),
                $entity->entry
            );
            $cssClasses[] = 'mention-field-entry block';

            return $this->renderTranscludedBlock(
                $url,
                $dataUrl,
                $entity->id,
                Arr::get($data, 'text', $entity->name),
                (string) $parsedTargetEntry,
                $cssClasses,
                $tagClasses,
                ' text-link',
                'mention-entry-content'
            );
        }

        if ($field === 'attributes') {
            return '<iframe
                            src="' . route('entities.attributes-dashboard', [$campaign, $entity]) . '"
                            data-entity-tags="' . implode(' ', $tagClasses) . '"
                            data-entity-type="' . $entity->entityType->code . '"
                            class="entity-attributes-render w-full h-full"
                        ></iframe>';
        }

        if ($field === 'map' && $child !== null && $child->explorable()) {
            return $this->renderMapField($entity, $routeOptions, $campaign, $renderMapPreview);
        }

        if ($child !== null && isset($child->$field)) {
            $foreign = $child->$field;
            if ($foreign instanceof Model) {
                $foreignName = $foreign instanceof MiscModel
                    ? $foreign->entity?->name
                    : $foreign->getAttribute('name');
                if (! empty($foreignName)) {
                    $data['text'] = $foreignName;
                }
            } elseif (is_string($foreign)) {
                $data['text'] = $foreign;
            }

            if ($field === 'date' && $child instanceof Calendar) {
                $data['text'] = $child->niceDate();
            }
        } elseif (isset($entity->$field) && is_string($entity->$field)) {
            $data['text'] = $entity->$field;
        }

        $cssClasses[] = 'mention-field-' . Str::slug($field);

        return null;
    }

    /**
     * @param  array<string, string>  $routeOptions
     */
    protected function renderMapField(
        Entity $entity,
        array $routeOptions,
        ?Campaign $campaign,
        bool $renderMapPreview
    ): string {
        $exploreUrl = route('entities.map', [$campaign, $entity]);

        if (! $renderMapPreview) {
            return '<a href="' . $exploreUrl . '" class="text-link">'
                . e(__('maps.actions.explore_named', ['name' => $entity->name]))
                . '</a>';
        }

        $height = isset($routeOptions['height']) && is_numeric($routeOptions['height'])
            ? $routeOptions['height']
            : 300;
        $width = isset($routeOptions['width']) && is_numeric($routeOptions['width'])
            ? $routeOptions['width']
            : 300;

        return '<div class="map-mention-preview rounded overflow-hidden" style="width: ' . $width . 'px; height: ' . $height . 'px; position: relative;">'
            . '<div class="js-map-preview absolute inset-0"'
            . ' data-api="' . route('entities.map-api', [$campaign, $entity]) . '"'
            . ' data-explore-url="' . $exploreUrl . '"'
            . ' data-loading="' . e(__('maps/explorer.loading')) . '"'
            . ' data-error="' . e(__('maps/explorer.errors.load')) . '"'
            . '></div>'
            . '</div>';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function renderPost(array $data, ?Campaign $campaign, MentionRenderOptions $options): string
    {
        $post = $this->repository->post($data['id']);
        $isTranscluding = ! $options->inlineOnly && Arr::get($data, 'text') === 'transclude';

        if (! $post) {
            if ($options->onlyName || $isTranscluding) {
                return __('crud.history.unknown');
            }

            return Arr::get(
                $data,
                'text',
                '<i class="unknown-mention unknown-entity">' . __('crud.history.unknown') . '</i>'
            );
        }

        $url = route('entities.show', [$campaign, $post->entity]) . '#post-' . $post->id;
        $tooltipUrl = route('entities.tooltip', [$campaign, $post->entity]);
        $cssClasses = ['entity-mention'];
        $tagClasses = $this->tagClasses($post->entity);

        if ($isTranscluding) {
            $parsedTargetEntry = $this->transclude(
                fn (): string => (string) $post->parsedEntry(),
                $post->entry
            );
            $cssClasses[] = 'mention-field-post block';

            return $this->renderTranscludedBlock(
                $url,
                $tooltipUrl,
                $post->entity->id,
                $post->name,
                (string) $parsedTargetEntry,
                $cssClasses,
                $tagClasses,
                '',
                'mention-post-content'
            );
        }

        $displayText = Arr::get($data, 'text', $post->name);

        if ($options->onlyName) {
            return $displayText;
        }

        return $this->renderEntityLink($url, $tooltipUrl, $post->entity, $displayText, $cssClasses, $tagClasses);
    }

    /**
     * @param  callable(): ?string  $callback
     */
    protected function transclude(callable $callback, ?string $fallback): ?string
    {
        if ($this->transcluding) {
            return $fallback;
        }

        $this->transcluding = true;

        try {
            return $callback();
        } finally {
            $this->transcluding = false;
        }
    }

    /**
     * @return array<int, string>
     */
    protected function tagClasses(Entity $entity): array
    {
        $tagClasses = [];
        foreach ($entity->tags as $tag) {
            $tagClasses[] = 'id-' . $tag->id;
            $tagClasses[] = $tag->slug;
        }

        return $tagClasses;
    }

    /**
     * @param  array<int, string>  $cssClasses
     * @param  array<int, string>  $tagClasses
     */
    protected function renderTranscludedBlock(
        string $url,
        string $dataUrl,
        int $entityId,
        string $title,
        string $content,
        array $cssClasses,
        array $tagClasses,
        string $linkExtraClass,
        string $contentClass
    ): string {
        $entityName = '<a href="' . $url . '"'
            . ' class="entity-mention-name block mb-2' . $linkExtraClass . '"'
            . ' data-toggle="tooltip-ajax"'
            . ' data-id="' . $entityId . '"'
            . ' data-url="' . $dataUrl . '"'
            . '>'
            . $title
            . '</a>';

        return '<span class="' . implode(' ', $cssClasses) . '"'
            . ' data-entity-tags="' . implode(' ', $tagClasses) . '"'
            . '>'
            . $entityName
            . '<div class="' . $contentClass . '">'
            . $content
            . '</div>'
            . '</span>';
    }

    protected function renderCopiedLink(string $url, Entity $entity, string $text): string
    {
        return '<a href="' . $url . '" class="external-mention text-link" data-entity-type="' . $entity->entityType->code . '"'
            . '>'
            . $text
            . '</a>';
    }

    /**
     * @param  array<int, string>  $cssClasses
     * @param  array<int, string>  $tagClasses
     */
    protected function renderEntityLink(
        string $url,
        string $dataUrl,
        Entity $entity,
        string $text,
        array $cssClasses,
        array $tagClasses
    ): string {
        return '<a href="' . $url . '"'
            . ' class="' . implode(' ', $cssClasses) . '"'
            . ' data-entity-tags="' . implode(' ', $tagClasses) . '"'
            . ' data-entity-type="' . $entity->entityType->code . '"'
            . ' data-toggle="tooltip-ajax"'
            . ' data-id="' . $entity->id . '"'
            . ' data-url="' . $dataUrl . '"'
            . '>'
            . $text
            . '</a>';
    }
}
