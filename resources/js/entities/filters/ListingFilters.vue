<template>
    <p v-if="!hidden && deletedStatus" role="status" class="rounded-lg bg-warning text-warning-content px-3 py-2 text-sm font-medium">{{ i18n.warning }}</p>
    <div v-if="!hidden && !expanded && active.length" ref="chipsRef" class="flex flex-wrap gap-2">
        <div v-for="field in active" :key="field.field" class="join max-w-full rounded-lg bg-primary/10 text-primary">
            <button type="button" class="join-item px-3 py-1.5 text-sm text-start truncate hover:underline"
                :title="summary(field)" @click="choose(field)">{{ summary(field) }}</button>
            <button type="button" class="join-item px-3 min-h-10 md:min-h-8 hover:bg-primary/10"
                :aria-label="i18n.remove + ' ' + field.label" @click="remove(field)">
                <i class="fa-regular fa-times" aria-hidden="true"></i>
            </button>
        </div>
    </div>
    <section v-if="!hidden && expanded" ref="panelRef" class="flex flex-col gap-4 rounded-xl bg-base-100 p-4" @keydown.esc="close">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <span class="text-sm font-semibold text-base-content">{{ i18n.title }}</span>
                <span v-if="pending" role="status" class="inline-flex items-center gap-1.5 text-xs text-neutral-content">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>{{ i18n.updating }}</span>
                </span>
            </div>
            <div class="flex items-center gap-1">
                <button v-if="bookmarkable" type="button"
                    class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg text-neutral-content hover:bg-base-200 hover:text-base-content transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                    :disabled="pending || apiError || !confirmed"
                    :aria-label="i18n.bookmark" v-tippy="i18n.bookmark" @click="$emit('bookmark')">
                    <i class="fa-regular fa-bookmark" aria-hidden="true"></i>
                </button>
                <button v-if="active.length" type="button"
                    class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg text-neutral-content hover:bg-base-200 hover:text-base-content transition-colors"
                    :aria-label="i18n.copy" v-tippy="i18n.copy" @click="copy">
                    <i class="fa-regular fa-clipboard" aria-hidden="true"></i>
                </button>
                <a class="inline-flex size-8 items-center justify-center rounded-lg text-neutral-content hover:bg-base-200 hover:text-base-content transition-colors"
                    href="https://docs.kanka.io/en/latest/advanced/filters.html" target="_blank" rel="noopener"
                    :aria-label="i18n.help" v-tippy="i18n.help">
                    <i class="fa-regular fa-circle-question" aria-hidden="true"></i>
                </a>
                <button type="button"
                    class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg text-neutral-content hover:bg-base-200 hover:text-base-content transition-colors"
                    :aria-label="i18n.close" v-tippy="i18n.close" @click="expanded = false">
                    <i class="fa-regular fa-times" aria-hidden="true"></i>
                </button>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3">
            <div v-for="field in visible" :key="field.field" :ref="el => setControlRef(field.field, el)"
                class="flex flex-col gap-1 min-w-0" :class="{ 'md:col-span-2': field.secondary }">
                <div class="flex flex-wrap gap-x-2 items-center min-h-8">
                    <span class="text-sm font-medium grow">{{ field.label }}</span>
                    <select v-if="field.operators && Object.keys(field.operators).length"
                        class="max-w-full w-auto! text-xs! py-1!" :aria-label="field.label + ' · ' + i18n.match"
                        :value="operator(field)" @change="setOperator(field, $event.target.value)">
                        <option v-for="(label, key) in field.operators" :key="key" :value="key">{{ label }}</option>
                    </select>
                    <button v-if="!field.common || hasValue(field)" type="button" class="btn2 btn-ghost btn-sm"
                        :aria-label="i18n.remove + ' ' + field.label" @click="remove(field)">
                        <i class="fa-regular fa-times" aria-hidden="true"></i>
                    </button>
                </div>
                <div v-if="field.type === 'boolean'" role="radiogroup" :aria-label="field.label"
                    class="flex rounded-lg bg-base-200 p-1 gap-1">
                    <label v-for="[value, label] in choices" :key="value"
                        class="relative flex-1 cursor-pointer rounded-md min-h-10 md:min-h-8 text-sm flex items-center justify-center has-focus-visible:outline-2 has-focus-visible:outline-primary"
                        :class="(values[field.field] ?? '') === value
                            ? value === '' ? 'bg-base-100 shadow-xs' : 'bg-primary text-primary-content font-medium'
                            : 'hover:bg-base-300'">
                        <input type="radio" class="sr-only" :name="'filter-' + field.field" :value="value"
                            :checked="(values[field.field] ?? '') === value" @change="set(field.field, value)">
                        {{ label }}
                    </label>
                </div>
                <div v-else-if="field.type === 'status'" class="flex flex-wrap gap-2">
                    <label v-for="(label, id) in statuses" :key="id" class="flex gap-2 items-center cursor-pointer text-sm py-1">
                        <input type="checkbox" :checked="selectedStatuses.includes(String(id))" @change="toggleStatus(String(id))">
                        {{ label }}
                    </label>
                </div>
                <select v-else-if="field.type === 'archived'" :aria-label="field.label" :value="values[field.field] ?? ''"
                    @change="set(field.field, $event.target.value)">
                    <option value="">{{ i18n.any }}</option>
                    <option value="1">{{ i18n.archived }}</option>
                </select>
                <span v-else-if="field.type === 'saved'" class="text-sm">{{ summary(field) }}</span>
                <div v-else-if="!isPresence(operator(field)) && field.secondary" class="grid gap-2 md:grid-cols-2">
                    <div class="flex flex-col gap-1 min-w-0">
                        <label :for="'filter-input-' + field.field" class="text-xs font-medium text-neutral-content">
                            {{ field.primaryLabel || field.label }}
                        </label>
                        <FilterLookup v-if="field.type === 'lookup'" :input-id="'filter-input-' + field.field"
                            :field="field" :labels="labels[field.field] || {}"
                            :value="values[field.field]" :i18n="i18n"
                            @change="(value, names) => select(field, value, names)" />
                        <input v-else :id="'filter-input-' + field.field" :type="field.type" class="w-full"
                            :aria-label="field.primaryLabel || field.label"
                            :value="values[field.field] ?? ''" :list="field.suggestions ? 'filter-' + field.field : null"
                            :placeholder="field.primaryLabel || field.label"
                            @input="set(field.field, $event.target.value, field.type === 'text')"
                            @keydown.enter.prevent="field.type === 'text' && $emit('flush')">
                    </div>
                    <div class="flex flex-col gap-1 min-w-0">
                        <label :for="'filter-input-' + field.secondary" class="text-xs font-medium text-neutral-content">
                            {{ field.secondaryLabel }}
                        </label>
                        <input :id="'filter-input-' + field.secondary" :type="field.type === 'date' ? 'date' : 'text'"
                            class="w-full disabled:bg-base-200 disabled:opacity-60 disabled:cursor-not-allowed"
                            :disabled="!secondaryEnabled(field)"
                            :aria-label="field.secondaryLabel"
                            :aria-describedby="!secondaryEnabled(field) && field.secondaryHint ? 'filter-hint-' + field.field : undefined"
                            :placeholder="field.secondaryLabel"
                            :value="secondaryEnabled(field) ? (values[field.secondary] ?? '') : ''"
                            @input="set(field.secondary, $event.target.value, field.type !== 'date')"
                            @keydown.enter.prevent="field.type !== 'date' && $emit('flush')">
                        <span v-if="!secondaryEnabled(field) && field.secondaryHint" :id="'filter-hint-' + field.field"
                            class="text-xs text-neutral-content">{{ field.secondaryHint }}</span>
                    </div>
                    <datalist v-if="field.suggestions" :id="'filter-' + field.field">
                        <option v-for="item in field.suggestions" :key="item" :value="item"></option>
                    </datalist>
                </div>
                <div v-else-if="!isPresence(operator(field))" class="grid gap-2">
                    <FilterLookup v-if="field.type === 'lookup'" :field="field" :labels="labels[field.field] || {}"
                        :value="values[field.field]" :i18n="i18n"
                        @change="(value, names) => select(field, value, names)" />
                    <input v-else :type="field.type" class="w-full" :aria-label="field.label"
                        :value="values[field.field] ?? ''" :list="field.suggestions ? 'filter-' + field.field : null"
                        :placeholder="field.label"
                        @input="set(field.field, $event.target.value, field.type === 'text')"
                        @keydown.enter.prevent="field.type === 'text' && $emit('flush')">
                    <datalist v-if="field.suggestions" :id="'filter-' + field.field">
                        <option v-for="item in field.suggestions" :key="item" :value="item"></option>
                    </datalist>
                </div>
                <span v-if="field.hint" class="text-xs text-neutral-content">{{ field.hint }}</span>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button ref="more" type="button" class="btn2 btn-outline btn-sm" :aria-expanded="picking" @click="togglePicker">
                <i class="fa-regular fa-plus" aria-hidden="true"></i>{{ i18n.more }}
            </button>
            <button v-if="active.length" type="button" class="btn2 btn-error btn-outline btn-sm ms-auto" @click="handleClear">{{ i18n.clear }}</button>
        </div>
        <div v-if="picking" class="rounded-lg flex flex-col gap-3 bg-base-200 p-3">
            <div class="flex gap-2 items-center">
                <input ref="search" v-model="term" class="grow min-w-0" type="search" :placeholder="i18n.find"
                    :aria-label="i18n.find" @keydown.enter.prevent="matches.length && choose(matches[0])">
                <button type="button" class="btn2 btn-ghost btn-sm" :aria-label="i18n.close" @click="togglePicker">
                    <i class="fa-regular fa-times" aria-hidden="true"></i>
                </button>
            </div>
            <div v-for="group in groups" :key="group" class="flex flex-col gap-1">
                <span class="text-xs font-medium text-neutral-content">{{ group }}</span>
                <div class="flex flex-wrap gap-2">
                    <button v-for="field in matches.filter(f => f.group === group)" :key="field.field" type="button"
                        class="btn2 btn-sm bg-base-100" @click="choose(field)">
                        {{ field.secondaryLabel ? `${field.label} · ${field.secondaryLabel}` : field.label }}
                    </button>
                </div>
            </div>
            <span v-if="!matches.length" class="text-sm">{{ i18n.empty }}</span>
        </div>
    </section>
