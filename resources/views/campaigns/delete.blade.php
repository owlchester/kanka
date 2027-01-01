@extends('layouts.app', [
    'title' => __('campaigns/delete.title') . ' - ' . $campaign->name,
    'breadcrumbs' => [
        __('campaigns.show.tabs.deletion')
    ],
    'canonical' => true,
    'mainTitle' => false,
    'sidebar' => 'campaign',
    'centered' => true,
])

@section('content')
    <div class="flex gap-5 flex-col">
        @include('ads.top')
        @include('partials.errors')


        <x-campaigns.page-header
            :title="__('campaigns/delete.title')"
        >
            <x-slot name="lead">
                {!! __('campaigns/delete.helper', [
        'backup' => '<a href="' . route('campaign.export', $campaign) . '" class="text-link">'. __('campaigns/delete.backup'). ' </a>'
    ]) !!}
            </x-slot>
        </x-campaigns.page-header>

        <x-box>
            @cannot('delete', $campaign)
                <p class="mb-2">{{ __('campaigns/delete.issue', ['campaign' => $campaign->name]) }}</p>

                <a href="{{ route('campaign_users.index', $campaign) }}" class="text-link">
                    <x-icon class="fa-solid fa-circle-xmark" />
                    {{ __('campaigns/delete.members', ['campaign' => $campaign->name]) }}

                </a>
            @else
                <x-form method="DELETE" :action="['campaigns.destroy', $campaign]">
                    <x-grid type="1/1">
                        <p class="">
                            {!! __('campaigns/delete.confirm', [
                                'campaign' => '<strong>' . $campaign->name . '</strong>',
                                'code' => '<code>delete</code>'
                            ]) !!}
                        </p>

                        <div class="required field flex gap-2 flex-wrap">
                            <input type="text" name="delete" value="{{ old('delete', config('app.debug') ? 'delete' : null) }}" autofocus maxlength="10" required id="campaign-delete-form" class="w-full" />
                        </div>


                        <x-buttons.confirm type="danger" full="true">
                            <x-icon class="trash" />
                            {!! __('campaigns/delete.confirm-button', [
                                'name' => $campaign->name]) !!}
                        </x-buttons.confirm>

                    </x-grid>
                </x-form>
            @endcannot
        </x-box>
    </div>
@endsection

@section('modals')

@endsection
