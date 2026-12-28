import test from 'node:test'
import assert from 'node:assert/strict'
import { filtersFromUrl } from './filterState.js'
import { useListingFilters } from './useListingFilters.js'
import { useEntityApi } from '../composables/useEntityApi.ts'

function setupBrowser(initialHref = 'https://example.test/w/1/entities/1') {
    const historyStack = [{ state: null, url: initialHref }]
    let index = 0
    const windowMock = {
        location: {
            href: initialHref,
            get search() { return new URL(this.href).search },
            get origin() { return new URL(this.href).origin },
        },
        history: {
            get state() { return historyStack[index].state },
            replaceState(state, _, url) {
                const href = String(url)
                historyStack[index] = { state, url: href }
                windowMock.location.href = href
            },
            pushState(state, _, url) {
                const href = String(url)
                historyStack.splice(index + 1)
                historyStack.push({ state, url: href })
                index = historyStack.length - 1
                windowMock.location.href = href
            },
        },
    }
    globalThis.window = windowMock
    return {
        windowMock,
        historyStack,
        currentUrl: () => new URL(windowMock.location.href),
    }
}

test('flushes debounced mobile name input once and combines with other filters', async () => {
    const env = setupBrowser()
    const requests = []
    const api = {
        apiError: { value: false },
        currentApiUrl: () => env.windowMock.location.href,
        fetchEntities: async (url) => {
            requests.push(url)
            return { error: false }
        },
    }

    const filters = useListingFilters({ fields: [{ field: 'name' }, { field: 'type' }] }, api)
    filters.update({ name: 'Rowan' }, true)
    assert.equal(filters.pending.value, true)
    assert.equal(requests.length, 0)

    await filters.flush()
    await filters.flush()
    assert.equal(requests.length, 1)
    assert.equal(new URL(requests[0]).searchParams.get('name'), 'Rowan')

    filters.update({ ...filters.values.value, type: 'Ranger' }, false)
    await Promise.resolve()
    assert.equal(requests.length, 2)
    const params = new URL(requests[1]).searchParams
    assert.equal(params.get('name'), 'Rowan')
    assert.equal(params.get('type'), 'Ranger')
})

test('clear removes bookmark and _from while preserving prior history entry', async () => {
    const env = setupBrowser('https://example.test/w/1/entities/1?_clean=true&_from=bookmark&bookmark=7&tags[]=8')
    const requests = []
    const api = {
        apiError: { value: false },
        currentApiUrl: () => env.windowMock.location.href,
        fetchEntities: async (url) => {
            requests.push(url)
            return { error: false }
        },
    }

    const filters = useListingFilters({ fields: [{ field: 'tags', multiple: true }] }, api)
    filters.restore({ tags: ['8'] })
    await filters.clear()

    assert.equal(env.historyStack.length, 2)
    assert.equal(new URL(env.historyStack[0].url).searchParams.get('bookmark'), '7')
    assert.equal(new URL(env.historyStack[0].url).searchParams.get('_from'), 'bookmark')

    const clearedParams = env.currentUrl().searchParams
    assert.equal(clearedParams.has('bookmark'), false)
    assert.equal(clearedParams.has('_from'), false)
    assert.equal(clearedParams.get('_clean'), '1')
    assert.deepEqual(filters.values.value, {})
})

test('slow Back response does not overwrite newer local input', async () => {
    setupBrowser()
    const api = {
        apiError: { value: false },
        currentApiUrl: () => globalThis.window.location.href,
        fetchEntities: async () => ({ error: false }),
    }
    const filters = useListingFilters({ fields: [{ field: 'name' }] }, api)
    const popRevision = filters.beginNavigation()
    assert.equal(filters.pending.value, true)
    assert.equal(filters.confirmed.value, false)

    // User types before the slow Back response resolves
    filters.update({ name: 'NewInput' }, true)

    const appliedOld = filters.restore({ name: 'StaleBack' }, popRevision)
    assert.equal(appliedOld, false)
    assert.equal(filters.values.value.name, 'NewInput')
    assert.equal(filters.confirmed.value, false)
    filters.cancel()
})

