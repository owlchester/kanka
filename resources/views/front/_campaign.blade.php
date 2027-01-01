<?php /** @var \App\Models\Campaign $campaign */?>
<article class="group relative flex flex-col overflow-hidden rounded-2xl ring-1 ring-indigo-950/10 shadow-sm transition-shadow hover:shadow-md">
    <div class="relative aspect-2/1 overflow-hidden bg-indigo-50">
        <img src="{{ $campaign->image ? $campaign->thumbnail(640, 320) : 'https://th.kanka.io/zzKcBpijSBvm4rPWdzRpI82pTNQ=/320x240/smart/src/app/backgrounds/mountain-background-medium.jpg' }}"
             alt="" loading="lazy" class="size-full object-cover motion-safe:transition-transform motion-safe:group-hover:scale-105">
        @if ($campaign->is_prioritised)
            <span class="absolute top-3 left-3 bg-purple text-white text-xs font-semibold px-2 py-1 rounded">
                {{ __('campaigns/applications.setup.prioritised') }}
            </span>
        @endif
    </div>
    <div class="flex min-w-0 flex-col gap-2 px-5 pt-4 pb-5">
        <h3 class="text-xl leading-tight wrap-anywhere">
            <a href="{{ route('dashboard', $campaign) }}" class="after:absolute after:inset-0 group-hover:underline">{{ $campaign->name }}</a>
        </h3>
        <div class="flex flex-wrap gap-x-4 gap-y-2 text-sm text-slate-600">
            <span title="{{ __('campaigns.fields.entity_count') }}">
                <x-icon class="fa-solid fa-pencil" />
                <span class="sr-only">{{ __('campaigns.fields.entity_count') }}</span>
                {{ \Illuminate\Support\Number::format($campaign->visible_entity_count) }}
            </span>
            <span title="{{ __('campaigns.fields.followers') }}">
                <x-icon class="fa-regular fa-eye" />
                <span class="sr-only">{{ __('campaigns.fields.followers') }}</span>
                {{ \Illuminate\Support\Number::format($campaign->follower()) }}
            </span>
            @if ($campaign->locale)
                <span title="{{ __('languages.codes.' . $campaign->locale) }}">
                    <x-icon class="fa-solid fa-language" />
                    {{ $campaign->locale }}
                </span>
            @endif
            @if ($campaign->systems->isNotEmpty())
                <span class="wrap-anywhere" title="{{ __('campaigns.fields.system') }}">
                    <x-icon class="fa-solid fa-gear" />
                    {{ $campaign->getSystems() }}
                </span>
            @endif
            @if ($campaign->spotlight)
                <a class="relative text-indigo-700 hover:underline" href="{{ $campaign->spotlight->url }}">{{ __('campaigns/achievements.spotlight.active.cta') }}</a>
            @endif
        </div>
    </div>
</article>
