<?php /** @var \App\Models\User $user */?>
@extends('layouts.front', [
    'title' => __('users/profile.title', ['name' => $user->displayName()]),
    'skipPerf' => true,
    'ogImage' => $user->hasAvatar(),
])

@section('og')
    @if (!empty($user->profile['bio']))<meta property="og:description" content="{{ $user->profile['bio'] }}" />@endif
    <meta property="og:url" content="{{ route('users.profile', $user) }}" />
    @if ($user->hasAvatar())
        <meta property="og:image" content="{{ $user->getAvatarUrl(200)  }}" />
        <meta property="og:image:type" content="image/png" />
        <meta property="og:image:width" content="200" />
        <meta property="og:image:height" content="200" />
    @endif
@endsection

@section('content')
    @php
        $discord = $user->discord();
        $owner = auth()->id() === $user->id && !Identity::isImpersonating();
    @endphp
    <main id="profile" class="mx-auto max-w-6xl px-4 pb-14 flex flex-col gap-8 text-dark">
        <header class="rounded-3xl overflow-hidden shadow-sm ring-1 ring-indigo-950/10">
            <div class="bg-linear-to-r from-indigo-950 to-indigo-900 text-white p-6 md:px-10 md:py-8">
                <div class="flex flex-col gap-4 max-w-3xl">
                    <div class="flex flex-wrap items-center gap-4">
                        @if ($user->hasAvatar())
                            <img src="{{ $user->getAvatarUrl(200) }}" alt="" class="rounded-full size-20 object-cover ring-4 ring-white/20" />
                        @else
                            <span aria-hidden="true" class="grid place-items-center rounded-full size-20 bg-indigo-100 text-indigo-950 ring-4 ring-white/20 text-4xl font-bold">{{ mb_strtoupper(mb_substr($user->displayName(), 0, 1)) }}</span>
                        @endif
                        <div class="min-w-0 flex-1 basis-44">
                            <h1 class="text-3xl md:text-4xl leading-tight wrap-anywhere">{{ $user->displayName() }}</h1>
                            @if (!empty($user->profile['pronouns']))
                                <span class="text-indigo-200 wrap-anywhere">{{ $user->profile['pronouns'] }}</span>
                            @endif
                        </div>
                    </div>
                    @if ($user->isBanned())
                        <p class="font-semibold text-amber-200">{{ __('users/profile.fields.banned') }}</p>
                    @endif
                    @if (!empty($user->profile['bio']))
                        <p class="text-base text-indigo-50 leading-relaxed whitespace-pre-line wrap-anywhere">{{ $user->profile['bio'] }}</p>
                    @endif
                    @if ($plugins || $discord || !empty($user->profile['link']))
                        <div class="flex items-center gap-4 flex-wrap text-sm">
                            @if ($plugins)
                                <a class="inline-flex items-center gap-2 rounded-full bg-white text-indigo-950 px-4 py-2 hover:bg-indigo-100 transition-colors" href="{{ rtrim(config('marketplace.url'), '/') . '/profiles/' . $user->id }}">
                                    <x-icon class="fa-solid fa-puzzle-piece" />
                                    <span class="font-semibold">{{ __('footer.plugins') }}</span>
                                    <span class="text-xs font-bold bg-indigo-100 rounded-full px-2">{{ $plugins }}</span>
                                </a>
                            @endif
                            @if (!empty($user->profile['link']))
                                <x-profile.social-link :link="$user->profile['link']" />
                            @endif
                            @if ($discord)
                                <span class="inline-flex items-center gap-2 wrap-anywhere">
                                    <x-icon class="fa-brands fa-discord" />
                                    {{ $discord->settings['username'] }}
                                </span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-3 px-6 md:px-10 py-5 text-sm">
                @if ($user->created_at)
                    <span class="inline-flex items-center gap-2">
                        <x-icon class="fa-regular fa-calendar" />
                        {{ __('users/profile.fields.member_since', ['date' => $user->created_at->isoFormat('LL')]) }}
                    </span>
                @endif
                <span class="inline-flex items-center gap-2" title="{{ __('users/profile.helpers.entities_created') }}">
                    <x-icon class="fa-solid fa-feather" />
                    {{ __('users/profile.fields.entities_created', ['count' => $entries, 'help' => '']) }}
                </span>
                @include('users._badges')
                @if ($owner)
                    <a href="{{ route('settings.profile') }}" class="inline-flex items-center gap-2 md:ml-auto font-semibold text-indigo-700 hover:underline">
                        <x-icon class="fa-solid fa-pencil" />
                        {{ __('settings.profile.actions.update_profile') }}
                    </a>
                @endif
            </div>
        </header>

        @if ($activity && $activity['active'])
            @include('users._activity')
        @endif

        @if ($campaigns->total())
            <section class="flex flex-col gap-5" id="worlds">
                <h2 class="text-2xl leading-tight flex items-center gap-3">
                    {{ __('users/profile.fields.public_campaigns') }}
                    <span class="rounded-full px-2.5 py-0.5 bg-indigo-50 text-indigo-700 text-sm">{{ $campaigns->total() }}</span>
                </h2>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @each('front._campaign', $campaigns, 'campaign')
                </div>
                {{ $campaigns->fragment('worlds')->links() }}
            </section>
        @endif
    </main>
@endsection
