import { computed, onBeforeUnmount, ref } from 'vue'
import { activeValues, fieldKeys, filterParams, filterValues, listingUrl } from './filterState.js'

export function useListingFilters(config, api) {
    const fields = config?.fields || []
    const expanded = ref(false)
    const values = ref({})
    const pending = ref(false)
    const applied = computed(() => activeValues(fields, values.value))
    const active = computed(() => {
        const remaining = new Set(Object.keys(applied.value))
        const conditions = fields.filter(field => {
            const keys = fieldKeys(field)
            if (!keys.some(key => remaining.has(key))) return false
            keys.forEach(key => remaining.delete(key))
            return true
        })
        // Preserve filters from older bookmarks even when the module no longer offers the field.
        const saved = new Set([...remaining].map(key => key.replace(/_option$/, '')))
        return [...conditions, ...[...saved].map(field => ({ field, type: 'saved', label: field.replaceAll('_', ' ') }))]
    })

    let timer
    let previous = {}
    function cancel() {
        clearTimeout(timer)
        pending.value = false
    }

    function restore(filters) {
        cancel()
        values.value = filterValues(filters || {})
        previous = applied.value
    }

    async function apply() {
        clearTimeout(timer)
        const next = applied.value
        if (filterParams(previous).toString() === filterParams(next).toString() && !api.apiError.value) {
            pending.value = false
            return
        }

        // Snapshot session-only filters so Back restores the original list.
        const current = new URL(window.location.href)
        if (!current.searchParams.has('_clean')) {
            const before = listingUrl(current, previous)
            if (current.searchParams.has('page')) before.searchParams.set('page', current.searchParams.get('page'))
            window.history.replaceState(window.history.state, '', before)
        }
        window.history.pushState({}, '', listingUrl(current, next))
        previous = next
        pending.value = true
        await api.fetchEntities(api.currentApiUrl())
        if (applied.value === next) pending.value = false
    }

    function update(next, debounce = false) {
        values.value = next
        clearTimeout(timer)
        if (debounce) {
            pending.value = true
            timer = setTimeout(apply, 350)
        } else {
            apply()
        }
    }

    onBeforeUnmount(cancel)
    return { expanded, values, active, applied, pending, update, restore, cancel }
}
