<template>
    <header class="@container relative z-20 shrink-0 rounded-t-xl bg-base-100" @keydown.esc="escape">
        <div class="flex flex-wrap items-center gap-0.5 px-1 py-2 @xs:gap-1 @xs:px-2 @lg:flex-nowrap @lg:px-4">
            <button
                type="button"
                class="flex min-w-0 cursor-pointer items-center gap-2 rounded-lg p-1.5 text-sm hover:bg-base-200"
                :aria-label="`${trans.participants} (${participants.length})`"
                :title="participants.map(item => item.name).join(', ') || trans.participants"
                @click="emit('participants')"
            >
                <span v-if="participants.length" class="hidden shrink-0 -space-x-2 @lg:flex" aria-hidden="true">
                    <template v-for="item in participants.slice(0, 4)" :key="item.id">
                        <img v-if="item.avatar" :src="item.avatar" alt="" class="size-7 rounded-full object-cover ring-2 ring-base-100">
                        <span v-else class="grid size-7 place-items-center rounded-full bg-base-300 text-xs font-semibold uppercase ring-2 ring-base-100">{{ item.name.slice(0, 1) }}</span>
                    </template>
                </span>
                <span :class="{ '@lg:hidden': participants.length }"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
                <span class="truncate font-medium">{{ participants.length }} <span class="hidden @3xl:inline">{{ trans.participants }}</span></span>
            </button>
            <span
                v-if="online.length"
                class="flex shrink-0 items-center gap-1.5 text-xs text-base-content/70"
                :title="`${trans.online_now}: ${online.map(item => item.name).join(', ')}`"
            >
                <span class="size-2 rounded-full bg-success"></span>
                <span class="hidden @3xl:inline">{{ trans.online_count.replace(':count', online.length) }}</span>
            </span>
            <div class="min-w-0 grow @lg:hidden"></div>
            <div class="order-last min-w-0 basis-full flex-col items-center @lg:order-none @lg:grow @lg:basis-0" :class="!immersive && (!scenes.length || searching) ? 'hidden @lg:flex' : 'flex'">
                <div v-if="immersive" class="max-w-full truncate px-2 font-semibold">{{ title }}</div>
                <button v-if="scenes.length && !searching" type="button" class="flex min-h-7 max-w-full cursor-pointer items-center gap-2 rounded-lg px-2 text-xs font-medium text-base-content/75 hover:bg-base-200 hover:text-base-content"
                    :title="trans.scenes" :aria-label="currentScene ? `${trans.scenes}: ${currentScene.message}` : trans.scenes" :aria-expanded="menu === 'scenes'" @click="toggle('scenes', $event)">
                    <i class="fa-solid fa-list-ul" aria-hidden="true"></i>
                    <span class="truncate">{{ currentScene?.message || trans.scenes }}</span>
                    <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                </button>
                <div v-if="menu === 'scenes'" class="absolute top-full left-1/2 w-96 max-w-[95%] -translate-x-1/2 overflow-y-auto rounded-xl bg-base-100 p-1.5 shadow-xl ring-1 ring-base-content/10 max-h-[min(40dvh,24rem)]">
                    <div class="px-3 py-2 text-xs font-semibold text-base-content/70">{{ trans.scenes }}</div>
                    <button v-for="(scene, i) in scenes" :key="scene.id" type="button" :class="row" :disabled="busy"
                        :aria-current="currentScene?.id === scene.id" @click="close(); emit('scene', scene.id)">
                        <span class="text-xs tabular-nums text-base-content/60">{{ String(i + 1).padStart(2, '0') }}</span>
                        <span class="min-w-0 grow wrap-anywhere">{{ scene.message }}</span>
                        <span v-if="scene.in_game_date" class="max-w-1/3 truncate text-xs text-base-content/70">{{ scene.in_game_date }}</span>
                    </button>
                </div>
            </div>
            <i v-if="realtimeError" class="fa-solid fa-triangle-exclamation text-warning-content" :title="trans.realtime_unavailable" :aria-label="trans.realtime_unavailable" role="status"></i>
            <button ref="filterButton" type="button" :class="iconButton" :title="trans.filter_loaded" :aria-label="trans.filter_loaded" :aria-expanded="searching" @click="toggleSearch">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            </button>
            <div class="relative">
                <button type="button" class="flex h-9 cursor-pointer items-center gap-2 rounded-lg bg-base-200 px-2.5 text-sm font-medium hover:bg-base-300"
                    :title="trans.view_style" :aria-label="`${trans.view_style}: ${currentStyle.label}`" :aria-expanded="menu === 'style'" @click="toggle('style', $event)">
                    <i :class="currentStyle.icon" aria-hidden="true"></i>
                    <span class="hidden @sm:inline">{{ currentStyle.label }}</span>
                    <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                </button>
                <div v-if="menu === 'style'" :class="popover">
                    <button v-for="mode in styles" :key="mode.id" type="button" :class="row" :aria-pressed="styleMode === mode.id" @click="styleMode = mode.id; close()">
                        <i :class="mode.icon" class="w-4 text-center" aria-hidden="true"></i>
                        {{ mode.label }}
                        <i v-if="mode.id === styleMode" class="fa-solid fa-check ml-auto text-primary" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <button type="button" :class="[iconButton, reading && 'bg-primary/10 text-primary']" :aria-pressed="reading"
                :title="reading ? trans.exit_reading : trans.reading" :aria-label="reading ? trans.exit_reading : trans.reading" @click="reading = !reading">
                <i class="fa-solid fa-book-open" aria-hidden="true"></i>
            </button>
            <button ref="expandButton" type="button" :class="iconButton" :title="immersive ? trans.exit_immersive : trans.immersive"
                :aria-label="immersive ? trans.exit_immersive : trans.immersive" @click="immersive = !immersive">
                <i class="fa-solid" :class="immersive ? 'fa-compress' : 'fa-expand'" aria-hidden="true"></i>
            </button>
            <div class="relative">
                <button type="button" :class="iconButton" :title="trans.options" :aria-label="trans.options" :aria-expanded="menu === 'more'" @click="toggle('more', $event)">
                    <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                </button>
                <div v-if="menu === 'more'" :class="popover">
                    <a v-if="exportUrl" :class="row" :href="`${exportUrl}?style=${styleMode}`" target="_blank" rel="noopener" @click="close">
                        <i class="fa-solid fa-print" aria-hidden="true"></i> {{ trans.export_transcript }}
                    </a>
                    <button type="button" :class="row" :disabled="busy" @click="close(); emit('refresh')">
                        <i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i> {{ trans.refresh }}
                    </button>
                </div>
            </div>
        </div>
        <div v-if="searching" class="flex items-center gap-2 px-3 pb-2">
            <input ref="search" v-model="query" type="search" class="min-w-0 grow rounded-lg text-sm" :aria-label="trans.filter_loaded" :placeholder="trans.filter_loaded">
            <button type="button" :class="iconButton" :aria-label="trans.close" @click="toggleSearch"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </div>
    </header>
