<template>
    <aside
        ref="panel"
        v-if="visited"
        v-show="open"
        :aria-label="i18n.legend_title"
        class="fixed inset-x-0 bottom-0 top-[20dvh] z-[1100] flex flex-col gap-2 bg-base-100 text-base-content shadow-lg rounded-t-2xl p-3 md:top-20 md:left-4 md:right-auto md:bottom-24 md:w-[21.5rem] md:rounded-2xl"
        @keydown.esc="escape"
    >
        <div class="flex items-center gap-2">
            <div v-if="canEdit || layers.length" class="flex gap-1 bg-base-200 p-1 rounded-xl grow">
                <button
                    v-for="tab in ['pins', 'layers']"
                    :key="tab"
                    type="button"
                    class="grow flex items-center justify-center gap-2 text-sm font-semibold rounded-lg min-h-10 md:min-h-8 cursor-pointer"
                    :class="tab === active ? 'bg-base-100 shadow-sm' : 'text-neutral-content hover:text-base-content'"
                    :aria-pressed="tab === active"
                    @click="active = tab"
                >
                    <i class="fa-regular" :class="tab === 'pins' ? 'fa-location-dot' : 'fa-layer-group'" aria-hidden="true" />
                    {{ tab === 'pins' ? i18n.legend_tab_pins : i18n.legend_tab_layers }}
                    <span v-if="drafts[tab].moves.length" class="size-2 rounded-full bg-primary">
                        <span class="sr-only">{{ i18n.legend_unsaved }}</span>
                    </span>
                </button>
            </div>
            <h2 v-else class="font-semibold grow">{{ i18n.legend_title }}</h2>
            <button type="button" :class="iconButton" :aria-label="i18n.legend_close" @click="$emit('close')">
                <i class="fa-regular fa-xmark" aria-hidden="true" />
            </button>
        </div>

        <div v-show="isPins" class="flex items-center gap-1">
            <label class="relative flex grow min-w-0 items-center">
                <i class="absolute left-2.5 fa-regular fa-magnifying-glass text-neutral-content text-sm pointer-events-none" aria-hidden="true" />
                <input v-model="query" type="search" :placeholder="i18n.legend_search" :aria-label="i18n.legend_search" class="w-full pl-8! md:text-sm" />
            </label>
            <button v-if="search" type="button" :class="iconButton" :aria-label="i18n.legend_clear" @click="query = ''">
                <i class="fa-regular fa-circle-xmark" aria-hidden="true" />
            </button>
            <button
                v-else-if="groups.length"
                v-tippy="collapseLabel"
                type="button"
                :class="iconButton"
                :aria-label="collapseLabel"
                @click="toggleAll"
            >
                <i class="fa-regular" :class="allOpen ? 'fa-angles-up' : 'fa-angles-down'" aria-hidden="true" />
            </button>
            <button v-if="canEdit && !draft.editing" v-tippy="i18n.add_group" type="button" :class="iconButton" :aria-label="i18n.add_group" @click="$emit('add-group')">
                <i class="fa-regular fa-folder-plus" aria-hidden="true" />
            </button>
        </div>

        <div
            v-for="section in sections"
            v-show="section.tab === active"
            :key="section.tab"
            data-legend-list
            class="grow min-h-0 overflow-y-auto overscroll-contain"
            :inert="drafts[section.tab].saving"
        >
            <template v-for="block in section.blocks" :key="block.kind">
                <h3 v-if="block.title" class="px-2 py-2 text-xs font-semibold text-neutral-content">{{ block.title }}</h3>
                <button
                    v-if="block.kind === 'base'"
                    type="button"
                    class="flex items-center gap-2 w-full rounded-lg pl-1.5 text-sm min-h-11 hover:bg-base-200 cursor-pointer"
                    :aria-pressed="visibility.base == null"
                    @click="$emit('visibility', { kind: 'base', id: null })"
                >
                    <i :class="visibility.base == null ? 'fa-solid fa-circle-dot text-primary' : 'fa-regular fa-circle'" aria-hidden="true" />
                    {{ i18n.layers_base }}
                </button>
                <ul class="flex flex-col gap-0.5">
                    <LegendRow
                        v-for="row in block.rows"
                        :key="row.key"
                        :row="row"
                        :active="open && section.tab === active && !draft.saving"
                        :can-edit="canEdit"
                        :editing="drafts[section.tab].editing"
                        :filtered="section.tab === 'pins' && !!search"
                        :i18n="i18n"
                        :selected="row.kind === 'pin' && row.item.id === selectedPinId"
                        :shown="shown(row)"
                        :controls="controls"
                        :dragging="drag?.key === row.key"
                        :drop="drag?.targetKey === row.key ? drag.where : null"
                        @activate="activate"
                        @visibility="toggleVisibility"
                        @position="$emit('position-layer', $event)"
                    >
                        <template #default="{ close, choosing, choose }">
                            <template v-if="choosing">
                                <button
                                    v-for="option in destinations(row)"
                                    :key="option.key"
                                    type="button"
                                    :class="menuButton"
                                    :disabled="row.parent?.key === option.key"
                                    @click="close(); move(row.key, option.key, 'inside')"
                                >
                                    <i class="fa-regular w-4 shrink-0 text-center" :class="row.parent?.key === option.key ? 'fa-check' : 'fa-folder'" aria-hidden="true" />
                                    {{ option.name }}
                                </button>
                            </template>
                            <template v-else-if="draft.editing">
                                <button
                                    v-for="step in (isPins && search ? [] : [-1, 1])"
                                    :key="step"
                                    type="button"
                                    :class="menuButton"
                                    :disabled="!neighbour(row, step)"
                                    @click="close(); move(row.key, neighbour(row, step), step < 0 ? 'before' : 'after')"
                                >
                                    <i class="fa-regular w-4" :class="step < 0 ? 'fa-arrow-up' : 'fa-arrow-down'" aria-hidden="true" />
                                    {{ step < 0 ? i18n.legend_up : i18n.legend_down }}
                                </button>
                                <button v-if="isPins" type="button" :class="menuButton" @click="choose">
                                    <i class="fa-regular fa-folder-tree w-4" aria-hidden="true" />
                                    {{ row.kind === 'pin' ? i18n.legend_move_group : i18n.legend_change_parent }}
                                </button>
                            </template>
                            <template v-else>
                                <button type="button" :class="menuButton" @click="close(); $emit(isPins ? 'edit-group' : 'edit-layer', row.item)">
                                    <i class="fa-regular fa-pen w-4" aria-hidden="true" />
                                    {{ isPins ? i18n.edit_group : i18n.layer.edit }}
                                </button>
                                <button v-if="isPins" type="button" :class="menuButton" @click="close(); $emit('add-group', row.item.id)">
                                    <i class="fa-regular fa-folder-plus w-4" aria-hidden="true" /> {{ i18n.legend_subgroup }}
                                </button>
                            </template>
                        </template>
                    </LegendRow>
                </ul>
            </template>
            <p v-if="section.empty" class="text-sm text-neutral-content p-3 text-center">{{ section.empty }}</p>
        </div>

        <template v-if="canEdit">
            <p v-if="draft.error" role="alert" class="text-sm text-error-content">{{ draft.error }}</p>
            <div class="flex items-center gap-2 flex-wrap pt-1">
                <template v-if="draft.editing">
                    <button v-tippy="i18n.legend_undo" type="button" :class="iconButton" :aria-label="i18n.legend_undo" :disabled="!dirty || draft.saving" @click="undo">
                        <i class="fa-regular fa-arrow-rotate-left" aria-hidden="true" />
                    </button>
                    <span role="status" class="grow text-xs text-neutral-content">
                        {{ dirty ? i18n.legend_unsaved : i18n.legend_reordering }}
                    </span>
                    <button type="button" class="btn2 btn-default btn-sm" :disabled="draft.saving" @click="finish(draft)">
                        {{ dirty ? i18n.cancel : i18n.done }}
                    </button>
                    <button v-if="dirty" type="button" class="btn2 btn-primary btn-sm" :disabled="draft.saving" @click="save">
                        <i v-if="draft.saving" class="fa-solid fa-spinner fa-spin" aria-hidden="true" />
                        {{ i18n.save }}
                    </button>
                </template>
                <template v-else>
                    <button v-if="!isPins" type="button" class="btn2 btn-default btn-sm" @click="$emit('add-layer')">
                        <i class="fa-regular fa-plus" aria-hidden="true" /> {{ i18n.layer.add }}
                    </button>
                    <button v-if="canReorder" type="button" class="btn2 btn-default btn-sm ml-auto" @click="draft.editing = true">
                        <i class="fa-regular fa-arrow-down-wide-short" aria-hidden="true" /> {{ i18n.legend_reorder }}
                    </button>
                </template>
            </div>
        </template>
        <div
            v-if="drag"
            class="fixed z-[1300] pointer-events-none text-sm rounded-lg px-3 py-2 max-w-56 truncate bg-base-content text-base-100 shadow-lg"
            :style="{ left: drag.x + 12 + 'px', top: drag.y + 8 + 'px' }"
        >{{ drag.name }}</div>

    </aside>
