<?php

namespace App\Services\Entity;

use App\Datagrids\Filters\DatagridFilter;
use App\Models\Entity;
use App\Services\Caches\SuggestionCache;
use App\Traits\CampaignAware;
use App\Traits\EntityTypeAware;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class ListingFilterService
{
    use CampaignAware;
    use EntityTypeAware;

    public function __construct(protected SuggestionCache $suggestions) {}

    public function configuration(array $values): array
    {
        $module = DatagridFilter::forType($this->entityType)->campaign($this->campaign);
        $module->build();
        $values['families'] ??= $values['family_id'] ?? null;
        $values['races'] ??= $values['race_id'] ?? null;
        // Campaign-wide suggestions can include values from private entries.
        $suggest = auth()->user()?->can('admin', $this->campaign) ?? false;
        $fields = $lookups = [];
        foreach ($module->filters() as $definition) {
            $field = is_array($definition) ? $definition : $this->field($definition, $suggest);
            $key = $field['field'];
            $gate = match ($key) {
                'location_id', 'locations' => 'locations',
                'character_id', 'member_id' => 'characters',
                'families', 'organisations', 'races', 'tags' => $key,
                default => null,
            };
            if ($gate && ! $this->campaign->enabled($gate) && ! isset($values[$key]) && ! isset($values[$key . '_option'])) {
                continue;
            }
            if (isset($field['route'])) {
                $field['type'] = 'lookup';
                $field['multiple'] = $field['multiple'] ?? $key === 'tags';
                $field['operators'] = $this->operators($key, $field);
                $ids = array_filter(Arr::wrap($values[$key] ?? []), 'is_numeric');
                if ($ids) {
                    $lookups[$key] = [
                        'ids' => $ids,
                        'type' => $field['model'] === Entity::class ? null : (new $field['model'])->entityTypeId(),
                    ];
                }
            }
            $field['common'] = in_array($key, $module::COMMON, true);
            $field['group'] = match (true) {
                in_array($key, ['template', 'is_private', 'archived'], true) => __('filters.groups.visibility'),
                Str::startsWith($key, 'has_') || $key === 'attribute_name' => __('filters.groups.content'),
                isset($field['route']) => __('filters.groups.links'),
                default => __('filters.groups.details'),
            };
            unset($field['model'], $field['withChildren']);
            $fields[$key] = $field;
        }

        $common = [];
        foreach ($module::COMMON as $key) {
            if (isset($fields[$key])) {
                $common[$key] = $fields[$key];
            }
        }

        return [
            'fields' => array_values($common + $fields),
            'labels' => $this->labels($lookups),
            'i18n' => [
                'title' => __('datagrids.actions.filters'),
                'any' => __('crud.filters.options.any'),
                'match' => __('filters.match'),
                'archived' => __('filters.archived'),
                'yes' => __('general.yes'),
                'no' => __('general.no'),
                'more' => __('filters.more'),
                'find' => __('filters.find'),
                'search' => __('crud.placeholders.search'),
                'clear' => __('datagrids.filters.clear'),
                'remove' => __('crud.remove'),
                'close' => __('crud.actions.close'),
                'bookmark' => __('filters.actions.bookmark'),
                'copy' => __('crud.filters.copy_to_clipboard'),
                'copied' => __('filters.alerts.copy'),
                'copyFailed' => __('filters.alerts.copy_failed'),
                'help' => __('helpers.filters.title'),
                'empty' => __('search.no_results'),
                'updating' => __('filters.updating'),
                'resultsSingle' => __('filters.results_single'),
                'resultsPlural' => __('filters.results_plural'),
                'resultsEmpty' => __('search.no_results'),
                'noStatus' => __('No status'),
                'deleted' => __('Deleted status — edit this filter'),
                'warning' => __('A selected status was deleted. Edit the filters to restore this list; no entries are shown until the filter is repaired.'),
            ],
        ];
    }

    private function field(string $key, bool $suggest): array
    {
        $field = match ($key) {
            'attributes' => [
                'field' => 'attribute_name', 'label' => __('entities/attributes.filters.name'),
                'secondary' => 'attribute_value', 'secondaryLabel' => __('entities/attributes.filters.value'),
                'requiresPrimary' => true, 'secondaryHint' => __('filters.property_hint'),
            ],
            'connections' => [
                'field' => 'connection_target', 'label' => __('entities/relations.filters.name'),
                'model' => Entity::class, 'route' => route('search.entities-with-relations', $this->campaign),
                'secondary' => 'connection_name', 'secondaryLabel' => __('filters.relation'),
            ],
            'date_range' => [
                'field' => 'date_start', 'type' => 'date', 'label' => __('filters.date'),
                'primaryLabel' => __('filters.from'),
                'secondary' => 'date_end', 'secondaryLabel' => __('filters.to'),
                'hint' => __('filters.date_hint'),
            ],
            'date' => ['type' => 'date'],
            'status_id' => ['type' => 'status', 'label' => __('entities.status')],
            'archived' => ['type' => 'archived', 'label' => __('crud.fields.archived')],
            default => [],
        };
        if ($suggest) {
            $items = match ($key) {
                'type' => $this->suggestions->entityTypes($this->campaign, $this->entityType),
                'sex' => $this->suggestions->characterGenders($this->campaign),
                'pronouns' => $this->suggestions->characterPronouns($this->campaign),
                'element_role' => $this->suggestions->questRoles($this->campaign),
                default => [],
            };
            if ($items) {
                $field['suggestions'] = $items;
            }
        }
        $shared = in_array($key, ['name', 'type', 'template', 'is_private'], true) || Str::startsWith($key, 'has_');
        $field['label'] ??= __($shared ? 'crud.fields.' . $key : $this->entityType->pluralCode() . '.fields.' . $key);
        $field['type'] ??= $key === 'template' || Str::startsWith($key, ['is_', 'has_']) ? 'boolean' : 'text';

        return $field + ['field' => $key];
    }

    private function operators(string $key, array $field): array
    {
        $keys = match (true) {
            $key === 'connection_target' => [],
            $key === 'creators' => ['all' => 'include_all', 'exclude' => 'exclude_any', 'none' => 'none'],
            $field['multiple'] => ['any' => 'include_any', 'all' => 'include_all', 'exclude' => 'exclude_any', 'exclude_all' => 'exclude_all', 'none' => 'none', 'not_empty' => 'not_empty'],
            default => ['include' => 'include', 'exclude' => 'exclude', 'none' => 'none'],
        };
        if ($field['multiple'] && ! empty($field['withChildren'])) {
            $keys['children'] = 'children';
        }

        return array_map(fn ($label) => __('crud.filters.options.' . $label), $keys);
    }

    private function labels(array $lookups): array
    {
        if (empty($lookups)) {
            return [];
        }

        // Some dropdowns return entity IDs, others return IDs on the module's child table.
        $rows = Entity::query()->where('entities.campaign_id', $this->campaign->id)
            ->where(function (Builder $query) use ($lookups) {
                foreach ($lookups as $lookup) {
                    if ($lookup['type'] === null) {
                        $query->orWhereIn('entities.id', $lookup['ids']);
                    } else {
                        $query->orWhere(fn ($sub) => $sub->where('entities.type_id', $lookup['type'])
                            ->whereIn('entities.entity_id', $lookup['ids']));
                    }
                }
            })->get(['entities.id', 'entities.name', 'entities.entity_id', 'entities.type_id']);

        $labels = [];
        foreach ($lookups as $key => $lookup) {
            $labels[$key] = $lookup['type'] === null
                ? $rows->whereIn('id', $lookup['ids'])->pluck('name', 'id')
                : $rows->where('type_id', $lookup['type'])->pluck('name', 'entity_id');
        }

        return $labels;
    }
}