test('A -> B -> A overlapping requests keep confirmed false until third request completes', async () => {
    const env = setupBrowser()
    const resolvers = []
    const api = {
        apiError: { value: false },
        fetching: { value: false },
        currentApiUrl: () => env.windowMock.location.href,
        fetchEntities: (_url, onSuccess) => new Promise((resolve) => {
            resolvers.push(() => {
                onSuccess?.({ error: false })
                resolve({ error: false })
            })
        }),
    }

    const filters = useListingFilters({ fields: [{ field: 'type' }] }, api)
    filters.update({ type: 'A' }, false)
    assert.equal(filters.pending.value, true)
    assert.equal(filters.confirmed.value, false)

    filters.update({ type: 'B' }, false)
    filters.update({ type: 'A' }, false)
    assert.equal(resolvers.length, 3)

    // First A finishes out of order while third A is still open
    resolvers[0]()
    await Promise.resolve()
    assert.equal(filters.pending.value, true)
    assert.equal(filters.confirmed.value, false)

    // Second B finishes
    resolvers[1]()
    await Promise.resolve()
    assert.equal(filters.pending.value, true)
    assert.equal(filters.confirmed.value, false)

    // Third A confirms
    resolvers[2]()
    await Promise.resolve()
    assert.equal(filters.pending.value, false)
    assert.equal(filters.confirmed.value, true)
})

test('editing just before Retry keeps confirmed false until newer edit confirms', async () => {
    const env = setupBrowser()
    let fail = true
    let failedCallback = null
    const api = {
        apiError: { value: false },
        currentApiUrl: () => env.windowMock.location.href,
        fetchEntities: async (_url, onSuccess) => {
            if (fail) {
                api.apiError.value = true
                failedCallback = onSuccess
                return { error: true }
            }
            api.apiError.value = false
            onSuccess?.({ error: false })
            return { error: false }
        },
    }

    const filters = useListingFilters({ fields: [{ field: 'type' }] }, api)
    await filters.update({ type: 'Paladin' }, false)
    assert.equal(filters.confirmed.value, false)

    // User begins a new debounced edit before clicking Retry
    filters.update({ type: 'Mage' }, true)
    assert.equal(filters.debouncing.value, true)

    // Retry for the failed Paladin transition succeeds before debounce fires
    fail = false
    api.apiError.value = false
    failedCallback?.({ error: false })

    // Confirmed must remain false because draft 'Mage' is still unconfirmed
    assert.equal(filters.confirmed.value, false)
    await filters.flush()
    assert.equal(filters.confirmed.value, true)
})

test('Sequence A: Sort superseding slow Back clears navigating and confirms listing', async () => {
    const env = setupBrowser('https://example.test/w/1/entities/1?type=Ranger&_clean=1')
    const deferred = []
    let filters
    const api = useEntityApi({
        api: 'https://example.test/w/1/t/1/api',
        onRequest(meta) {
            if (!meta?.isNavigation) {
                filters.finishNavigation()
            }
        },
        onResponse(response) {
            filters.reconcileFromResponse(response.filters?.values)
        },
    })
    filters = useListingFilters({ fields: [{ field: 'type' }] }, api)

    const origFetch = globalThis.fetch
    globalThis.fetch = (url, init) => new Promise((resolve, reject) => {
        init?.signal?.addEventListener('abort', () => reject(new Error('Aborted')))
        deferred.push({ url, resolve })
    })

    try {
        // 1. Slow clean-URL Back starts with preview
        const rev = filters.beginNavigation()
        filters.restorePreview({ type: 'Ranger' })
        assert.equal(filters.pending.value, true)
        assert.equal(filters.confirmed.value, false)
        const backPromise = api.fetchEntities(
            'https://example.test/w/1/t/1/api?type=Ranger&_clean=1',
            (res) => {
                if (!filters.restore(res.filters?.values, rev)) {
                    filters.finishNavigation()
                }
            },
            { isNavigation: true },
        )

        // 2. Sort starts before Back completes, aborting Back
        const sortPromise = api.fetchEntities('https://example.test/w/1/t/1/api?type=Ranger&order=name&_clean=1')
        assert.equal(deferred.length, 2)

        // Resolve Sort response
        deferred[1].resolve({
            ok: true,
            json: async () => ({
                error: false,
                entities: { data: [] },
                filters: { values: { type: 'Ranger' } },
            }),
        })
        await sortPromise
        await backPromise

        assert.equal(filters.pending.value, false)
        assert.equal(filters.confirmed.value, true)
        assert.deepEqual(filters.values.value, { type: 'Ranger' })
    } finally {
        globalThis.fetch = origFetch
    }
})

