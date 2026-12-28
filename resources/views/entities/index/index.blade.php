@extends('layouts.app', [
    'title' => $title,
    'skipTitle' => true,
    'seoTitle' => $title . ' - ' . $campaign->name,
    'breadcrumbs' => false,
    'canonical' => true,
    'bodyClass' => 'kanka-' . $entityType->code,
])

@section('content')
    @include('partials.errors')
    @unless ($filterConfig)
        <x-entities.status-filter-warning :filters="$filterService->filters()" />
    @endunless

    @include('ads.top')

    @include('entities.index.explore')
@endsection

@section('modals')
    @parent
    @includeWhen(auth()->check(), 'cruds.datagrids.bulks.modals')
@endsection


@section('og')
    <meta property="og:description" content="{{ __('seo.entity-list', ['module' => $entityType->plural(), 'campaign' => $campaign->name]) }}" />
@endsection

