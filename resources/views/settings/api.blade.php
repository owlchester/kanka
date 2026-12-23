@extends('layouts.app', [
    'title' => __('settings.api.title'),
    'breadcrumbs' => false,
    'sidebar' => 'settings',
    'centered' => true,
])

@section('content')
    @include('partials.errors')

    <x-hero>
        <x-slot name="title">{{ __('settings.api.title') }}</x-slot>
        <x-slot name="subtitle">{{ __('settings.api.helper') }}</x-slot>
        <x-slot name="link">
            <a href="{{ route('larecipe.index') }}" class="text-link">
                <x-icon class="link" />
                {{ __('front.features.api.link') }}
            </a>
        </x-slot>
    </x-hero>

    <div class="flex flex-col gap-6">
        @if (session('new_token'))
            <x-box class="border border-primary/40">
                <p class="font-semibold mb-2">{{ __('settings/api.new.title') }}</p>
                <div class="bg-base-200 rounded-lg p-3">
                    <span class="cursor-pointer text-link break-all font-mono text-sm" data-clipboard="{{ session('new_token') }}" data-toast="{{ __('settings/api.new.copy') }}" data-toggle="tooltip" data-title="Click to copy to the clipboard">
                        {{ session('new_token') }}
                        <x-icon class="copy" />
                    </span>
                </div>
            </x-box>
        @endif

        <x-box>
            <div class="flex justify-between items-center gap-2 mb-6">
                <h2 class="text-2xl font-light">
                    {{ __('settings/api.tokens.title') }}
                </h2>
                <a href="{{ route('settings.api.create') }}" class="btn2 btn-primary btn-outline btn-sm"
                    data-toggle="dialog" data-url="{{ route('settings.api.create') }}">
                    <x-icon class="fa-regular fa-plus" />
                    <span class="hidden lg:inline">{{ __('settings/api.tokens.new') }}</span>
                </a>
            </div>

            @if ($tokens->isEmpty())
                <p class="text-base-content/70">
                    {{ __('settings/api.tokens.empty') }}
                </p>
            @else
                <div class="table-responsive">
                    <table class="table table-default table-borderless table-hover">
                        <thead>
                            <tr>
                                <th>{{ __('crud.fields.name') }}</th>
                                <th class="text-right">{{ __('crud.actions.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tokens as $token)
                                <tr>
                                    <td class="align-middle">
                                        {{ $token['name'] }}
                                    </td>
                                    <td class="align-middle text-right">
                                        <x-buttons.confirm-delete :route="route('settings.api.revoke', ['token' => $token['id']])" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($tokens->hasPages())
                <div class="mt-4">
                    {!! $tokens->links() !!}
                </div>
            @endif
        </x-box>

        @if ($mcpConnections->isNotEmpty())
            <x-box>
                <h2 class="text-2xl font-light mb-2">{{ __('settings/api.mcp.title') }}</h2>
                <p class="text-base-content/70 mb-4">{{ __('settings/api.mcp.description') }} {!! __('settings/api.mcp.more', ['mcp' => '<a href="' . route('mcp.help') . '" class="link text-link">' . __('footer.mcp') . '</a>']) !!}</p>
                <div class="table-responsive">
                    <table class="table table-default table-borderless table-hover">
                        <thead>
                            <tr>
                                <th>{{ __('crud.fields.name') }}</th>
                                <th>{{ __('settings/api.fields.scopes') }}</th>
                                <th class="text-right">{{ __('crud.actions.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mcpConnections as $connection)
                                <tr>
                                    <td class="align-middle">
                                        {{ $connection->client->name }}
                                        <span class="badge badge-info ms-2">{{ __('settings/api.mcp.badge') }}</span>
                                    </td>
                                    <td class="align-middle">{{ implode(', ', $connection->scopes ?? []) }}</td>
                                    <td class="align-middle text-right">
                                        <x-buttons.confirm-delete :route="route('settings.api.revoke', ['token' => $connection->id])" confirm="settings/api.revoke-confirm" delete="settings/api.revoke" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-box>
        @endif

        @if ($applications->isNotEmpty())
            <x-box>
                <x-slot name="title">{{ __('settings/api.applications.title') }}</x-slot>

                <div class="table-responsive">
                    <table class="table table-default table-borderless table-hover">
                        <thead>
                            <tr>
                                <th>{{ __('crud.fields.name') }}</th>
                                <th>{{ __('settings/api.fields.scopes') }}</th>
                                <th class="text-right">{{ __('crud.actions.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($applications as $application)
                                <tr>
                                    <td class="align-middle">
                                        {{ $application->client['name'] }}
                                    </td>
                                    <td class="align-middle">
                                        {{ implode(', ', $application['scopes']) }}
                                    </td>
                                    <td class="align-middle text-right">
                                        <x-buttons.confirm-delete :route="route('settings.api.revoke', ['token' => $application['id']])" confirm="settings/api.revoke-confirm" delete="settings/api.revoke" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-box>
        @endif

        @if (request()->has('clients'))
            <x-box>
                <div class="flex justify-between items-center gap-2 mb-6">
                    <h2 class="text-2xl font-light">
                        {{ __('settings/api.clients.title') }}
                    </h2>

                    <a href="{{ route('settings.client.create') }}" class="btn2 btn-primary btn-outline btn-sm"
                        data-toggle="dialog" data-url="{{ route('settings.client.create') }}">
                        <x-icon class="fa-regular fa-plus" />
                        <span class="hidden lg:inline">{{ __('settings/api.clients.new') }}</span>
                    </a>
                </div>

                @if ($clients->isEmpty())
                    <p class="text-base-content/70">{{ __('settings/api.clients.empty') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-default table-borderless table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('settings/api.fields.client') }}</th>
                                    <th>{{ __('crud.fields.name') }}</th>
                                    <th>{{ __('settings/api.fields.secret') }}</th>
                                    <th class="text-right">{{ __('crud.actions.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($clients as $client)
                                    <tr>
                                        <td class="align-middle">
                                            {{ $client['id'] }}
                                        </td>
                                        <td class="align-middle">
                                            {{ $client['name'] }}
                                        </td>
                                        <td class="align-middle">
                                            <code>******</code>
                                        </td>
                                        <td class="align-middle text-right">
                                            <div class="inline-flex items-center gap-2">
                                                <a href="{{ route('settings.client.edit', ['client' => $client['id']]) }}" class="btn2 btn-primary btn-outline btn-sm"
                                                    data-toggle="dialog" data-url="{{ route('settings.client.edit', ['client' => $client['id']]) }}">
                                                    <x-icon class="fa-regular fa-pencil" />
                                                    <span class="hidden lg:inline">{{ __('crud.edit') }}</span>
                                                </a>
                                                <x-buttons.confirm-delete :route="route('settings.client.revoke', ['client' => $client['id']])" />
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($clients->hasPages())
                    <div class="mt-4">
                        {!! $clients->links() !!}
                    </div>
                @endif
            </x-box>
        @endif
    </div>
@endsection
