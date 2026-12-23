<div
    class="flex flex-col gap-5 @if ($mode !== 'table') hidden @endif"
    data-relations-pane="table"
    data-table-url="{{ route('entities.relations.index', [$campaign, $entity, 'mode' => 'table', 'partial' => 1]) }}"
    data-table-loaded="{{ $mode === 'table' ? '1' : '0' }}"
>
    @if ($mode === 'table')
        @include('entities.pages.relations._tables')
    @endif
</div>

<div class="@if ($mode === 'table') hidden @endif" data-relations-pane="visual">
    @include('entities.pages.relations._map')
</div>
