<?php

namespace App\Services\Mentions;

use App\Models\Campaign;
use App\Services\MentionsService;
use App\Traits\MentionTrait;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class MentionEditorRenderer
{
    use MentionTrait;

    public function __construct(
        protected MentionRepository $repository,
    ) {}

    public function render(string $text, ?Campaign $campaign = null): string
    {
        if ($text === '') {
            return '';
        }

        $this->repository->preloadFromText($text, $campaign, includeHidden: false);

        if (! auth()->user()->alwaysAdvancedMentions()) {
            $this->repository->preloadAttributesFromText($text);
        }

        $text = $this->replaceMentions($text);

        return $this->replaceAttributes($text);
    }

    public function advancedMentionHelper(string $name): string
    {
        $cleanEntityName = Str::replace(['"', '&amp;'], ['\'', '&'], $name);

        return '<ins class="' . MentionsService::ADVANCED_MENTION_CLASS . '" data-name="'
            . $cleanEntityName . '"></ins>';
    }

    protected function replaceMentions(string $text): string
    {
        return (string) preg_replace_callback(
            self::MENTION_PATTERN,
            function (array $matches): string {
                $data = $this->extractData($matches);

                if ($data['type'] === 'post') {
                    return $this->renderPostForEdit($matches[0], $data);
                }

                return $this->renderEntityForEdit($matches[0], $data);
            },
            $text
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function renderEntityForEdit(string $rawMention, array $data): string
    {
        $hasCustom = Arr::has($data, 'custom');

        // If the user always wants advanced mentions, we force the [] syntax upon them
        if ($hasCustom || auth()->user()->alwaysAdvancedMentions()) {
            $entity = $this->repository->entity($data['id']);
            if (empty($entity) || ($entity->hasChild() && $entity->isMissingChild())) {
                return $rawMention;
            }

            $advancedName = $this->advancedMentionHelper($entity->name);
            if (! Arr::has($data, 'alias')) {
                return Str::replaceLast(']', $advancedName . ']', $rawMention);
            }

            $alias = $this->repository->alias((int) $data['alias']);
            if (empty($alias) || empty($alias->entity)) {
                return Str::replaceLast(']', $advancedName . ']', $rawMention);
            }

            $aliasName = $this->advancedMentionHelper($alias->name);
            $mention = Str::replaceLast(']', $aliasName . ']', $rawMention);
            $replaceId = ':' . $data['id'] . '|';

            return Str::replaceFirst($replaceId, ':' . $data['id'] . $advancedName . '|', $mention);
        }

        if ($data['type'] === 'icon') {
            return $rawMention;
        }

        $entity = $this->repository->entity($data['id']);
        if (empty($entity) || ($entity->hasChild() && $entity->isMissingChild())) {
            $name = __('crud.history.unknown');
            $dataName = $name;
        } else {
            $name = $entity->name;
            $dataName = Str::replace('"', '&quot;', $entity->name);
        }

        return $this->renderEditorAnchor('mention', $name, $dataName, $rawMention);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function renderPostForEdit(string $rawMention, array $data): string
    {
        $post = $this->repository->post($data['id']);
        $hasCustom = Arr::has($data, 'custom');

        if ($hasCustom || auth()->user()->alwaysAdvancedMentions()) {
            if (! $post) {
                return $rawMention;
            }

            $advancedName = $this->advancedMentionHelper($post->name);

            return Str::replaceLast(']', $advancedName . ']', $rawMention);
        }

        if (empty($post) || $post->entity->isMissingChild()) {
            $name = __('crud.history.unknown');
            $dataName = $name;
        } else {
            $name = $post->name;
            $dataName = Str::replace('"', '&quot;', $post->name);
        }

        return $this->renderEditorAnchor('post-mention', $name, $dataName, $rawMention);
    }

    protected function replaceAttributes(string $text): string
    {
        // If the user has advanced mentions always on, don't replace attributes
        if (auth()->user()->alwaysAdvancedMentions()) {
            return $text;
        }

        return (string) preg_replace_callback(
            '`\{attribute:(.*?)\}`i',
            function (array $matches): string {
                if (str_contains($matches[1], '|')) {
                    return $matches[0];
                }

                $attribute = $this->repository->attribute((int) $matches[1]);
                $name = empty($attribute) ? __('crud.history.unknown') : $attribute->name;

                return '<a href="#" class="attribute attribute-mention" data-attribute="' . $matches[0]
                    . '">{' . $name . '}</a>';
            },
            $text
        );
    }

    protected function renderEditorAnchor(string $cssClass, string $name, string $dataName, string $rawMention): string
    {
        return '<a href="#" class="' . $cssClass . '" data-name="' . $dataName . '" data-mention="' . $rawMention
            . '">' . $name . '</a>';
    }
}
