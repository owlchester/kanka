<template>
    <div class="w-full flex items-center justify-center py-2">
        <div :id="desktopAdId"></div>
        <div :id="mobileAdId"></div>
    </div>
</template>

<script setup lang="ts">
import { onMounted, computed } from 'vue'

const props = withDefaults(
    defineProps<{
        idx: number
        variant?: 'grid' | 'table'
    }>(),
    {
        variant: 'grid',
    },
)

const desktopAdId = computed(() => `nitro-${props.variant}-${props.idx}`)
const mobileAdId = computed(() => `nitro-${props.variant}-mobile-${props.idx}`)

const isDemo = new URLSearchParams(window.location.search).has('nitro_demo')

const reportConfig = {
    enabled: true,
    icon: true,
    wording: 'Report Ad',
    position: 'bottom-right',
}

onMounted(() => {
    const nitroAds = (window as any)['nitroAds']
    if (!nitroAds) {
        return
    }

    nitroAds.createAd(desktopAdId.value, {
        sizes: [
            ['728', '90'],
            ['300', '250'],
        ],
        report: reportConfig,
        mediaQuery: '(min-width: 768px)',
        renderVisibleOnly: true,
        refreshVisibleOnly: true,
        demo: isDemo,
    })

    nitroAds.createAd(mobileAdId.value, {
        sizes: [
            ['300', '250'],
            ['320', '100'],
            ['320', '50'],
        ],
        report: reportConfig,
        mediaQuery: '(max-width: 767px)',
        renderVisibleOnly: true,
        refreshVisibleOnly: true,
        demo: isDemo,
    })
})
</script>
