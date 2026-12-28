<template>
    <div v-if="stacked" class="stack inline-grid items-center align-items-end w-[47%] xs:w-[25%] sm:w-48"
         @pointerdown="lpStart" @pointerup="lpCancel" @pointermove="lpMove" @pointercancel="lpCancel"
         @contextmenu="handleContextMenu">
        <div class="entity entity-grid-card aspect-square w-full flex flex-col bg-box" v-bind="dataAttributes">
            <a :href="entity.urls.children" :title="entity.name" :aria-label="entity.name + ' — ' + entity.children_label"
               class="avatar grow relative overflow-hidden text-center text-link"
               :class="entity.images.thumb ? 'block cover-background' : 'flex items-center justify-center bg-base-200 text-base-content/40'"
               :style="entityImage" @click.prevent="handleImageClick">
                <i v-if="!entity.images.thumb" :class="entity.images.icon || 'fa-regular fa-cube'" class="text-5xl" aria-hidden="true" />
                <div v-if="entity.is_private && !selecting"
                     class="bubble-private absolute left-1.5 top-1.5 text-xs shadow-xs flex justify-center items-center aspect-square rounded-full w-6 h-6 bg-box opacity-80 text-base-content"
                     :title="i18n.is_private">
                    <i class="fa-regular fa-lock" :aria-label="i18n.is_private" />
                </div>
                <div v-else-if="selecting" :class="selectorClass">
                    <i v-if="entity.selected" class="fa-regular fa-check" aria-label="selected" />
                </div>
                <!-- Avatar bubbles for children -->
                <div v-if="entity.children_preview?.length" class="absolute top-2 right-2 flex flex-row-reverse" aria-hidden="true">
                    <div v-for="(child, idx) in entity.children_preview.slice(0, 3)" :key="child.id"
                         class="w-7 h-7 rounded-full border-1 border-box flex items-center justify-center ml-[-8px] cover-background"
                         :style="childStyle(child, idx)"
                         :class="child.image ? '' : 'bg-base-200 text-base-content'"
                         :title="child.name">
                        <span v-if="!child.image">{{ initials(child.name) }}</span>
                    </div>
                </div>
                <span v-if="!selecting" class="absolute bottom-2 right-2 inline-flex items-center gap-1.5 rounded-lg bg-base-100/95 px-2 py-1 text-xs font-medium text-base-content shadow-xs">
                    {{ entity.children_label }}
                    <i class="fa-regular fa-arrow-right" aria-hidden="true"></i>
                </span>
            </a>
            <div v-if="hasExploreOrDraw" class="flex items-center gap-1.5 h-12 px-4">
                <a :href="entity.urls.show" class="grow truncate text-link"
                   data-toggle="tooltip-ajax" :data-id="entity.id" :data-url="entity.urls.tooltip"
                   v-html="entity.name" @click="handleNameClick" />
                <a v-if="entity.explore?.url" :href="entity.explore.url" target="_blank" rel="noopener"
                   class="text-link shrink-0" :title="exploreColumn?.label" @click="handleNameClick">
                    <i class="fa-regular fa-map" aria-hidden="true"></i>
                </a>
                <i v-else-if="entity.explore?.status === 'error'" class="fa-regular fa-exclamation-triangle text-warning shrink-0" :title="exploreColumn?.label" aria-hidden="true"></i>
                <i v-else-if="entity.explore?.status === 'running'" class="fa-solid fa-spinner fa-spin shrink-0" aria-hidden="true"></i>
                <a v-if="entity.draw?.url" :href="entity.draw.url" target="_blank" rel="noopener"
                   class="text-link shrink-0" :title="drawColumn?.label" @click="handleNameClick">
                    <i class="fa-regular fa-chalkboard" aria-hidden="true"></i>
                </a>
            </div>
            <a v-else :href="entity.urls.show" class="flex min-h-12 items-center justify-center text-center relative line-clamp-2 px-2 py-2 text-link"
               data-toggle="tooltip-ajax" :data-id="entity.id" :data-url="entity.urls.tooltip"
               v-html="entity.name" @click="handleNameClick" />
            <div v-if="entity.status?.is_custom" class="px-4 pb-2 text-xs flex items-center justify-center gap-1">
                <i v-if="entity.status.icon" :class="entity.status.icon" :title="entity.status.name" role="img" :aria-label="entity.status.name"></i>
                <span v-else>{{ entity.status.name }}</span>
            </div>
        </div>
        <div v-for="s in Math.min(entity.children, 2)" :key="s"
             class="entity entity-stack bg-base-300 w-full overflow-hidden rounded-xl aspect-square flex flex-col shadow-xs">
            <div class="block grow"></div>
            <div class="block h-12 p-4 bg-box"></div>
        </div>
    </div>
    <div v-else :class="entityClass" v-bind="dataAttributes"
         @pointerdown="lpStart" @pointerup="lpCancel" @pointermove="lpMove" @pointercancel="lpCancel"
         @contextmenu="handleContextMenu">
        <a :href="entity.urls.show" class="avatar grow relative"
            :class="entity.images.thumb ? 'block cover-background' : 'flex items-center justify-center bg-base-200 text-base-content/40'"
            :style="entityImage"
            :title="entity.name" @click.prevent="handleImageClick">
            <i v-if="!entity.images.thumb" :class="entity.images.icon || 'fa-regular fa-cube'" class="text-5xl" aria-hidden="true" />
            <div v-if="entity.is_private && !selecting"
                 class="bubble-private absolute left-1.5 top-1.5 text-xs shadow-xs flex justify-center items-center aspect-square rounded-full w-6 h-6 bg-box opacity-80 text-base-content"
                 :title="i18n.is_private">
                <i class="fa-regular fa-lock" :aria-label="i18n.is_private" />
            </div>
            <div v-else-if="selecting" :class="selectorClass">
                <i v-if="entity.selected" class="fa-regular fa-check" aria-label="selected" />
            </div>
        </a>
        <div v-if="hasExploreOrDraw" class="flex items-center gap-1.5 h-12 px-4">
            <a :href="entity.urls.show" class="grow truncate text-link"
               data-toggle="tooltip-ajax" :data-id="entity.id" :data-url="entity.urls.tooltip"
               v-html="entity.name" @click="handleNameClick" />
            <a v-if="entity.explore?.url" :href="entity.explore.url" target="_blank" rel="noopener"
               class="text-link shrink-0" :title="exploreColumn?.label" @click="handleNameClick">
                <i class="fa-regular fa-map" aria-hidden="true"></i>
            </a>
            <i v-else-if="entity.explore?.status === 'error'" class="fa-regular fa-exclamation-triangle text-warning shrink-0" :title="exploreColumn?.label" aria-hidden="true"></i>
            <i v-else-if="entity.explore?.status === 'running'" class="fa-solid fa-spinner fa-spin shrink-0" aria-hidden="true"></i>
            <a v-if="entity.draw?.url" :href="entity.draw.url" target="_blank" rel="noopener"
               class="text-link shrink-0" :title="drawColumn?.label" @click="handleNameClick">
                <i class="fa-regular fa-chalkboard" aria-hidden="true"></i>
            </a>
        </div>
        <a v-else :href="entity.urls.show" class="flex min-h-12 items-center justify-center text-center relative line-clamp-2 px-2 py-2 text-link"
           data-toggle="tooltip-ajax" :data-id="entity.id" :data-url="entity.urls.tooltip"
           v-html="entity.name" @click="handleNameClick" />
        <div v-if="entity.status?.is_custom" class="px-4 pb-2 text-xs flex items-center justify-center gap-1">
            <i v-if="entity.status.icon" :class="entity.status.icon" :title="entity.status.name" role="img" :aria-label="entity.status.name"></i>
            <span v-else>{{ entity.status.name }}</span>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useLongPress } from './composables/useLongPress'

