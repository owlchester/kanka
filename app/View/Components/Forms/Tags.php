<?php

namespace App\View\Components\Forms;

use App\Enums\EntityTypeCode;
use App\Models\Bookmark;
use App\Models\Campaign;
use App\Models\CampaignDashboardWidget;
use App\Models\Entity;
use App\Models\Post;
use App\Models\Tag;
use App\Models\Webhook;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Tags extends Component
{
    public string $id;

    public ?string $label;

    public ?string $dropdownParent;

    public mixed $tags;

    /**
     * Create a new component instance.
     */
    public function __construct(
        public Campaign $campaign,
        ?string $id = null,
        ?string $label = null,
        ?string $dropdownParent = null,
        public bool $allowNew = false,
        public bool $allowClear = false,
        public bool $enableAuto = false,
        public mixed $model = null,
        public ?string $helper = null,
        public mixed $options = [],
    ) {
        $this->id = $id ?? 'tags_' . uniqid();
        $this->label = $label ?? __('entities.tags');
        $this->dropdownParent = $dropdownParent ?? '#app';
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        if (
            $this->allowNew && ! auth()->user()->can('create', [
                $this->campaign->getEntityTypes()->firstWhere('id', EntityTypeCode::Tag->id()),
                $this->campaign,
            ])
        ) {
            $this->allowNew = false;
        }
        $this->prepareOptions();

        return view('components.forms.tags')
            ->with('campaign', $this->campaign)
            ->with('tags', $this->tags);
    }

    protected function prepareOptions(): void
    {
        $this->tags = [];
        if (! empty($this->model) && $this->model instanceof Entity) {
            /** @var Tag $tag */
            foreach ($this->model->tags()->with('entity')->get() as $tag) {
                if ($tag->entity) {
                    $this->tags[$tag->id] = $tag;
                }
            }
        } elseif (! empty($this->model) && ! empty($this->model->entity) && ! $this->model instanceof Post) {
            /** @var Tag $tag */
            foreach ($this->model->entity->tags()->with('entity')->get() as $tag) {
                if ($tag->entity) {
                    $this->tags[$tag->id] = $tag;
                }
            }
        } elseif (! empty($this->model) && ($this->model instanceof CampaignDashboardWidget || $this->model instanceof Post || $this->model instanceof Bookmark || $this->model instanceof Webhook)) {
            /** @var Tag $tag */
            foreach ($this->model->tags()->with('entity')->get() as $tag) {
                $this->tags[$tag->id] = $tag;
            }
        } elseif (! empty($this->options) && is_array($this->options)) {
            $tagIds = array_values(array_unique(array_filter(
                $this->options,
                fn (mixed $tagId): bool => ! empty($tagId) && is_numeric($tagId),
            )));
            if ($tagIds !== []) {
                $tagsById = Tag::whereIn('id', $tagIds)->with('entity')->get()->keyBy('id');
                foreach ($tagIds as $tagId) {
                    $tag = $tagsById->get((int) $tagId);
                    if ($tag && $tag->entity) {
                        $this->tags[$tag->id] = $tag;
                    }
                }
            }
        } elseif (empty($this->model) && $this->enableAuto) {
            $tags = Tag::autoApplied()->with('entity')->get();
            /** @var Tag $tag */
            foreach ($tags as $tag) {
                if ($tag && $tag->entity) {
                    $this->tags[$tag->id] = $tag;
                }
            }
        }
    }
}