</template>

<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue'
import FilterLookup from './FilterLookup.vue'
import { defaultOperator, fieldKeys, filterParams, initialOperator, isPresence } from './filterState.js'
import { copyToClipboard } from '../../utility/copyToClipboard.js'

const props = defineProps({
    hidden: Boolean,
    config: Object,
    columns: Array,
    values: Object,
    applied: Object,
    active: Array,
    pending: Boolean,
    apiError: Boolean,
    bookmarkable: Boolean,
    confirmed: { type: Boolean, default: true },
})
const expanded = defineModel('expanded')
const emit = defineEmits(['update', 'clear', 'flush', 'bookmark', 'focus-trigger'])
const { fields, i18n } = props.config
const labels = reactive({ ...props.config.labels })
const choices = [['', i18n.any], ['1', i18n.yes], ['0', i18n.no]]
const controls = {}
const panelRef = ref()
const chipsRef = ref()
const search = ref()
const more = ref()
const term = ref('')
const picking = ref(false)
const added = ref([])
let skipAutoFocus = false
const selectedStatuses = computed(() => [].concat(props.values.status_id || []).filter(Boolean))
const deletedStatus = computed(() => selectedStatuses.value.some(id => id.startsWith('deleted:')))
const statuses = computed(() => {
    const icons = props.columns.find(column => column.key === 'status')?.icons || {}
    const options = { none: i18n.noStatus }
    for (const [id, status] of Object.entries(icons)) options[id] = status.tooltip
    for (const id of selectedStatuses.value) options[id] ??= i18n.deleted
    return options
})

