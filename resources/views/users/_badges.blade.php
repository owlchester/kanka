@if ($user->isElemental() || $user->isWyvern() || $user->isOwlbear())
    <a href="{{ Domain::toFront('hall-of-fame') }}" class="inline-flex items-center gap-1.5 font-semibold hover:underline">
        <img src="{{ asset('images/tiers/' . strtolower($user->pledge) . '-128.png') }}" alt="" class="size-7" />
        {{ $user->pledge }}
    </a>
@endif
@if ($user->subscribed('kanka'))
    <span>{{ __('users/profile.fields.subscriber_since', ['date' => $user->subscription('kanka')->created_at->isoFormat('LL')]) }}</span>
@endif
@if ($user->hasRole('admin'))
    <a href="{{ Domain::toFront('about') }}" class="inline-flex items-center gap-1.5 font-semibold hover:underline">
        <svg class="size-6" aria-hidden="true"><use href="/images/svgs/sprites.svg#kanka-logo"></use></svg>
        {{ __('users/profile.fields.team') }}
    </a>
@endif
@if ($user->isWordsmith())
    <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 bg-amber-100 text-amber-900" title="{{ __('users/profile.achievements.wordsmith') }}">
        <x-icon class="fa-solid fa-feather-pointed" />
        {{ __('users/profile.fields.wordsmith') }}
    </span>
@endif