</template>

<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue'

const props = defineProps({
    title: String,
    participants: Array,
    online: Array,
    realtimeError: Boolean,
    scenes: Array,
    currentScene: Object,
    busy: Boolean,
    exportUrl: String,
    trans: Object,
})
const emit = defineEmits(['refresh', 'participants', 'scene'])
const immersive = defineModel('immersive', { type: Boolean })
const reading = defineModel('reading', { type: Boolean })
const styleMode = defineModel('styleMode', { type: String })
const query = defineModel('query', { type: String })
const styles = [
    { id: 'chat', icon: 'fa-solid fa-comments', label: props.trans.style_chat },
    { id: 'letter', icon: 'fa-solid fa-envelope-open-text', label: props.trans.style_letter },
    { id: 'script', icon: 'fa-solid fa-scroll', label: props.trans.style_script },
]
const currentStyle = computed(() => styles.find(mode => mode.id === styleMode.value) ?? styles[0])
const iconButton = 'grid size-9 shrink-0 cursor-pointer place-items-center rounded-lg hover:bg-base-200'
const popover = 'absolute right-0 top-full mt-1 min-w-40 w-max max-w-[65vw] rounded-xl bg-base-100 p-1.5 shadow-xl ring-1 ring-base-content/10'
const row = 'flex w-full cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm hover:bg-base-200 focus-visible:bg-base-200 aria-current:bg-primary/10 disabled:opacity-60'
const expandButton = ref(null)
const filterButton = ref(null)
const search = ref(null)
const searching = ref(false)
const menu = ref('')
let trigger

function toggle(name, event) {
    trigger = event.currentTarget
    menu.value = menu.value === name ? '' : name
}

function close() {
    menu.value = ''
    trigger?.focus({ preventScroll: true })
}

async function toggleSearch() {
    searching.value = !searching.value
    if (!searching.value) query.value = ''
    await nextTick()
    const target = searching.value ? search : filterButton
    target.value?.focus({ preventScroll: true })
}

function escape(event) {
    if (menu.value) close()
    else if (searching.value) toggleSearch()
    else return
    event.stopPropagation()
    event.preventDefault()
}

function dismiss(event) {
    if (menu.value && !trigger?.parentElement.contains(event.target)) menu.value = ''
}
onMounted(() => {
    document.addEventListener('pointerdown', dismiss)
    document.addEventListener('focusin', dismiss)
})
onUnmounted(() => {
    document.removeEventListener('pointerdown', dismiss)
    document.removeEventListener('focusin', dismiss)
})
defineExpose({ focusExpand: () => expandButton.value?.focus({ preventScroll: true }) })
</script>
