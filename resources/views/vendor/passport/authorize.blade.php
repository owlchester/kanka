@extends('layouts.login', [
    'title' => __('auth.oauth.title'),
])

@php
    $requiresMcpSubscription = collect($scopes)->contains(fn ($scope): bool => $scope->id === 'mcp:use')
        && (! $user instanceof \App\Models\User || ! $user->canUseMcp());
@endphp

@section('content')
    <h1 class="text-2xl leading-tight dark:text-slate-200">
        {{ __('auth.oauth.heading') }}
    </h1>

    <p>{!! __('auth.oauth.request', ['client' => '<strong>' . e($client->name) . '</strong>']) !!}</p>

    @if ($requiresMcpSubscription)
        <div class="rounded border border-orange-400 bg-orange-50 p-4 text-sm text-orange-800 dark:border-orange-500/60 dark:bg-orange-950/40 dark:text-orange-200">
            <p class="font-semibold">
                <x-icon class="fa-regular fa-exclamation-triangle" />
                {{ __('auth.oauth.mcp_subscription_required') }}
            </p>
            <p class="mt-1">
                {{ __('auth.oauth.mcp_subscription_description') }}
            </p>
        </div>
    @endif

    <!-- Scope List -->
    @if (count($scopes) > 0)
        <div class="scopes">
            <p><strong>{{ __('auth.oauth.scopes_intro') }}</strong></p>

            <ul>
                @foreach ($scopes as $scope)
                    <li>{{ $scope->description }}</li>
                @endforeach
            </ul>
        </div>
    @else
        <p class="text-orange-500 dark:text-orange-300">
            <x-icon class="fa-regular fa-exclamation-triangle" />
            {{ __('auth.oauth.full_access') }}
        </p>
    @endif

    @if (! empty($client->redirect_uris))
        <div class="text-sm text-slate-600 dark:text-slate-400">
            <p class="font-semibold">{{ __('auth.oauth.redirect_uris') }}</p>
            <ul class="list-disc pl-5 mt-1 space-y-1 break-all">
                @foreach ($client->redirect_uris as $redirectUri)
                    <li><code>{{ $redirectUri }}</code></li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex flex-col md:grid grid-cols-2 gap-4">
        @if ($requiresMcpSubscription)
            <a href="{{ route('settings.subscription') }}" class="w-full rounded border border-blue-500 text-blue-500 uppercase px-6 py-2 text-center transition-all bg-white hover:shadow-xs hover:bg-blue-500 hover:text-white dark:bg-slate-800">
                {{ __('auth.oauth.upgrade') }}
            </a>
        @else
            <!-- Authorize Button -->
            <form method="post" action="{{ route('passport.authorizations.approve') }}">
                @csrf

                <input type="hidden" name="state" value="{{ $request->state }}">
                <input type="hidden" name="client_id" value="{{ $client->id }}">
                <input type="hidden" name="auth_token" value="{{ $authToken }}">
                <button type="submit" class="w-full rounded border border-blue-500 text-blue-500 uppercase px-6 py-2 transition-all bg-white hover:shadow-xs hover:bg-blue-500 hover:text-white dark:bg-slate-800">
                    <x-icon class="check" />
                    {{ __('auth.oauth.authorize') }}
                </button>
            </form>
        @endif

        <!-- Cancel Button -->
        <form method="post" action="{{ route('passport.authorizations.deny') }}">
            @csrf
            @method('DELETE')

            <input type="hidden" name="state" value="{{ $request->state }}">
            <input type="hidden" name="client_id" value="{{ $client->id }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button class="w-full rounded border border-red-500 text-red-500 uppercase px-6 py-2 transition-all bg-white hover:shadow-xs hover:bg-red-500 hover:text-white dark:bg-slate-800">
                <x-icon class="fa-regular fa-ban" />
                {{ __('auth.oauth.deny') }}
            </button>
        </form>
    </div>

    <hr class="border-gray-800 dark:border-gray-700" />
    <p class="text-sm">{!! __('auth.oauth.unsure', [
        'email' => '<a class="text-blue-500 hover:text-blue-800 transition-all duration-150" href="mailto:' . e(config('app.email')) . '">' . e(config('app.email')) . '</a>',
        'discord' => '<a href="https://kanka.io/go/discord" class="text-blue-500 hover:text-blue-800 transition-all duration-150">Discord</a>',
    ]) !!}</p>

@endsection
