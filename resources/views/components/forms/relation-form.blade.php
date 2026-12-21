@php
    $selected = old('kinship', $relation?->kinship?->value);
    $subtype = old('kinship_subtype', $relation?->kinship_subtype?->value);
    $label = $relation?->relation === $relation?->kinship?->defaultLabel() ? '' : $relation?->relation;
    $search = route('search.entities-with-relations', $campaign);
@endphp
<div class="flex flex-col gap-3 sm:gap-4 wrap-anywhere" data-relation-form='@json($config)'>
    <div @class(['grid gap-3 sm:gap-4', 'sm:grid-cols-2' => !$entity])>
        @unless ($entity)
            <div class="min-w-0">
                <x-forms.foreign key="owner_id" name="owner_id" required :campaign="$campaign" :route="$search"
                    label="entities/relations.form.owner" :selected="$owner" :placeholder="__('crud.placeholders.search')" />
                @error('owner_id') <p class="text-error-content text-sm">{{ $message }}</p> @enderror
            </div>
        @endunless
        <div class="min-w-0">
            <x-forms.foreign key="targets" :name="$relation ? 'target_id' : 'targets[]'" :multiple="!$relation"
                required :campaign="$campaign" :route="$search" :selected="$targets->pluck('name', 'id')->all()"
                :label="$relation ? 'entities/relations.form.target' : 'entities/relations.form.targets'"
                :placeholder="__('crud.placeholders.search')" />
            @error($relation ? 'target_id' : 'targets') <p class="text-error-content text-sm">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="flex flex-wrap items-end gap-3" data-kinship>
        <fieldset class="min-w-0 grow" data-family>
            <legend class="mb-1! border-none! text-xs! font-medium text-base-content! opacity-80">{{ __('entities/relations.form.family') }}</legend>
            <div class="flex flex-wrap gap-1">
                @foreach (['' => ['label' => __('entities/relations.form.custom')]] + $kinships as $value => $option)
                    <label class="cursor-pointer">
                        <input type="radio" class="peer sr-only" name="kinship" value="{{ $value }}" @checked(($selected ?? '') === $value) />
                        <span class="inline-block rounded-full px-2 sm:px-3 py-2 text-xs sm:text-sm bg-base-200 hover:ring-1 peer-checked:bg-primary peer-checked:text-primary-content peer-focus-visible:ring-2 ring-offset-2">
                            {{ $option['label'] }}
                        </span>
                    </label>
                @endforeach
            </div>
            @error('kinship') <p class="text-error-content text-sm">{{ $message }}</p> @enderror
        </fieldset>
        <div class="grow sm:grow-0 sm:min-w-40" data-subtype @if (!$selected) hidden @endif>
            <x-forms.field field="kinship_subtype" :label="__('entities/relations.form.subtype')" id="kinship_subtype">
                <select id="kinship_subtype" name="kinship_subtype" class="w-full">
                    <option value="">{{ __('entities/relations.form.unspecified') }}</option>
                    @foreach ($kinships[$selected]['subtypes'] ?? [] as $key => $text)
                        <option value="{{ $key }}" @selected($key === $subtype)>{{ $text }}</option>
                    @endforeach
                </select>
            </x-forms.field>
        </div>
        @error('kinship_subtype') <p class="w-full text-error-content text-sm">{{ $message }}</p> @enderror
    </div>

    <x-forms.field field="relation" id="relation-label" :label="__('entities/relations.form.label')" :required="!$selected">
        <input id="relation-label" name="relation" type="text" maxlength="191" class="w-full"
            value="{{ old('relation', $label) }}" placeholder="{{ __('entities/relations.placeholders.role') }}" />
        <span class="text-xs text-neutral-content" data-label-hint hidden>{{ __('entities/relations.form.hint') }}</span>
        @error('relation') <p class="text-error-content text-sm">{{ $message }}</p> @enderror
    </x-forms.field>

    @if (!$relation)
        @include('entities.pages.relations.fields.mirrored')
    @endif

    <div class="flex flex-col gap-2 rounded-xl bg-base-200 p-3 sm:p-4 text-sm" aria-live="polite" aria-atomic="true" data-preview></div>
    <template data-direction>
        <div class="flex flex-col gap-0.5">
            <div class="flex flex-wrap items-center gap-2 text-xs font-medium">
                <span data-page></span>
                <span data-badge class="rounded-full px-2 py-0.5 bg-base-100 text-primary"></span>
            </div>
            <div data-sentence></div>
        </div>
    </template>

    @if ($relation?->isMirrored())
        @include('entities.pages.relations.fields.unmirror')
    @endif

    <details @if ($errors->hasAny(['attitude', 'colour', 'visibility_id', 'is_pinned'])) open @endif>
        <summary class="cursor-pointer text-sm font-medium">{{ __('entities/relations.form.options') }}</summary>
        <div class="mt-3 grid gap-4 sm:grid-cols-2">
            <x-forms.field field="attitude" id="relation-attitude" :label="__('entities/relations.fields.attitude')">
                <div class="flex gap-3 items-center">
                    <input type="range" min="-100" max="100" class="min-w-0 grow focus-visible:ring-2" aria-label="{{ __('entities/relations.fields.attitude') }}" />
                    <input type="number" id="relation-attitude" name="attitude" min="-100" max="100" class="w-24" value="{{ old('attitude', $relation?->attitude ?? 0) }}" />
                </div>
            </x-forms.field>
            @include('cruds.fields.visibility_id', ['model' => $relation])
            @include('cruds.fields.colour_picker', ['model' => $relation, 'dropdownParent' => request()->ajax() ? '#primary-dialog' : null])
            @include('cruds.fields.pinned', ['model' => $relation])
        </div>
    </details>
</div>