</template>

<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue'
import { canDrop, layerOrder, pinOrder } from '../../maps/legendOrder.js'
import { useLegendDrag } from '../../maps/useLegendDrag.js'
import LegendRow from './LegendRow.vue'

const props = defineProps({
    open: Boolean,
    groups: { type: Array, required: true },
    pins: { type: Array, required: true },
    layers: { type: Array, required: true },
    canEdit: Boolean,
    i18n: { type: Object, required: true },
    layerReorderUrl: String,
    legendReorderUrl: String,
    selectedPinId: [Number, String],
    visibility: { type: Object, required: true },
})
const emit = defineEmits([
    'select', 'close', 'add-group', 'edit-group', 'add-layer', 'edit-layer', 'position-layer',
    'layers-reordered', 'legend-reordered', 'visibility', 'preview-overlays',
])

const iconButton = 'size-11 md:size-8 shrink-0 rounded-lg cursor-pointer hover:bg-base-200 disabled:opacity-40 disabled:cursor-default'
const menuButton = 'flex items-center gap-2 px-2 py-2 md:py-1.5 min-h-11 md:min-h-8 rounded-lg cursor-pointer hover:bg-base-200 text-left text-sm wrap-anywhere disabled:opacity-50 disabled:cursor-default'
const visited = ref(props.open)
const active = ref('pins')
const isPins = computed(() => active.value === 'pins')
const query = ref('')
const search = computed(() => query.value.trim())
const collapsed = reactive(new Set())
const panel = ref(null)
const newDraft = () => ({ editing: false, saving: false, error: null, moves: [] })
const drafts = reactive({ pins: newDraft(), layers: newDraft() })
const draft = computed(() => drafts[active.value])
const dirty = computed(() => draft.value.moves.length > 0)
const pinList = computed(() => pinOrder(props.groups, props.pins, drafts.pins.moves))
const layerList = computed(() => layerOrder(props.layers, drafts.layers.moves))
const order = computed(() => isPins.value ? pinList.value : layerList.value)
const rows = computed(() => order.value.rows)
const controls = useLegendDrag(rows, move)
const { drag } = controls

