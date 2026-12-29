<div
    class="flex gap-1 items-start"
    id="entities-explorer"
    data-loading="{{ __('datagrids.loading') }}"
    data-mode="{{ $mode }}"
    data-api="{{ route('entities.index-api', $apiParams) }}"
    data-module="{{ $title }}"
    @if ($filterConfig)
        data-filters="{{ json_encode($filterConfig) }}"
    @endif
></div>

@section('scripts')
    @parent
    @vite(['resources/js/entities/explore.js'])
@endsection
