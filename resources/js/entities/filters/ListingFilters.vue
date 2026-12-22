<template>
    <p v-if="!hidden && deletedStatus" role="status" class="text-warning text-sm">{{ i18n.warning }}</p>
    <div v-if="!hidden && !expanded && active.length" class="flex flex-wrap gap-2">
        <div v-for="field in active" :key="field.field" class="join max-w-full rounded-lg bg-primary/10 text-primary">
            <button type="button" class="join-item px-3 py-1.5 text-sm text-start truncate hover:underline"
                :title="summary(field)" @click="choose(field)">{{ summary(field) }}</button>
            <button type="button" class="join-item px-3 min-h-10 md:min-h-8 hover:bg-primary/10"
                :aria-label="i18n.remove + ' ' + field.label" @click="remove(field)">
                <i class="fa-regular fa-times" aria-hidden="true"></i>
            </button>
        </div>
    </div>
    <section v-if="!hidden && expanded" class="flex flex-col gap-4 rounded-xl bg-base-100 p-4" @keydown.esc="close">
        <div class="flex items-center justify-between gap-2">
            <span class="text-sm font-semibold text-base-content">{{ i18n.title }}</span>
            <div class="flex items-center gap-1">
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
            <div v-for="field in visible" :key="field.field" :ref="el => controls[field.field] = el"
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
                <div v-else-if="!isPresence(operator(field))" class="grid gap-2" :class="{ 'md:grid-cols-2': field.secondary }">
                    <FilterLookup v-if="field.type === 'lookup'" :field="field" :labels="labels[field.field] || {}"
                        :value="values[field.field]" :i18n="i18n"
                        @change="(value, names) => select(field, value, names)" />
                    <input v-else :type="field.type" class="w-full" :aria-label="field.label"
                        :value="values[field.field] ?? ''" :list="field.suggestions ? 'filter-' + field.field : null"
                        :placeholder="field.label" @input="set(field.field, $event.target.value, field.type === 'text')">
                    <input v-if="field.secondary" :type="field.type === 'date' ? 'date' : 'text'" class="w-full"
                        :aria-label="field.secondaryLabel" :placeholder="field.secondaryLabel"
                        :value="values[field.secondary] ?? ''" @input="set(field.secondary, $event.target.value, field.type !== 'date')">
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
            <button v-if="active.length" type="button" class="btn2 btn-error btn-outline btn-sm ms-auto" @click="$emit('clear')">{{ i18n.clear }}</button>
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
                        class="btn2 btn-sm bg-base-100" @click="choose(field)">{{ field.label }}</button>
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
})
const expanded = defineModel('expanded')
const emit = defineEmits(['update', 'clear'])
const { fields, i18n } = props.config
const labels = reactive({ ...props.config.labels })
const choices = [['', i18n.any], ['1', i18n.yes], ['0', i18n.no]]
const controls = {}
const search = ref()
const more = ref()
const term = ref('')
const picking = ref(false)
const added = ref([])
const selectedStatuses = computed(() => [].concat(props.values.status_id || []).filter(Boolean))
const deletedStatus = computed(() => selectedStatuses.value.some(id => id.startsWith('deleted:')))
const statuses = computed(() => {
    const icons = props.columns.find(column => column.key === 'status')?.icons || {}
    const options = { none: i18n.noStatus }
    for (const [id, status] of Object.entries(icons)) options[id] = status.tooltip
    for (const id of selectedStatuses.value) options[id] ??= i18n.deleted
    return options
})

const hasValue = field => props.active.some(item => item.field === field.field)
const visible = computed(() => [
    ...fields.filter(field => field.common || added.value.includes(field.field) || hasValue(field)),
    ...props.active.filter(field => field.type === 'saved'),
])
const matches = computed(() => fields.filter(field => !visible.value.includes(field)
    && field.label.toLocaleLowerCase().includes(term.value.trim().toLocaleLowerCase())))
const groups = computed(() => [...new Set(matches.value.map(field => field.group))])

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
    emit('update', { ...props.values, [key]: value }, debounce)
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
    const next = { ...props.values }
    for (const key of fieldKeys(field)) delete next[key]
    added.value = added.value.filter(key => key !== field.field)
    emit('update', next)
}

function choose(field) {
    expanded.value = true
    picking.value = false
    if (!added.value.includes(field.field)) added.value.push(field.field)
    nextTick(() => {
        const box = controls[field.field]
        const input = box?.querySelector('.ts-control input, input:checked, input:not([type=radio])') || box?.querySelector('select')
        input?.focus()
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

watch(expanded, open => {
    added.value = open ? props.active.map(field => field.field) : []
    picking.value = false
})

watch(() => props.values, values => {
    if (!Object.keys(values).length) {
        added.value = []
        picking.value = false
    }
})

async function copy(event) {
    await copyToClipboard(filterParams(props.applied).toString(), event.currentTarget)
    window.showToast(i18n.copied)
}
</script>
