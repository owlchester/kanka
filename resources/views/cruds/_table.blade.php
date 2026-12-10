<?php /** @var \Illuminate\Pagination\LengthAwarePaginator $models */?>
@if (isset($entityType) && $models->isEmpty() && !$filterService->hasFilters())
    <x-lists.empty-state :entityType="$entityType" :campaign="$campaign" />
@else
<div id="datagrid-parent" class="table-responsive">
    @include('layouts.datagrid._table', ['rows' => $models])
</div>
@include('ads.inline')

@includeWhen($models->hasPages() && !$models->onFirstPage() && auth()->check(), 'cruds.helpers.pagination', ['action' => 'index'])
@includeWhen(isset($datagridActions) && auth()->check() && $filteredCount > 0, 'cruds.datagrids.bulks.actions')

@if ($unfilteredCount != $filteredCount)
    <x-helper>
        <p>
            {{ __('crud.filters.filtered', ['count' => $filteredCount, 'total' => $unfilteredCount, 'entity' => __('entities.' . $name)]) }}
        </p>
    </x-helper>
@endif

@endif
