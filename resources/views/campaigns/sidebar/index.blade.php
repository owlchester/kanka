<?php /** @var \App\Models\Campaign $campaign */?>
@extends('layouts.app', [
    'title' => __('campaigns.show.tabs.sidebar') . ' - ' . $campaign->name,
    'breadcrumbs' => [
        __('campaigns.show.tabs.sidebar')
    ],
    'mainTitle' => false,
    'sidebar' => 'campaign',
    'centered' => true,
])

@section('content')

    <div class="flex gap-5 flex-col">
        @include('partials.errors')

        @if ($campaign->boosted())
            @can('admin', $campaign)
            <x-box>
                <x-form :action="['campaign-sidebar-v2-save', $campaign]" class="flex flex-col gap-3">
                    <p>{{ __('campaigns/sidebar-v2.legacy_info') }}</p>
                    <input type="hidden" name="action" value="start" />
                    <input type="hidden" name="target" value="default" />
                    <input type="hidden" name="revision" value="{{ $revision }}" />
                    <button class="btn2 btn-primary" type="submit">{{ __('campaigns/sidebar-v2.start') }}</button>
                </x-form>
                @if (!empty($campaign->ui_settings['sidebar_v2']['layouts']))
                    <x-form :action="['campaign-sidebar-v2-save', $campaign]" class="mt-3">
                        <input type="hidden" name="action" value="resume" />
                        <input type="hidden" name="target" value="default" />
                        <input type="hidden" name="revision" value="{{ $revision }}" />
                        <button class="btn2" type="submit">{{ __('campaigns/sidebar-v2.resume') }}</button>
                    </x-form>
                @endif
            </x-box>
            @endcan
        @endif

        <x-campaigns.page-header
            :title="__('campaigns.show.tabs.sidebar')"
            learn-more-url="features/campaigns/sidebar.html"
            :lead="__('campaigns/sidebar.helpers.reordering') . ' ' . __('campaigns/sidebar.helpers.bookmarks', ['position' => '<strong>' . __('bookmarks.fields.position') . '</strong>'])"
        >
            <x-slot name="actions">
                <a href="#" class="btn2 btn-sm" data-toggle="dialog" data-target="reset-confirm">
                    <x-icon class="fa-regular fa-eraser" />
                    {{ __('campaigns/sidebar.actions.reset') }}
                </a>
            </x-slot>
        </x-campaigns.page-header>

        @if (!$campaign->boosted())
            <x-premium-cta-alert :campaign="$campaign" source="sidebar">
                <x-slot name="title">
                    {!! __('campaigns/sidebar.cta.title') !!}
                </x-slot>
                <x-slot name="lead">
                    {!! __('campaigns/sidebar.cta.lead') !!}
                </x-slot>
            </x-premium-cta-alert>
        @endif


        <x-form :action="['campaign-sidebar-save', $campaign]" class="sidebar-setup form-inline form-mobile-inline flex flex-col gap-4">
        <x-box>
            <x-grid type="1/1">
            <ul class="list-none m-0 p-0 flex flex-col gap-2 sidebar-sortable nested-sortable">
            @foreach ($layout as $name => $setup)
                <li class="flex md:items-center flex-wrap @if (isset($setup['fixed'])) fixed-position @endif" id="{{ $name }}">
                    <p class="text-neutral-content text-xs basis-full mb-0 visible md:hidden">({{ $setup['label'] ?? __($setup['label_key']) }})</p>

                    <div class="flex flex-col md:flex-row items-center gap-2">
                        <div class="flex gap-2">
                            <span class="bg-base-300 p-2 w-10 rounded dnd-handle cursor-move flex-none text-center">
                                <x-icon class="inline-block {{ $setup['custom_icon'] ?? $setup['icon'] }}" />
                            </span>
                            <input type="text" class="w-20 lg:w-40" name="{{ $name }}_icon" value="{{ $setup['custom_icon'] ?? null }}" placeholder="{{ $setup['icon'] }}" maxlength="50" data-paste="fontawesome" @disabled(!$campaign->boosted()) />
                        </div>
                        <input type="text" class="w-40 lg:w-80" name="{{ $name }}_label" value="{!! $setup['custom_label'] ?? null !!}" placeholder="{{ $setup['label'] ?? __($setup['label_key'])  }}" maxlength="90" @disabled(!$campaign->boosted()) />
                        <span class="text-neutral-content text-xs hidden md:inline!">( {{ $setup['label'] ?? __($setup['label_key']) }} )</span>
                        <input type="hidden" name="order[{{ $name }}]" value="1" />
                    </div>

                    @if (empty($setup['children']))
                        @continue
                    @endif

                    <input type="hidden" name="order[{{ $name }}_start]" value="1" />
                    <input type="hidden" name="section_{{ $name }}_start" value="1" />
                    <ul class="list-none mt-2 m-0 p-0 pl-4 sidebar-sortable nested-sortable basis-full flex flex-col gap-2">
                        @foreach ($setup['children'] as $childName => $child)
                            <li class="flex md:items-center flex-wrap @if (\Illuminate\Support\Arr::get($child, 'disabled') === true) alert-warning @endif" id="{{ $childName }}">
                                <p class="text-neutral-content text-xs visible md:hidden mb-0 basis-full">({{ $child['label'] ?? __($child['label_key'])}})</p>

                                <div class="flex flex-col md:flex-row items-center gap-2">
                                    <div class="flex gap-2">
                                        <span class="bg-base-300 p-2 w-10 text-center flex-none rounded dnd-handle cursor-move">
                                            <x-icon class="inline-block w-6 {{ $child['custom_icon'] ?? $child['icon'] ?? 'fa-regular fa-question-circle' }}" />
                                        </span>
                                        <input type="text" class="w-20 lg:w-40" name="{{ $childName }}_icon" value="{{ $child['custom_icon'] ?? null }}" placeholder="{{ $child['icon'] ?? null }}" data-paste="fontawesome" maxlength="50" @disabled(!$campaign->boosted()) />
                                    </div>
                                    <input type="text" class="w-40 lg:w-80" name="{{ $childName }}_label" value="{!! $child['custom_label'] ?? null !!}" placeholder="{{ $child['label'] ?? __($child['label_key']) }}" maxlength="90" @disabled(!$campaign->boosted()) />
                                    <span class="hidden md:flex text-neutral-content text-xs">
                                        ( {{ $child['label'] ?? __($child['label_key']) }}
                                        @if (\Illuminate\Support\Arr::get($child, 'disabled') === true)
                                            <i class="fa-regular fa-exclamation-triangle" aria-hidden="true" data-toggle="tooltip" data-title="{{ __('campaigns/categories.errors.permission-disabled') }}"></i>
                                        @endif
                                        )
                                    </span>
                                </div>
                                <input type="hidden" name="order[{{ $childName }}]" value="1" />
                            </li>
                        @endforeach
                    </ul>
                    <input type="hidden" name="order[{{ $name }}_end]" value="1" />
                    <input type="hidden" name="section_{{ $name }}_end" value="1" />
                </li>
            @endforeach
            </ul>
            </x-grid>


        </x-box>
            @if ($campaign->boosted())
                <div class="sticky bottom-4 z-50 flex justify-end">
                    <button type="submit" class="btn2 btn-primary">
                        <x-icon class="save" />
                        {{ __('crud.save') }}
                    </button>
                </div>
            @endif
        </x-form>
    </div>

@endsection

@section('modals')

    <x-form method="DELETE" :action="['campaign-sidebar-reset', $campaign]">
    <x-dialog id="reset-confirm" :title="__('campaigns/sidebar.reset.title')">

        <x-grid type="1/1">
            <x-helper>
                <p>{{ __('campaigns/sidebar.reset.warning') }}</p>
                </x-helper>

            <div class="grid grid-cols-2 gap-2 w-full">
                <x-buttons.confirm type="ghost" full="true" dismiss="dialog">
                    {{ __('crud.cancel') }}
                </x-buttons.confirm>

                    <x-buttons.confirm type="danger" full="true" outline="true">
                        {{ __('crud.actions.confirm') }}
                    </x-buttons.confirm>
            </div>
        </x-grid>
    </x-dialog>
    </x-form>
@endsection

@section('scripts')
    @parent
    @vite('resources/js/campaign.js')
@endsection
