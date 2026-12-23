import { computed, onBeforeUnmount, ref } from 'vue'
import { activeValues, clearUrl, fieldKeys, filterParams, filterValues, isCleanUrl, listingUrl } from './filterState.js'

export function useListingFilters(config, api, options = {}) {
    const fields = config?.fields || []
    const expanded = ref(false)
    const values = ref({})
    const debouncing = ref(false)
    const applying = ref(false)
    const navigating = ref(false)
    const draftVersion = ref(0)
    const confirmedVersion = ref(0)
    const pending = computed(() => debouncing.value || applying.value || navigating.value || Boolean(api.fetching?.value))
    const confirmed = computed(() =>
        !pending.value && !api.apiError.value && confirmedVersion.value === draftVersion.value,
    )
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
    let requestId = 0
    let inFlightKey = null
    let inFlightVersion = -1
    let reconcileVersion = null
    let previousStale = false

    function hasPendingNavigation() {
        return navigating.value || previousStale
    }

    function cancel() {
        clearTimeout(timer)
        debouncing.value = false
        applying.value = false
        navigating.value = false
        inFlightKey = null
        inFlightVersion = -1
        reconcileVersion = null
        previousStale = false
        requestId++
    }

    function getRevision() {
        return draftVersion.value
    }

    function getPrevious() {
        return previous
    }

    function beginNavigation() {
        clearTimeout(timer)
        debouncing.value = false
        applying.value = false
        inFlightKey = null
        inFlightVersion = -1
        requestId++
        navigating.value = true
        reconcileVersion = draftVersion.value
        previousStale = true
        return reconcileVersion
    }

    function finishNavigation() {
        navigating.value = false
    }

    function reconcileFromResponse(filters) {
        if (reconcileVersion === null) return false
        const expected = reconcileVersion
        reconcileVersion = null
        return restore(filters, expected)
    }

    function restore(filters, expectedRevision = null) {
        if (expectedRevision !== null && expectedRevision !== draftVersion.value) {
            return false
        }
        clearTimeout(timer)
        debouncing.value = false
        applying.value = false
        navigating.value = false
        inFlightKey = null
        inFlightVersion = -1
        reconcileVersion = null
        previousStale = false
        draftVersion.value++
        confirmedVersion.value = draftVersion.value
        values.value = filterValues(filters || {})
        previous = applied.value
        return true
    }

    function restorePreview(filters) {
        clearTimeout(timer)
        debouncing.value = false
        values.value = filterValues(filters || {})
        previous = applied.value
        return draftVersion.value
    }

    function snapshotBeforePush() {
        const current = new URL(window.location.href)
        if (options.beforeNavigate) {
            options.beforeNavigate()
            return
        }
        if (!isCleanUrl(current.search) && !previousStale) {
            const before = listingUrl(current, previous)
            if (current.searchParams.has('page')) before.searchParams.set('page', current.searchParams.get('page'))
            window.history.replaceState(window.history.state, '', before)
        }
    }

    async function apply() {
        clearTimeout(timer)
        debouncing.value = false
        const next = applied.value
        const nextKey = filterParams(next).toString()
        const targetVersion = draftVersion.value
        if (applying.value && inFlightKey === nextKey && inFlightVersion === targetVersion) {
            return
        }
        if (
            !previousStale &&
            filterParams(previous).toString() === nextKey &&
            !api.apiError.value &&
            confirmedVersion.value === targetVersion
        ) {
            applying.value = false
            return
        }

        // Snapshot session-only filters so Back restores the original list.
        snapshotBeforePush()
        navigating.value = false
        reconcileVersion = null
        previousStale = false
        const postSnapshot = new URL(window.location.href)
        window.history.pushState({}, '', listingUrl(postSnapshot, next))
        previous = next
        const id = ++requestId
        applying.value = true
        inFlightKey = nextKey
        inFlightVersion = targetVersion
        const response = await api.fetchEntities(api.currentApiUrl(), () => {
            if (targetVersion === draftVersion.value) {
                confirmedVersion.value = targetVersion
            }
        })
        if (id === requestId) {
            applying.value = false
            inFlightKey = null
            inFlightVersion = -1
            if (response && !response.error && targetVersion === draftVersion.value) {
                confirmedVersion.value = targetVersion
            }
        }
    }

    async function clear() {
        clearTimeout(timer)
        debouncing.value = false
        draftVersion.value++
        const targetVersion = draftVersion.value
        const current = new URL(window.location.href)
        const hadBookmark = current.searchParams.has('bookmark') || current.searchParams.has('_from')
        const hadFilters = filterParams(previous).toString() !== '' || filterParams(applied.value).toString() !== ''
        values.value = {}
        if (!hadBookmark && !hadFilters && !api.apiError.value && !previousStale) {
            navigating.value = false
            reconcileVersion = null
            applying.value = false
            confirmedVersion.value = targetVersion
            return
        }
        snapshotBeforePush()
        navigating.value = false
        reconcileVersion = null
        previousStale = false
        const postSnapshot = new URL(window.location.href)
        window.history.pushState({}, '', clearUrl(postSnapshot))
        previous = {}
        const id = ++requestId
        applying.value = true
        inFlightKey = '__clear__'
        inFlightVersion = targetVersion
        const response = await api.fetchEntities(api.currentApiUrl(), () => {
            if (targetVersion === draftVersion.value) {
                confirmedVersion.value = targetVersion
            }
        })
        if (id === requestId) {
            applying.value = false
            inFlightKey = null
            inFlightVersion = -1
            if (response && !response.error && targetVersion === draftVersion.value) {
                confirmedVersion.value = targetVersion
            }
        }
    }

    function update(next, debounce = false) {
        draftVersion.value++
        navigating.value = false
        reconcileVersion = null
        values.value = next
        clearTimeout(timer)
        if (debounce) {
            debouncing.value = true
            timer = setTimeout(apply, 350)
        } else {
            debouncing.value = false
            apply()
        }
    }

    function flush() {
        clearTimeout(timer)
        debouncing.value = false
        return apply()
    }

    onBeforeUnmount(cancel)
    return {
        expanded,
        values,
        active,
        applied,
        pending,
        confirmed,
        debouncing,
        update,
        flush,
        clear,
        restore,
        restorePreview,
        reconcileFromResponse,
        beginNavigation,
        finishNavigation,
        hasPendingNavigation,
        cancel,
        getRevision,
        getPrevious,
    }
}
