<?php

namespace App\Services;

use App\Facades\Attributes;
use App\Facades\CampaignLocalization;
use App\Models\Attribute;
use App\Models\Entity;
use App\Models\MiscModel;
use App\Services\Mentions\MentionEditorRenderer;
use App\Services\Mentions\MentionRenderer;
use App\Services\Mentions\MentionRenderOptions;
use App\Services\Mentions\MentionRepository;
use App\Traits\CampaignAware;
use App\Traits\MentionTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use TOC\MarkupFixer;
use TOC\TocGenerator;

class MentionsService
{
    use CampaignAware;
    use MentionTrait;

    /** @var string Class used to inject and strip advanced mention name helpers */
    public const string ADVANCED_MENTION_CLASS = 'advanced-mention-name';

    /** @var bool When true, names of entities will be rendered, instead of a tooltip link */
    protected bool $onlyName = false;

    public function __construct(
        protected MarkupFixer $markupFixer,
        protected MentionRepository $repository,
        protected MentionRenderer $renderer,
        protected MentionEditorRenderer $editorRenderer,
    ) {}

    /**
     * Map the mentions in an entity
     */
    public function map(MiscModel $model, string $field = 'entry'): string
    {
        $text = ! empty($model->$field) ? (string) $model->$field : '';

        return $this->renderDisplay($text, $this->consumeRenderOptions());
    }

    /**
     * Map a string
     */
    public function mapText(?string $text = null): string
    {
        return $this->renderDisplay((string) $text, $this->consumeRenderOptions());
    }

    public function preloadText(string $text, bool $inlineOnly = false): void
    {
        $this->repository->preloadFromText($text, $this->campaign ?? null);
        if (! $inlineOnly) {
            $this->repository->preloadAttributesFromText($text);
        }
    }

    public function mapInlineMentions(string $text): string
    {
        return $this->renderer->render($text, $this->campaign ?? null, new MentionRenderOptions(inlineOnly: true));
    }

    /**
     * Map a string when copying an entry between campaigns
     */
    public function mapCopiedEntry(?string $text = null): string
    {
        $campaign = isset($this->campaign) ? $this->campaign : null;
        if ($campaign !== null) {
            CampaignLocalization::forceCampaign($campaign);
        }

        $options = $this->consumeRenderOptions(isCopying: true);

        return $this->renderer->render((string) $text, $campaign, $options);
    }

    /**
     * Map the mentions in an entity's tooltip (boosted feature)
     */
    public function mapEntity(Entity $entity, string $field = 'tooltip'): string
    {
        $text = ! empty($entity->$field) ? (string) $entity->$field : '';

        return $this->renderDisplay($text, $this->consumeRenderOptions());
    }

    /**
     * Map the mentions in any model
     */
    public function mapAny(Model $model, string $field = 'entry', bool $renderMapPreview = false): string
    {
        return $this->renderDisplay(
            (string) $model->{$field},
            $this->consumeRenderOptions(renderMapPreview: $renderMapPreview)
        );
    }

    /**
     * Map the mentions in an attribute
     */
    public function mapAttribute(Attribute $attribute, ?string $text = null): string
    {
        // If the attribute mentions itself in the value, don't do any parsing, it would cause an endless loop.
        // The first check is for unchecked checkboxes
        if (! empty($attribute->value) && Str::contains($attribute->value, $attribute->mentionName())) {
            $this->onlyName = false;

            return Attributes::parse($attribute);
        }

        // Called in this order to avoid a bug that would render an attribute mention inside an attribute wrong.
        $source = ! $text ? Attributes::parse($attribute) : $text;

        return $this->renderDisplay((string) $source, $this->consumeRenderOptions());
    }

    public function onlyName(bool $option = true): self
    {
        $this->onlyName = $option;

        return $this;
    }

    /**
     * Parse a model's text for editing (transform mentions into advanced mentions, normal
     * mentions visually, etc)
     */
    public function parseForEdit(Model $model, string $field = 'entry'): string
    {
        // We have to cast to a string for when the entity was created in the API with a NULL entry
        $text = (string) $model->$field;
        $campaign = isset($this->campaign) ? $this->campaign : null;

        return $this->editorRenderer->render($text, $campaign);
    }

    /**
     * Parse an entity and create the advanced mention helper bubble
     */
    public function advancedMentionHelper(string $name): string
    {
        return $this->editorRenderer->advancedMentionHelper($name);
    }

    public function preloadEntity(Entity $entity): void
    {
        $this->repository->preloadEntity($entity);
    }

    protected function consumeRenderOptions(bool $renderMapPreview = false, bool $isCopying = false): MentionRenderOptions
    {
        $options = new MentionRenderOptions(
            onlyName: $this->onlyName,
            isCopying: $isCopying,
            renderMapPreview: $renderMapPreview,
        );
        $this->onlyName = false;

        return $options;
    }

    protected function renderDisplay(string $text, MentionRenderOptions $options): string
    {
        $campaign = isset($this->campaign) ? $this->campaign : null;

        $text = $this->renderer->render($text, $campaign, $options);
        $text = $this->renderAttributes($text);
        $text = $this->renderTableOfContents($text);
        $text = SpoilerService::render($text);
        // Clean up weird ` chars that break the js
        $text = str_replace('`', '\'', $text);

        return $this->fixGalleryUrls($text);
    }

    protected function renderAttributes(string $text): string
    {
        $this->repository->preloadAttributesFromText($text);

        return (string) preg_replace_callback('`\{attribute:(.*?)\}`i', function (array $matches): string {
            $id = (int) $matches[1];
            $attribute = $this->repository->attribute($id);
            $fallback = str_contains($matches[1], '|') ? Str::after($matches[1], '|') : '';

            if (empty($attribute)) {
                $label = $fallback !== '' ? $fallback : __('crud.history.unknown');

                return '<i class="unknown-mention unknown-attribute">' . $label . '</i>';
            }

            return '<span class="attribute attribute-mention" data-title="' . e($attribute->name)
                . '" data-toggle="tooltip">' . $attribute->mappedValue() . '</span>';
        }, $text);
    }

    /**
     * Replace any table-of-content blocks with a real HTML table of content, adding unique ids to each heading
     * so that links can work.
     */
    protected function renderTableOfContents(string $text): string
    {
        $text = $this->markupFixer->fix($text);

        if (! Str::contains($text, '{table-of-contents}')) {
            return $text;
        }

        $toc = (new TocGenerator)->getHtmlMenu($text);

        return Str::replaceFirst(
            '{table-of-contents}',
            '<div class="toc">' . $toc . "</div>\n",
            $text
        );
    }

    /**
     * The gallery injects images as a thumbnail, instead of the final URL.
     * Meaning that when we switched from images.kanka.io to th.kanka.io,
     * all the gallery images in text were broken.
     */
    protected function fixGalleryUrls(string $text): string
    {
        if (empty(config('thumbor.key'))) {
            return $text;
        }

        return Str::replace(
            'https://images.kanka.io/user/',
            config('thumbor.url'),
            $text
        );
    }
}