const props = defineProps<{
    entity: any
    selecting: boolean
    nested: boolean
    i18n: any
    columns?: any[]
}>()

const emit = defineEmits<{
    navigate: [entityId: number, childrenUrl: string]
    startSelecting: [entityId: number]
}>()

let suppressNextClick = false
let lastPointerType = 'mouse'

const handleContextMenu = (e: MouseEvent) => {
    // Only suppress the context menu on touch/pen devices (long-press simulation)
    if (lastPointerType !== 'mouse') {
        e.preventDefault()
    }
}

const { start: lpStartInner, cancel: lpCancel, move: lpMove } = useLongPress(() => {
    if (!props.selecting) {
        suppressNextClick = true
        emit('startSelecting', props.entity.id)
    }
})

const lpStart = (e: PointerEvent) => {
    lastPointerType = e.pointerType
    lpStartInner(e)
}

const stacked = computed(() => props.nested && props.entity.children > 0)

const exploreColumn = computed(() => props.columns?.find(c => c.type === 'explore'))
const drawColumn = computed(() => props.columns?.find(c => c.type === 'draw'))
const hasExploreOrDraw = computed(() => !!(exploreColumn.value && props.entity.explore) || !!(drawColumn.value && props.entity.draw))

const entityImage = computed(() => (
    props.entity.images.thumb
        ? { backgroundImage: `url('${props.entity.images.thumb}')` }
        : {}
))

const entityClass = computed(() => {
    return 'entity entity-grid-card w-[47%] xs:w-[25%] sm:w-48 aspect-square flex flex-col bg-box'
})

const selectorClass = computed(() => {
    const base = 'rounded-full opacity-80 h-6 w-6 absolute left-1.5 top-1.5 border border-primary flex items-center justify-center text-xl'
    return props.entity.selected
        ? base + ' bg-primary text-primary-content'
        : base + ' bg-base-100'
})

const dataAttributes = computed(() => {
    const attrs: Record<string, any> = {
        'data-entity': props.entity.id,
        'data-entity-type': props.entity.entityType?.code,
        'data-type': props.entity.type_slug || props.entity.type,
    }
    props.entity.attributes?.forEach((a: string) => {
        attrs[`data-${a}`] = true
    })
    return attrs
})

const initials = (name: string): string => {
    return name.split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase()
}

const childStyle = (child: any, idx: number) => {
    const style: Record<string, any> = { zIndex: 3 - idx }
    if (child.image) {
        style.backgroundImage = `url('${child.image}')`
    }
    return style
}

// Image area: navigates into children when nested and entity has children
const handleImageClick = (event: Event) => {
    if (suppressNextClick) {
        event.preventDefault()
        suppressNextClick = false
        return
    }
    if (props.selecting) {
        event.preventDefault()
        props.entity.selected = !props.entity.selected
        return
    }
    if (props.nested && props.entity.children > 0) {
        event.preventDefault()
        emit('navigate', props.entity.id, props.entity.urls.children_api)
        return
    }
    // No children or not nested: follow the <a> href normally
    window.location.href = (event.currentTarget as HTMLAnchorElement).href
}

// Name area: always navigates to the entity page, never into children
const handleNameClick = (event: Event) => {
    if (suppressNextClick) {
        event.preventDefault()
        suppressNextClick = false
        return
    }
    if (props.selecting) {
        event.preventDefault()
        props.entity.selected = !props.entity.selected
    }
    // Otherwise: let the <a href> navigate normally
}
</script>
