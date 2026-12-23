<template>
    <div :class="containerClass">
        <span
            aria-hidden="true"
            class="pointer-events-none select-none absolute inset-0 flex items-center justify-center text-xs uppercase tracking-widest text-neutral-content/70"
        >
            {{ label }}
        </span>
        <div class="relative z-10 flex items-center justify-center">
            <div :id="desktopAdId"></div>
            <div :id="mobileAdId"></div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { onMounted, computed } from 'vue'

const props = withDefaults(
    defineProps<{
        idx: number
        variant?: 'grid' | 'table'
        label?: string
    }>(),
    {
        variant: 'grid',
        label: 'Advertisement',
    },
)

const containerClass = computed(() =>
    props.variant === 'grid'
        ? 'relative overflow-hidden rounded border border-dashed border-base-300 bg-base-100/60 flex items-center justify-center w-full min-h-[116px] sm:w-[396px] lg:w-[404px] sm:min-h-[250px]'
        : 'relative overflow-hidden rounded border border-dashed border-base-300 bg-base-100/60 flex items-center justify-center w-full min-h-[106px] py-2',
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

    const desktopSizes: [string, string][] =
        props.variant === 'grid'
            ? [['300', '250']]
            : [
                  ['728', '90'],
                  ['300', '250'],
              ]

    nitroAds.createAd(desktopAdId.value, {
        sizes: desktopSizes,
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
