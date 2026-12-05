<x-ad section="leaderboard" :campaign="isset($campaign) ? $campaign : null">
    <div id="ad-nitro-leaderboard"></div>

    <script>
        window['nitroAds'].createAd('ad-nitro-leaderboard', {
            "sizes": [
                [
                    "728",
                    "90"
                ],
                [
                    "970",
                    "90"
                ],
                [
                    "970",
                    "250"
                ]
            ],
            "report": {
                "enabled": true,
                "icon": true,
                "wording": "Report Ad",
                "position": "bottom-right"
            },
            "mediaQuery": "(min-width: 768px)",
            "refreshVisibleOnly": true,
            "demo": {{ request()->filled('nitro_demo') ? "true" : "false" }}
        });
    </script>

    <div id="ad-nitro-top-mobile"></div>
    <script>
        window['nitroAds'].createAd('ad-nitro-top-mobile', {
            "sizes": [
                [
                    "320",
                    "50"
                ],
                [
                    "320",
                    "100"
                ]
            ],
            "report": {
                "enabled": true,
                "icon": true,
                "wording": "Report Ad",
                "position": "top-right"
            },
            "mediaQuery": "(max-width: 767px)",
            "refreshVisibleOnly": true,
            "demo": {{ request()->filled('nitro_demo') ? "true" : "false" }}
        });
    </script>

    @php
        $prompts = __('misc.ads.prompts');
        $prompt = is_array($prompts) && count($prompts) > 0
            ? $prompts[array_rand($prompts)]
            : __('misc.ads.remove_v5', [
                'amount' => auth()->check() && auth()->user()->currency() === 'brl' ? 20 : 5,
                'currency' => auth()->check() ? auth()->user()->currencySymbol() : '$',
                'premium' => __('concept.premium-campaigns'),
            ]);
    @endphp
    <p class="mt-1.5 mb-4 text-center text-xs text-neutral-content">
        {{ $prompt }}
        <a href="{{ route('settings.subscription') }}" class="text-link">
            {{ __('misc.ads.member') }}
        </a>
    </p>
</x-ad>
