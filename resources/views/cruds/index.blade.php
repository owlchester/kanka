@extends('layouts.app', [
    'title' => $titleKey ?? __('entities.' . $langKey),
    'seoTitle' => ($titleKey ?? __('entities.' . $langKey)) . ' - ' . $campaign->name,

    'breadcrumbs' => false,
    'canonical' => true,
    'bodyClass' => 'kanka-' . $name,
])

@section('entity-header')
    <div class="flex gap-2 items-center mb-5 justify-between">
        <h1 class="text-2xl category-title truncate">{!! $titleKey ?? __('entities.' . $langKey) !!}</h1>
        <div class="flex flex-wrap gap-2 justify-end">
            @if (isset($entityType))
                @includeIf('entities.index.actions.' . $entityType->code)
                @includeWhen(isset($model) && auth()->check() && auth()->user()->can('create', [$entityType, $campaign]), 'cruds.lists._create')
            @else
                @includeWhen(isset($route) && $route === 'relations', 'entities.index.actions.connection')
                @includeWhen(isset($model) && auth()->check() && auth()->user()->can('create', [$model, $campaign]), 'cruds.lists._create')
            @endif
        </div>
    </div>
@endsection

@section('content')
    @include('partials.errors')

    @include('ads.top')

    <div class="flex flex-col gap-5">
    @if (auth()->guest())
        @include('cruds.clear-filters')
    @else
        @if (isset($route))
            <div class="flex flex-stretch gap-2 items-center">
                @includeWhen(isset($filter) && $filter !== false, 'cruds.datagrids.filters.datagrid-filter', ['route' => $route . '.index', $campaign])
            </div>
        @endif
    @endif

    @include('cruds._table')
    </div>
@endsection

@section('modals')
    @parent
    @includeWhen(auth()->check(), 'cruds.datagrids.bulks.modals')
    @includeWhen(auth()->check(), 'layouts.datagrid.delete-forms', ['models' => \App\Facades\Datagrid::deleteForms(), 'params' => []])
@endsection

@section('og')
    <meta property="og:description" content="{{ __('seo.entity-list', ['module' => ($titleKey ?? __('entities.' . $langKey)), 'campaign' => $campaign->name]) }}" />
@endsection