function setControlRef(key, el) {
    if (el) controls[key] = el
    else delete controls[key]
}

function focusFieldControl(fieldKey) {
    const box = controls[fieldKey]
    if (!box) return false
    const input =
        box.querySelector('.ts-control input:not(:disabled)') ||
        box.querySelector('input:checked:not(:disabled)') ||
        box.querySelector('input:not([type=radio]):not(:disabled)') ||
        box.querySelector('select:not(.ts-hidden-accessible):not([tabindex="-1"]):not(:disabled)')
    if (!input) return false
    input.focus()
    return document.activeElement === input
}

function focusPanelEntry() {
    for (const field of visible.value) {
        if (focusFieldControl(field.field)) return
    }
    more.value?.focus()
}

const hasValue = field => props.active.some(item => item.field === field.field)
const visible = computed(() => [
    ...fields.filter(field => field.common || added.value.includes(field.field) || hasValue(field)),
    ...props.active.filter(field => field.type === 'saved'),
])
const matches = computed(() => {
    const query = term.value.trim().toLocaleLowerCase()
    return fields.filter(field => !visible.value.includes(field)
        && [field.label, field.secondaryLabel].some(label => label?.toLocaleLowerCase().includes(query)))
})
const groups = computed(() => [...new Set(matches.value.map(field => field.group))])

function secondaryEnabled(field) {
    if (!field.requiresPrimary) return true
    const primary = String(props.values[field.field] ?? '').trim()
    return Boolean(primary) && !primary.startsWith('!')
}

