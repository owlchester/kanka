@php
    if ($model->child) {
        $model = $model->child;
    }
    if (empty($model->entity)) {
        return;
    }
    $stacked = !isset($flat) && method_exists($model, 'children') && !isset($isParent) ? min(2, $model->children_count) : null;
    $dataAttributes = [];
    if ($model->is_private) {
        $dataAttributes[] = 'private';
    }
    $statusKey = $model->entity->statusKey();
    $statusClass = '';
    if ($statusKey !== null) {
        $dataAttributes[] = $statusKey;
        $statusClass = $model->entity->entityType->code . '-' . $statusKey;
    }
    $thumb = Avatar::for($model->entity)->campaignDefault()->size(192, 144)->thumbnail();
    $icon = $model->entity->entityType?->icon() ?: 'fa-regular fa-cube';
@endphp
@if ($stacked > 0)
    <div class="stack inline-grid items-center align-items-end w-[47%] xs:w-[25%] sm:w-48 " data-stack="{{ $stacked }}">
        <div class="entity overflow-hidden rounded shadow-xs hover:shadow-md aspect-square w-full flex flex-col bg-box {{ $statusClass }}" title="{{ $model->name }}" @foreach ($dataAttributes as $att) data-{{ $att }}="true" @endforeach data-entity="{{ $model->entity->id }}" data-entity-type="{{ $model->entity->entityType->code }}" @if (!empty($model->entity->type)) data-type="{{ \Illuminate\Support\Str::slug($model->entity->type) }}" @endif>
            <a href="{{ route($route, [$campaign, 'parent_id' => $model->id]) }}"
               class="avatar grow relative overflow-hidden text-center {{ $thumb ? 'block cover-background' : 'flex items-center justify-center bg-base-200 text-base-content/40' }}"
               @if ($thumb) style="background-image: url('{{ $thumb }}')" @endif>
                @if (! $thumb)
                    <x-icon class="{{ $icon }} text-5xl" />
                @endif

                @if ($model->is_private)
                    <div class="bubble-private absolute left-1.5 top-1.5 shadow-xs flex justify-center align-items-center items-center aspect-square rounded-full w-6 h-6 bg-box text-xs opacity-80 text-base-content">
                        <x-icon class="fa-regular fa-lock" :title="__('crud.is_private')" />
                    </div>
                @endif
            </a>
            <div class="flex items-center" data-toggle="tooltip-ajax"  data-id="{{ $model->entity->id }}" data-url="{{ route('entities.tooltip', [$campaign, $model->entity->id]) }}">
                <a href="{{ route('entities.show', [$campaign, $model->entity]) }}" class="block text-center relative truncate h-12 px-2 py-4 grow text-link">
                    {!! $model->name !!}
                </a>
                @if ($model instanceof \App\Models\Map && $model->explorable())
                        <a href="{{ route('entities.map', [$campaign, $model->entity]) }}" class="block text-center h-12 p-4 text-link" target="_blank" title="{{ __('maps.actions.explore') }}">
                        <x-icon class="fa-regular fa-map" />
                        <span class="sr-only">{{ __('maps.actions.explore') }}</span>
                    </a>
                @elseif ($model instanceof \App\Models\Whiteboard)
                    <a href="{{ route('whiteboards.draw', [$campaign, $model]) }}" class="block text-center h-12 p-4 text-link" target="_blank" title="{{ __('whiteboards.actions.draw') }}">
                        <x-icon class="fa-regular fa-chalkboard" />
                        <span class="sr-only">{{ __('whiteboards.actions.draw') }}</span>
                    </a>
                @endif
            </div>
        </div>
        @for ($s = 0; $s < $stacked; $s++)
            <div class="entity entity-stack bg-base-300 w-full overflow-hidden rounded aspect-square flex flex-col shadow-xs" title="{{ __('datagrids.tooltips.nested') }}" data-stack="{{ $s }}">
                <div class="block grow"></div>
                <div class="block h-12 p-4 bg-box"></div>
            </div>
        @endfor
    </div>
@else
    <div class="entity overflow-hidden rounded shadow-xs hover:shadow-md w-[47%] xs:w-[25%] sm:w-48 aspect-square flex flex-col bg-box @if (isset($isParent)) shadow-lg stacking-parent font-bold @endif {{ $statusClass }}" title="{{ $model->name }}" @foreach ($dataAttributes as $att) data-{{ $att }}="true" @endforeach data-entity="{{ $model->entity->id }}" data-entity-type="{{ $model->entity->entityType->code }}" @if (!empty($model->entity->type)) data-type="{{ \Illuminate\Support\Str::slug($model->entity->type) }}" @endif>
        <a href="{{ route('entities.show', [$campaign, $model->entity]) }}"
           class="avatar grow relative {{ $thumb ? 'block cover-background' : 'flex items-center justify-center bg-base-200 text-base-content/40' }}"
           @if ($thumb) style="background-image: url('{{ $thumb }}')" @endif>
            @if (! $thumb)
                <x-icon class="{{ $icon }} text-5xl" />
            @endif
            @if ($model->is_private)
                <div class="bubble-private absolute left-1.5 top-1.5 shadow-xs flex justify-center align-items-center items-center aspect-square rounded-full w-6 h-6 text-xs bg-box opacity-80 text-base-content">
                    <x-icon class="fa-regular fa-lock" :title="__('crud.is_private')" />
                </div>
            @endif
        </a>
        <div class="flex items-center" data-toggle="tooltip-ajax"  data-id="{{ $model->entity->id }}" data-url="{{ route('entities.tooltip', [$campaign, $model->entity->id]) }}">
            <a href="{{ route('entities.show', [$campaign, $model->entity]) }}" class="block text-center relative truncate h-12 px-2 py-4 grow text-link" >
                {!! $model->name !!}
            </a>
            @if ($model instanceof \App\Models\Map && $model->explorable())
                <a href="{{ route('entities.map', [$campaign, $model->entity]) }}" class="block text-center h-12 p-4 text-link" target="_blank" title="{{ __('maps.actions.explore') }}">
                    <x-icon class="fa-regular fa-map" />
                    <span class="sr-only">{{ __('maps.actions.explore') }}</span>
                </a>
            @elseif ($model instanceof \App\Models\Whiteboard)
                <a href="{{ route('whiteboards.draw', [$campaign, $model]) }}" class="block text-center h-12 p-4 text-link" target="_blank" title="{{ __('whiteboards.actions.draw') }}">
                    <x-icon class="fa-regular fa-chalkboard" />
                    <span class="sr-only">{{ __('whiteboards.actions.draw') }}</span>
                </a>
            @endif
        </div>
    </div>
@endif
