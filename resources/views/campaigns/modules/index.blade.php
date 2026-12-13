@extends('layouts.app', [
    'title' => __('campaigns/categories.tab') . ' - ' . $campaign->name,
    'breadcrumbs' => [
        __('campaigns/categories.tab')
    ],
    'canonical' => true,
    'mainTitle' => false,
    'sidebar' => 'campaign',
    'centered' => true,
])

@section('content')
    @include('ads.top')
    @include('partials.errors')
    <div class="grow flex flex-col gap-5" id="campaign-modules">

        <x-campaigns.page-header
            :title="__('campaigns/categories.tab')"
            learn-more-url="features/campaigns/modules.html"
            :lead="__('campaigns/modules.helpers.tutorial')"
        >
            <x-slot name="actions">
                @can('update', $campaign)
                    @if ($canReset)
                        <a href="#" class="btn2 btn-sm" data-toggle="dialog" data-target="reset-confirm">
                            <x-icon class="fa-regular fa-eraser" />
                            {{ __('crud.actions.reset') }}
                        </a>
                    @endif
                @endcan
            </x-slot>
        </x-campaigns.page-header>

        @includeWhen(config('entities.custom'), 'campaigns.modules._custom')
        @include('campaigns.modules._default')
        @include('campaigns.modules._features')
    </div>
@endsection

@section('modals')
    @parent
    <x-dialog id="rename-dialog" :loading="true"></x-dialog>

    <x-dialog id="reset-confirm" :title="__('campaigns/modules.reset.title')">
        <x-helper>
            <p>{{ __('campaigns/modules.reset.warning') }}</p>
            <p>{{ __('campaigns/modules.reset.default') }}</p>
        </x-helper>

        <div class="grid grid-cols-2 gap-2 w-full">
            <x-buttons.confirm type="ghost" full="true" dismiss="dialog">
                {{ __('crud.cancel') }}
            </x-buttons.confirm>

            <x-form method="DELETE" :action="['modules.reset', $campaign]">
            <x-buttons.confirm type="danger" full="true" outline="true">
                {{ __('crud.actions.confirm') }}
            </x-buttons.confirm>
            </x-form>
        </div>
    </x-dialog>
@endsection

@section('scripts')
    @parent
    @vite('resources/js/campaign.js')
@endsection
