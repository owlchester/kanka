<x-ad section="siderail_right" :campaign="isset($campaign) ? $campaign : null">
    <div id="ad-nitro-rail-right"></div>

    <script>
        window['nitroAds'].createAd('ad-nitro-rail-right', {
            "format": "rail",
            "rail": "right",
            "railOffsetTop": 64,
            "railOffsetBottom": 100,
            "railSpacing": 10,
            "railClose": true,
            "railStack": false,
            "sizes": [
                [
                    "160",
                    "600"
                ],
                [
                    "300",
                    "600"
                ],
                [
                    "300",
                    "250"
                ]
            ],
            "refreshVisibleOnly": true,
            "report": {
                "enabled": true,
                "icon": true,
                "wording": "Report Ad",
                "position": "bottom-right"
            },
            "mediaQuery": "(min-width: 1680px)",
            "demo": {{ request()->filled('nitro_demo') ? "true" : "false" }}
        });
    </script>
</x-ad>
