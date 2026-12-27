<template>
    <li
        :data-row="row.key"
        class="relative flex items-center rounded-lg text-sm min-h-11 md:min-h-9 hover:bg-base-200"
        :class="[
            selected && 'bg-primary/10 text-primary',
            dragging && 'opacity-40',
            drop === 'inside' && 'ring-2 ring-inset ring-primary bg-primary/10',
        ]"
        :style="{ paddingInlineStart: Math.min(row.depth || 0, 5) + 'rem' }"
    >
        <span
            v-if="drop === 'before' || drop === 'after'"
            class="absolute inset-x-0 z-10 h-0.5 bg-primary rounded-full pointer-events-none"
            :class="drop === 'before' ? 'top-0' : 'bottom-0'"
        />
        <button
            v-if="movable && !filtered"
            type="button"
            class="shrink-0 w-10 md:w-6 self-stretch touch-none cursor-grab active:cursor-grabbing text-neutral-content rounded-lg hover:bg-base-300/50"
            :aria-label="i18n.legend_move + ' ' + name"
            @pointerdown="controls.begin($event, row.key)"
            @pointermove="controls.track"
            @pointerup="controls.finish($event, openActions)"
            @pointercancel="controls.cancel"
            @lostpointercapture="controls.cancel"
            @click="$event.detail === 0 && openActions()"
        >
            <i class="fa-solid fa-grip-vertical text-xs" aria-hidden="true" />
        </button>
        <button
            type="button"
            class="flex items-center gap-2 min-w-0 grow px-1.5 py-1 text-left cursor-pointer self-stretch rounded-lg"
            :class="{
                'font-semibold': folder,
                'text-neutral-content': !shown && !folder && row.kind !== 'base',
            }"
            :aria-expanded="folder ? row.expanded : undefined"
            :aria-pressed="layer ? shown : undefined"
            :aria-current="selected ? 'true' : undefined"
            @click="$emit('activate', row)"
        >
            <template v-if="folder">
                <i class="fa-regular text-xs w-3 text-center shrink-0" :class="row.expanded ? 'fa-chevron-down' : 'fa-chevron-right'" aria-hidden="true" />
                <i class="fa-regular fa-folder shrink-0" :style="{ color: row.item.colour }" aria-hidden="true" />
            </template>
            <template v-else-if="layer">
                <i v-if="row.kind === 'base'" class="shrink-0" :class="shown ? 'fa-solid fa-circle-dot text-primary' : 'fa-regular fa-circle'" aria-hidden="true" />
                <img v-if="row.item.thumbnail || row.item.image" :src="row.item.thumbnail || row.item.image" alt="" class="size-9 rounded-lg object-cover shrink-0" draggable="false" />
            </template>
            <img v-else-if="iconUrl" :src="iconUrl" alt="" class="size-4 rounded object-cover shrink-0" draggable="false" />
            <i v-else :class="pinIcon" class="w-4 text-center shrink-0" :style="{ color: row.item.colour }" aria-hidden="true" />
            <span class="grow min-w-0">
                <span class="block truncate" :title="name">{{ name }}</span>
                <span v-if="row.kind === 'overlay'" class="block text-xs text-neutral-content">
                    {{ shown ? i18n.legend_visible : i18n.legend_hidden }}
                    <template v-if="zoom"> · {{ zoom }}</template>
                </span>
            </span>
            <span v-if="folder" class="font-normal text-xs text-neutral-content tabular-nums">{{ row.count }}</span>
        </button>
        <button
            v-if="row.kind === 'overlay' || (row.kind === 'group' && !editing)"
            v-tippy="visibilityLabel"
            type="button"
            :class="iconButton"
            :aria-label="visibilityLabel + ' ' + name"
            @click="$emit('visibility', row)"
        >
            <i class="fa-regular" :class="shown ? 'fa-eye' : 'fa-eye-slash'" aria-hidden="true" />
        </button>
        <button
            v-if="canEdit && !editing && row.kind === 'overlay'"
            v-tippy="i18n.layer.position_on_map"
            type="button"
            :class="iconButton"
            :aria-label="i18n.layer.position_on_map + ' ' + name"
            @click="$emit('position', row.item)"
        >
            <i class="fa-regular fa-up-down-left-right" aria-hidden="true" />
        </button>
        <template v-if="canEdit && row.siblings && (editing ? movable : row.kind !== 'pin')">
            <button
                ref="trigger"
                v-tippy="popover"
                type="button"
                :class="[iconButton, expanded && 'bg-base-200 text-base-content']"
                :aria-label="i18n.legend_actions + ' ' + name"
                :aria-expanded="expanded"
                :aria-controls="expanded ? 'legend-actions-' + row.key : undefined"
            >
                <i class="fa-solid fa-ellipsis" aria-hidden="true" />
            </button>
            <div hidden>
                <div
                    :id="'legend-actions-' + row.key"
                    ref="actions"
                    role="group"
                    tabindex="-1"
                    :aria-label="i18n.legend_actions + ' ' + name"
                    class="flex flex-col gap-1 min-w-40 max-w-[min(18rem,80vw)] max-h-[min(20rem,42dvh)] overflow-y-auto overscroll-contain"
                    @keydown.esc.stop.prevent="close"
                    @keydown.tab="leaveMenu"
                >
                    <slot v-if="expanded" :close="close" :choosing="choosing" :choose="choose" />
                </div>
            </div>
        </template>
    </li>
