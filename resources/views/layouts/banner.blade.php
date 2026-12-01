{{--@if (auth()->check() && auth()->user()->created_at->isBefore(\Carbon\Carbon::create(2024, 12, 25)))--}}
{{--    <x-tutorial code="banner_s25" type="info" :auth="true">--}}
{{--        <p>--}}
{{--            We thrive on your feedback! Take a moment to fill out our <a href="https://docs.google.com/forms/d/e/1FAIpQLSepB1v1Es2NV-7axGc8vGeyEHrIehvIHTwV-pU5frZMzKQC7w/viewform?usp=dialog" target="_blank" style="text-decoration: underline"><x-icon class="fa-regular fa-external-link" />2025 Satisfaction Survey</a> and help us improve Kanka.--}}
{{--        </p>--}}
{{--    </x-tutorial>--}}
{{--@endif--}}

{{--@if (auth()->check() && auth()->user()->subscriptions()->count() === 0 && \Carbon\Carbon::now()->between(\Carbon\Carbon::create('2024-11-29'), \Carbon\Carbon::create('2024-12-02')))--}}
{{--    <x-tutorial code="bf2024" type="warning">--}}
{{--        <p>--}}
{{--            <a href="{{ route('settings.subscription') }}" class="block text-warning-content">--}}
{{--                {!! __('banners.blackfriday24', ['code' => '<code>BF2024</code>']) !!}--}}
{{--            </a>--}}
{{--        </p>--}}
{{--    </x-tutorial>--}}
{{--@endif--}}

<div @class(['max-w-7xl mx-auto' => isset($centered) && $centered])>

@if (auth()->check() && auth()->user()->isSubscriber() && ! \App\Facades\UserCache::dismissedTutorial('banner_yearly_nudge'))
    @if ($yearlyNudgeOffer = app(\App\Services\Subscription\YearlyNudgeService::class)->user(auth()->user())->cachedOffer())
        <x-tutorial code="banner_yearly_nudge" type="info" class="mx-4 mt-4">
            <p>
                {{ __('subscriptions/yearly-nudge.banner', [
                    'tier' => $yearlyNudgeOffer['tier_name'],
                    'savings' => $yearlyNudgeOffer['currency_symbol'] . \Illuminate\Support\Number::format($yearlyNudgeOffer['savings'], 2),
                ]) }}
                <a href="{{ route('settings.subscription') }}" class="font-bold underline text-link">
                    {{ __('subscriptions/yearly-nudge.action') }}
                </a>
            </p>
        </x-tutorial>
    @endif
@endif
</div>