test('Sequence B: starting a new edit clears apiError so Retry cannot abort the new fetch', async () => {
    const env = setupBrowser()
    const fetchCalls = []
    let mode = 'fail'
    let resolveSecond
    const origFetch = globalThis.fetch
    globalThis.fetch = (url, init) => {
        fetchCalls.push({ url: String(url), aborted: false, init })
        const entry = fetchCalls[fetchCalls.length - 1]
        if (mode === 'fail') {
            return Promise.resolve({ ok: false, status: 500 })
        }
        return new Promise((resolve, reject) => {
            init?.signal?.addEventListener('abort', () => {
                entry.aborted = true
                reject(new Error('Aborted'))
            })
            resolveSecond = resolve
        })
    }

    try {
        const api = useEntityApi({
            api: 'https://example.test/w/1/t/1/api',
            onResponse() {},
        })
        const filters = useListingFilters({ fields: [{ field: 'name' }] }, api)

        // First update fails -> Retry available
        filters.update({ name: 'Broken' }, true)
        await filters.flush()
        assert.equal(api.apiError.value, true)
        assert.equal(filters.confirmed.value, false)

        // New edit fetch starts -> apiError clears immediately, Retry becomes a no-op
        mode = 'pending'
        filters.update({ name: 'Valid' }, true)
        const secondUpdate = filters.flush()
        assert.equal(api.apiError.value, false)
        assert.equal(fetchCalls.length, 2)

        await api.retry()
        assert.equal(fetchCalls.length, 2)
        assert.equal(fetchCalls[1].aborted, false)

        resolveSecond({
            ok: true,
            json: async () => ({
                error: false,
                entities: { data: [] },
                filters: { values: { name: 'Valid' } },
            }),
        })
        await secondUpdate
        assert.equal(api.apiError.value, false)
        assert.equal(filters.confirmed.value, true)
    } finally {
        globalThis.fetch = origFetch
    }
})

test('apply() and clear() preserve order and pp written by beforeNavigate snapshot', async () => {
    const env = setupBrowser('https://example.test/w/1/entities/1?bookmark=9&_from=bookmark')
    const api = {
        apiError: { value: false },
        fetching: { value: false },
        currentApiUrl: () => env.windowMock.location.href,
        fetchEntities: async (_url, onSuccess) => {
            onSuccess?.({ error: false })
            return { error: false }
        },
    }

    let snapshotParams = { order: 'clear', pp: '25' }
    const filters = useListingFilters(
        { fields: [{ field: 'type' }] },
        api,
        {
            beforeNavigate() {
                const u = new URL(env.windowMock.location.href)
                u.searchParams.set('order', snapshotParams.order)
                u.searchParams.set('pp', snapshotParams.pp)
                env.windowMock.history.replaceState(env.windowMock.history.state, '', u)
            },
        },
    )

    await filters.update({ type: 'Wizard' }, false)
    let pushed = env.currentUrl()
    assert.equal(pushed.searchParams.get('order'), 'clear')
    assert.equal(pushed.searchParams.get('pp'), '25')
    assert.equal(pushed.searchParams.get('type'), 'Wizard')
    assert.equal(pushed.searchParams.get('_clean'), '1')

    snapshotParams = { order: 'name', pp: '45' }
    await filters.clear()
    pushed = env.currentUrl()
    assert.equal(pushed.searchParams.get('order'), 'name')
    assert.equal(pushed.searchParams.get('pp'), '45')
    assert.equal(pushed.searchParams.has('type'), false)
    assert.equal(pushed.searchParams.has('bookmark'), false)
    assert.equal(pushed.searchParams.has('_from'), false)
    assert.equal(pushed.searchParams.get('_clean'), '1')
})

