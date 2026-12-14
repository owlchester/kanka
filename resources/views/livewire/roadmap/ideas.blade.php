<?php /** @var \App\Models\Feature $idea **/ ?>
<div>
    <div class="flex items-center mb-5 gap-2">
        <input type="text" wire:model.live.debounce.200ms="search" class="block-input grow" placeholder="Name of an idea">
    </div>

    @if ($activeChampion?->feature)
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-purple/10 px-4 py-3 text-sm">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-gem text-purple" aria-hidden="true"></i>
                <span>{{ __('roadmap.champion.current_banner') }}</span>
                <button
                    type="button"
                    wire:click="open({{ $activeChampion->feature_id }})"
                    class="font-semibold underline hover:opacity-80 cursor-pointer"
                >
                    {{ $activeChampion->feature->name }}
                </button>
            </div>
            <button
                type="button"
                wire:click="unchampionActive"
                class="rounded-full bg-purple/15 px-3 py-1 text-xs font-medium hover:bg-purple/25 cursor-pointer"
            >
                {{ __('roadmap.champion.remove') }}
            </button>
        </div>
    @endif

    <div class="flex flex-col gap-5">
        @php
            $user = auth()->user();
            $activeFeatureId = $activeChampion?->feature_id;
            $activeFeatureName = $activeChampion?->feature?->name;
        @endphp
        @foreach ($ideas as $idea)
            @php
                $isChampioned = (bool) $idea->userChampion;
                $championCount = (int) ($idea->champions_count ?? 0);
                $canToggleChampion = $user && ($isChampioned ? $user->can('unchampion', $idea) : $user->can('champion', $idea));
                $needsSwitchConfirm = ! $isChampioned && $activeFeatureId && $activeFeatureId !== $idea->id;
            @endphp
            <div class="rounded-2xl overflow-hidden flex" wire:key="idea-block-{{ $idea->id }}">
                <div class="flex-none w-40 py-5 bg-purple text-white flex flex-col items-center justify-center gap-3">
                    <div class="flex gap-2 align-center items-center justify-center text-md">
                        <div class="flex gap-2 align-center items-center justify-center flex-col text-center">
                            <div wire:click="upvote({{ $idea->id }})" class="hover:text-red-300 cursor-pointer">
                                @if ($user && $idea->uservote)
                                    <i class="fa-solid fa-heart text-red-300" aria-hidden="true"></i>
                                @else
                                    <i class="fa-regular fa-heart" aria-hidden="true"></i>
                                @endif
                                {{ \Illuminate\Support\Number::format($idea->upvote_count) }}
                            </div>

                            @if ($authNoticeFeatureId === $idea->id)
                                @if ($authNoticeType === 'guest')
                                    <a href="{{ route('login') }}" class="link-light">Log in to upvote</a>
                                @elseif ($authNoticeType === 'unsubbed')
                                    <a href="{{ route('settings.subscription') }}" class="link-light">Subscribe to upvote</a>
                                @endif
                            @endif
                        </div>
                    </div>

                    <div class="inline-flex items-center">
                        @if ($canToggleChampion)
                            <button
                                type="button"
                                wire:click="toggleChampion({{ $idea->id }})"
                                @if ($needsSwitchConfirm)
                                    wire:confirm="{{ __('roadmap.champion.confirm_switch', ['feature' => $activeFeatureName]) }}"
                                @endif
                                title="{{ $isChampioned ? __('roadmap.champion.remove_tooltip') : __('roadmap.champion.tooltip') }}"
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium transition cursor-pointer {{ $isChampioned ? 'bg-amber-400/20 text-amber-300 ring-1 ring-amber-300/60 hover:bg-amber-400/30' : 'bg-white/10 text-white/80 hover:bg-white/20 hover:text-white' }}"
                            >
                                <i class="{{ $isChampioned ? 'fa-solid' : 'fa-regular' }} fa-gem" aria-hidden="true"></i>
                                <span>{{ $isChampioned ? __('roadmap.champion.active') : __('roadmap.champion.action') }}</span>
                                @if ($championCount > 0)
                                    <span>{{ \Illuminate\Support\Number::format($championCount) }}</span>
                                @endif
                            </button>
                        @elseif ($championCount > 0)
                            <span
                                title="{{ trans_choice('roadmap.champion.count', $championCount, ['count' => $championCount]) }}"
                                class="inline-flex items-center gap-1.5 rounded-full bg-amber-400/20 px-2.5 py-1 text-xs font-medium text-amber-200"
                            >
                                <i class="fa-solid fa-gem" aria-hidden="true"></i>
                                <span>{{ \Illuminate\Support\Number::format($championCount) }}</span>
                            </span>
                        @endif
                    </div>
                </div>
                <div class="bg-gray-200 p-5 grow flex flex-col gap-5 cursor-pointer hover:bg-light transition-all duration-300" wire:click="open({{ $idea->id }})">
                    <h2 class="text-md">{{ $idea->name }}</h2>
                    {!! $idea->cleanDescription() !!}
                </div>
            </div>
        @endforeach

        {{ $ideas->links('livewire.front-pagination', data: ['scrollTo' => '#ideas']) }}
    </div>
</div>