function operator(field) {
    const value = props.values[field.field + '_option']
    if (value && field.operators?.[value]) return value
    const current = props.values[field.field]
    const hasCurrent = Array.isArray(current) ? current.length > 0 : Boolean(current)
    return hasCurrent ? defaultOperator(field) : initialOperator(field)
}

function summary(field) {
    const key = field.field
    const op = operator(field)
    const mode = field.operators?.[op]
    if (isPresence(op)) return [field.label, mode].join(' · ')
    const ids = [].concat(props.applied[key] ?? [])
    const text = ids.map(id => {
        if (field.type === 'boolean') return id === '1' ? i18n.yes : i18n.no
        if (field.type === 'status') return statuses.value[id]
        if (field.type === 'archived') return i18n.archived
        return labels[key]?.[id] || id
    })
    const secondary = props.applied[field.secondary]
    const label = !ids.length && field.type !== 'date' && secondary ? field.secondaryLabel : field.label
    return [label, (ids.length > 1 || op !== initialOperator(field)) && mode,
        text.join(', '), secondary].filter(Boolean).join(' · ')
}

function set(key, value, debounce = false) {
    const next = { ...props.values, [key]: value }
    const field = fields.find(item => item.field === key)
    if (field?.requiresPrimary) {
        const trimmed = String(value ?? '').trim()
        if (!trimmed || trimmed.startsWith('!')) {
            delete next[field.secondary]
        }
    }
    emit('update', next, debounce)
}

function select(field, value, names) {
    const key = field.field
    labels[key] = { ...labels[key], ...names }
    const optionKey = key + '_option'
    const next = { ...props.values, [key]: value }
    if (!next[optionKey] && field.operators) {
        const op = operator(field)
        if (op !== defaultOperator(field)) next[optionKey] = op
    }
    emit('update', next)
}

function setOperator(field, value) {
    const values = { ...props.values, [field.field + '_option']: value }
    if (isPresence(value)) delete values[field.field]
    emit('update', values)
}

function toggleStatus(id) {
    const ids = selectedStatuses.value
    set('status_id', ids.includes(id) ? ids.filter(item => item !== id) : [...ids, id])
}

function remove(field) {
    const wasExpanded = expanded.value
    const activeIndex = props.active.findIndex(item => item.field === field.field)
    const visibleOrder = visible.value.map(item => item.field)
    const visibleIndex = visibleOrder.indexOf(field.field)
    const next = { ...props.values }
    for (const key of fieldKeys(field)) delete next[key]
    added.value = added.value.filter(key => key !== field.field)
    emit('update', next)

    nextTick(() => {
        if (!wasExpanded) {
            const chipButtons = chipsRef.value?.querySelectorAll('button:first-child') || []
            if (chipButtons.length > 0) {
                chipButtons[Math.min(Math.max(activeIndex, 0), chipButtons.length - 1)].focus()
            } else {
                emit('focus-trigger')
            }
            return
        }
        if (focusFieldControl(field.field)) return
        const remaining = visible.value.map(item => item.field)
        if (remaining.length > 0) {
            const targetKey = remaining[Math.min(Math.max(visibleIndex, 0), remaining.length - 1)]
            if (focusFieldControl(targetKey)) return
        }
        more.value?.focus()
    })
}

function choose(field) {
    skipAutoFocus = true
    expanded.value = true
    picking.value = false
    if (!added.value.includes(field.field)) added.value.push(field.field)
    nextTick(() => {
        skipAutoFocus = false
        if (!focusFieldControl(field.field)) {
            const fallbackBtn = controls[field.field]?.querySelector('button:not(:disabled)')
            if (fallbackBtn) fallbackBtn.focus()
            else more.value?.focus()
        }
    })
}

function togglePicker() {
    picking.value = !picking.value
    term.value = ''
    nextTick(() => (picking.value ? search : more).value?.focus())
}

function close() {
    if (picking.value) togglePicker()
    else expanded.value = false
}

function handleClear() {
    emit('clear')
    nextTick(() => focusPanelEntry())
}

watch(expanded, (open, wasOpen) => {
    added.value = open ? props.active.map(field => field.field) : []
    picking.value = false
    if (open && !skipAutoFocus) {
        nextTick(() => focusPanelEntry())
    } else if (!open && wasOpen) {
        nextTick(() => emit('focus-trigger'))
    }
})

watch(() => props.values, values => {
    if (!Object.keys(values).length) {
        added.value = []
        picking.value = false
    }
})

async function copy(event) {
    const copied = await copyToClipboard(filterParams(props.applied).toString(), event.currentTarget)
    window.showToast?.(copied ? i18n.copied : i18n.copyFailed, copied ? undefined : 'error')
}
</script>