const sections = computed(() => {
    const pins = pinList.value.visible(search.value, collapsed, drafts.pins.editing)
    const { base, overlays } = layerList.value
    const blocks = [{ kind: 'base', title: props.i18n.legend_base, rows: base }]
    if (overlays.length) blocks.push({ kind: 'overlays', title: props.i18n.legend_overlays, rows: overlays })
    return [
        { tab: 'pins', blocks: [{ kind: 'pins', rows: pins }], empty: !pins.length && (search.value ? props.i18n.legend_empty : props.i18n.legend_no_pins) },
        { tab: 'layers', blocks, empty: !props.layers.length && props.i18n.layer.empty },
    ]
})
const canReorder = computed(() => isPins.value
    ? props.legendReorderUrl && (props.groups.length + props.pins.length > 1)
    : props.layerReorderUrl && (layerList.value.base.length > 1 || layerList.value.overlays.length > 1))

watch(() => props.open, open => {
    if (open) visited.value = true
    else controls.cancel()
})
watch(() => props.layers.length, length => {
    if (!length && !props.canEdit) active.value = 'pins'
})
watch(() => props.selectedPinId, id => {
    if (id != null && props.open && isPins.value) reveal('pin-' + id)
})
watch(() => drafts.layers.moves.length ? layerList.value.overlays.map(row => row.item.id) : null,
    ids => emit('preview-overlays', ids))

