<?php /** @var \App\Models\Entity $entity
 */?>
@extends('layouts.' . (request()->ajax() ? 'ajax' : 'app'), [
    'title' =>  __('entries/tabs.relations') . " - {$entity->name} - {$campaign->name}",
    'breadcrumbs' => false,
    'canonical' => true,
    'mainTitle' => false,
    'bodyClass' => 'entity-relations'
])


@section('entity-header-actions')
    <div class="header-buttons flex flex-wrap gap-2 items-center justify-end">
        <x-learn-more url="features/connections.html" />
        <div
            class="inline-flex items-center rounded-xl bg-base-200 p-0.5 gap-0.5"
            role="group"
            data-relations-switcher
            data-page-url="{{ route('entities.relations.index', [$campaign, $entity]) }}"
            data-active-mode="{{ $mode }}"
        >
            <button
                type="button"
                data-mode="table"
                aria-pressed="{{ $mode === 'table' ? 'true' : 'false' }}"
                class="inline-flex items-center gap-1.5 rounded-lg px-3 h-8 text-sm cursor-pointer transition-colors {{ $mode === 'table' ? 'bg-base-100 text-base-content shadow-xs font-medium' : 'text-neutral-content hover:text-base-content' }}"
                title="{{ __('entities/relations.actions.mode-table') }}"
            >
                <x-icon class="fa-regular fa-list-ul" />
                <span class="hidden sm:inline">{{ __('entities/relations.modes.table') }}</span>
            </button>
            <button
                type="button"
                data-mode="map"
                aria-pressed="{{ $mode === 'map' ? 'true' : 'false' }}"
                class="inline-flex items-center gap-1.5 rounded-lg px-3 h-8 text-sm cursor-pointer transition-colors {{ $mode === 'map' ? 'bg-base-100 text-base-content shadow-xs font-medium' : 'text-neutral-content hover:text-base-content' }}"
                title="{{ __('entities/relations.actions.mode-map') }}"
            >
                <x-icon class="fa-regular fa-circle-nodes" />
                <span class="hidden sm:inline">{{ __('entities/relations.modes.web') }}</span>
            </button>
            @if ($supportsKinship)
                <button
                    type="button"
                    data-mode="kinship"
                    aria-pressed="{{ $mode === 'kinship' ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-1.5 rounded-lg px-3 h-8 text-sm cursor-pointer transition-colors {{ $mode === 'kinship' ? 'bg-base-100 text-base-content shadow-xs font-medium' : 'text-neutral-content hover:text-base-content' }}"
                    title="{{ __('entities/relations.modes.kinship') }}"
                >
                    <x-icon class="fa-regular fa-sitemap" />
                    <span class="hidden sm:inline">{{ __('entities/relations.modes.kinship') }}</span>
                </button>
            @endif
        </div>
        @include('entities.pages.relations._buttons')
        @include('entities.headers.actions', ['edit' => false])
    </div>
@endsection



@section('content')

    @include('entities.pages.subpage', [
        'active' => 'relations',
        'view' => 'entities.pages.relations.render',
        'entity' => $entity,
    ])
@endsection