test('non-clean slow Back followed by Sort preserves destination criteria on both history entries and confirms', async () => {
    const env = setupBrowser('https://example.test/w/1/entities/1?name=Slow')
    const deferred = []
    let filters
    const snapshot = () => {
        const current = new URL(env.windowMock.location.href)
        const snapped = (current.searchParams.get('_clean') === '1' || filters.hasPendingNavigation())
            ? new URL(current.href)
            : new URL(`https://example.test/w/1/entities/1?name=${encodeURIComponent(filters.getPrevious().name || '')}&_clean=1`)
        if (!snapped.searchParams.has('order')) snapped.searchParams.set('order', 'clear')
        if (!snapped.searchParams.has('pp')) snapped.searchParams.set('pp', '25')
        env.windowMock.history.replaceState(env.windowMock.history.state, '', snapped)
    }

    const api = useEntityApi({
        api: 'https://example.test/w/1/t/1/api',
        beforeNavigate: snapshot,
        onRequest(meta) {
            if (!meta?.isNavigation) {
                filters.finishNavigation()
            }
        },
        onResponse(response) {
            filters.reconcileFromResponse(response.filters?.values)
        },
    })
    filters = useListingFilters({ fields: [{ field: 'name' }] }, api, { beforeNavigate: snapshot })

    const origFetch = globalThis.fetch
    globalThis.fetch = (url, init) => new Promise((resolve, reject) => {
        init?.signal?.addEventListener('abort', () => reject(new Error('Aborted')))
        deferred.push({ url: String(url), resolve })
    })

    try {
        // Seed outgoing state as name=Ada (leaving Slow behind in historyStack[0])
        filters.update({ name: 'Ada' }, true)
        const p1 = filters.flush()
        const initResolve = deferred.shift()
        initResolve?.resolve({
            ok: true,
            json: async () => ({ error: false, entities: { data: [] }, filters: { values: { name: 'Ada' } } }),
        })
        await p1

        // Simulate browser Back to non-clean ?name=Slow
        env.windowMock.history.pushState(null, '', 'https://example.test/w/1/entities/1?name=Slow')
        const backRev = filters.beginNavigation()
        const backPromise = api.fetchEntities(
            api.currentApiUrl(),
            (res) => {
                if (!filters.restore(res.filters?.values, backRev)) {
                    filters.finishNavigation()
                }
            },
            { isNavigation: true },
        )

        // Immediately Sort BEFORE Back returns
        snapshot()
        const beforeSortHref = env.windowMock.location.href
        const nextSortUrl = new URL(beforeSortHref)
        nextSortUrl.searchParams.set('order', 'name')
        env.windowMock.history.pushState({}, '', nextSortUrl)
        const sortPromise = api.fetchEntities(api.currentApiUrl())

        // Both prior Back entry and new Sort entry retain name=Slow (NOT Ada)
        assert.equal(new URL(beforeSortHref).searchParams.get('name'), 'Slow')
        assert.equal(env.currentUrl().searchParams.get('name'), 'Slow')
        assert.equal(env.currentUrl().searchParams.get('order'), 'name')
        assert.ok(new URL(deferred[deferred.length - 1].url).searchParams.get('name') === 'Slow')

        // Resolve Sort response
        deferred[deferred.length - 1].resolve({
            ok: true,
            json: async () => ({ error: false, entities: { data: [] }, filters: { values: { name: 'Slow' } } }),
        })
        await sortPromise
        await backPromise

        assert.equal(filters.pending.value, false)
        assert.equal(filters.confirmed.value, true)
        assert.deepEqual(filters.values.value, { name: 'Slow' })
    } finally {
        globalThis.fetch = origFetch
    }
})

test('grid child navigation drops parent_id_option from destination URL while preserving prior filtered entry', () => {
    const env = setupBrowser('https://example.test/w/1/entities/1?type=Wizard&parent_id=50&parent_id_option=exclude&_clean=1')
    const api = {
        apiError: { value: false },
        fetching: { value: false },
        currentApiUrl: () => env.windowMock.location.href,
        fetchEntities: async () => ({ error: false }),
    }
    const filters = useListingFilters(
        { fields: [{ field: 'type' }, { field: 'parent_id' }] },
        api,
    )
    filters.restore({ type: 'Wizard', parent_id: '50', parent_id_option: 'exclude' })

    // Replicate EntityListing::navigateGridParent(101)
    const destination = new URL(env.windowMock.location.href)
    destination.searchParams.set('parent_id', '101')
    destination.searchParams.delete('parent_id_option')
    destination.searchParams.delete('page')
    env.windowMock.history.pushState({}, '', destination)
    filters.restore(filtersFromUrl(destination.search))

    // Prior history entry keeps its explicit parent_id_option filter untouched
    const priorUrl = new URL(env.historyStack[0].url)
    assert.equal(priorUrl.searchParams.get('parent_id'), '50')
    assert.equal(priorUrl.searchParams.get('parent_id_option'), 'exclude')

    // Child destination keeps non-parent filters and drops parent_id_option for entry/refresh parity
    const childUrl = env.currentUrl()
    assert.equal(childUrl.searchParams.get('parent_id'), '101')
    assert.equal(childUrl.searchParams.has('parent_id_option'), false)
    assert.equal(childUrl.searchParams.get('type'), 'Wizard')
    assert.deepEqual(filters.values.value, { type: 'Wizard' })
})