</template>

<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import { formatZoomBadge } from '../../maps/layerZoom.js'
import { SHAPE_ICON_BY_ID, svgIconDataUrl } from '../../maps/markerIcons.js'

const props = defineProps({
    row: { type: Object, required: true },
    i18n: { type: Object, required: true },
    controls: { type: Object, required: true },
    dragging: Boolean,
    drop: String,
    editing: Boolean,
    filtered: Boolean,
    canEdit: Boolean,
    active: Boolean,
    shown: Boolean,
    selected: Boolean,
})
defineEmits(['activate', 'visibility', 'position'])

const trigger = ref(null)
const actions = ref(null)
const expanded = ref(false)
const choosing = ref(false)
const popover = {
    content: () => actions.value,
    appendTo: () => document.body,
    theme: 'kanka-dropdown',
    placement: 'bottom-end',
    trigger: 'click',
    duration: [120, 0],
    interactive: true,
    role: 'presentation',
    aria: { content: null, expanded: false },
    zIndex: 1300,
    onShow() {
        choosing.value = false
        expanded.value = true
    },
    onMount: focusFirst,
    onHide() {
        if (actions.value?.contains(document.activeElement)) trigger.value?.focus({ preventScroll: true })
        expanded.value = false
    },
}
watch(() => props.active, active => {
    if (!active) close()
})

function openActions() {
    trigger.value?.click()
}

function close() {
    trigger.value?._tippy?.hide()
}

function choose() {
    choosing.value = true
    focusFirst()
}

async function focusFirst() {
    await nextTick()
    if (!expanded.value || !actions.value) return
    trigger.value?._tippy?.popperInstance?.update()
    const first = actions.value.querySelector('button:not(:disabled)') ?? actions.value
    first.focus({ preventScroll: true })
}

function leaveMenu(event) {
    const buttons = actions.value.querySelectorAll('button:not(:disabled)')
    if (buttons.length && event.target !== buttons[event.shiftKey ? 0 : buttons.length - 1]) return
    if (event.shiftKey) event.preventDefault()
    close()
}

const iconButton = 'shrink-0 size-11 md:size-8 rounded-lg text-neutral-content hover:text-base-content hover:bg-base-300/50 cursor-pointer'
const folder = computed(() => ['group', 'ungrouped'].includes(props.row.kind))
const layer = computed(() => ['base', 'overlay'].includes(props.row.kind))
const name = computed(() => props.row.kind === 'ungrouped' ? props.i18n.ungrouped : props.row.item.name)
const zoom = computed(() => formatZoomBadge(props.row.item))
const movable = computed(() => props.canEdit && props.editing && props.row.siblings && (!layer.value || props.row.siblings.length > 1))
const visibilityLabel = computed(() => props.shown ? props.i18n.legend_hide : props.i18n.legend_show)
const iconUrl = computed(() => {
    const icon = props.row.item.icon
    if (icon?.type === 'svg') return svgIconDataUrl(icon.value)
    return icon?.type === 'avatar' ? icon.value : null
})
const pinIcon = computed(() => {
    const { icon, shape_id } = props.row.item
    return icon?.type === 'fa' ? icon.value : SHAPE_ICON_BY_ID[shape_id] || 'fa-solid fa-location-dot'
})
</script>