const allOpen = computed(() => !collapsed.size)
const collapseLabel = computed(() => allOpen.value ? props.i18n.legend_collapse : props.i18n.legend_expand)
function toggleAll() {
    if (!allOpen.value) return collapsed.clear()
    for (const group of props.groups) collapsed.add('group-' + group.id)
    collapsed.add('ungrouped')
}

function shown({ kind, item }) {
    if (kind === 'base') return props.visibility.base === item.id
    if (kind === 'overlay') return props.visibility.overlays.has(item.id)
    if (kind === 'group') return props.visibility.groups.has(item.id)
    return item.group_id == null || props.visibility.groups.has(item.group_id)
}

function toggleVisibility({ kind, item }) {
    emit('visibility', { kind, id: item.id })
}

function activate(row) {
    if (row.kind === 'pin') {
        if (!shown(row)) emit('visibility', { kind: 'group', id: row.item.group_id })
        emit('select', row.item)
    } else if (isPins.value) {
        if (search.value) {
            query.value = ''
            collapsed.delete(row.key)
            reveal(row.key)
        } else if (!collapsed.delete(row.key)) collapsed.add(row.key)
    } else toggleVisibility(row)
}

function neighbour({ siblings, item, kind }, step) {
    const other = siblings[siblings.indexOf(item) + step]
    return other && kind + '-' + other.id
}
function destinations(source) {
    const options = []
    for (const row of rows.value.values()) {
        if (!canDrop(source, row, 'inside')) continue
        let name = row.item.name || (row.kind === 'root' ? props.i18n.top_level : props.i18n.ungrouped)
        for (let parent = row.parent; parent?.kind === 'group'; parent = parent.parent) {
            name = parent.item.name + ' / ' + name
        }
        options.push({ key: row.key, name })
    }
    return options
}

async function reveal(key) {
    for (let row = rows.value.get(key)?.parent; row; row = row.parent) collapsed.delete(row.key)
    await nextTick()
    panel.value?.querySelector('[data-row="' + key + '"]')?.scrollIntoView({ block: 'nearest' })
}
function move(key, targetKey, where) {
    const source = rows.value.get(key)
    const target = rows.value.get(targetKey)
    if (!draft.value.editing || draft.value.saving || !canDrop(source, target, where)) return
    if (source.parent === target && source.siblings.at(-1) === source.item) return
    if (source.siblings === target.siblings) {
        const adjacent = source.siblings.indexOf(source.item) + (where === 'before' ? 1 : -1)
        if (source.siblings[adjacent] === target.item) return
    }
    draft.value.moves.push({ key, targetKey, where })
    draft.value.error = null
    reveal(key)
}
function undo() {
    const last = draft.value.moves.pop()
    draft.value.error = null
    if (last) reveal(last.key)
}
function finish(state) {
    Object.assign(state, newDraft())
}
async function save() {
    const state = draft.value
    if (!state.moves.length || state.saving) return
    const pins = isPins.value
    state.saving = true
    state.error = null
    try {
        const url = pins ? props.legendReorderUrl : props.layerReorderUrl
        const res = await axios.patch(url, order.value.payload())
        emit(pins ? 'legend-reordered' : 'layers-reordered', res.data)
        finish(state)
    } catch {
        state.error = pins ? props.i18n.legend_reorder_error : props.i18n.layer.error_reorder
    } finally {
        state.saving = false
    }
}
function escape(event) {
    event.stopPropagation()
    if (drag.value) controls.cancel()
    else if (search.value && isPins.value) query.value = ''
    else emit('close')
}
</script>
