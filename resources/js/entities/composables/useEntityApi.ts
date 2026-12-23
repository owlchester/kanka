import { onBeforeUnmount, ref, type Ref } from 'vue'

interface RequestMeta {
    isNavigation?: boolean
    isRetry?: boolean
}

interface EntityApiOptions {
    api: string
    onResponse: (response: any) => void
    onRequest?: (meta?: RequestMeta) => void
    beforeNavigate?: () => void
}

export function useEntityApi(options: EntityApiOptions) {
    const entities: Ref<any[]> = ref([])
    const entitiesData: Ref<any> = ref(null)
    const parent: Ref<any> = ref(null)
    const csrf: Ref<string> = ref('')
    const loading = ref(true)
    const fetching = ref(false)
    const paginating = ref(false)
    const apiError = ref(false)
    const retrying = ref(false)
    const columns: Ref<any[]> = ref([])
    const columnPreferences: Ref<string[]> = ref([])
    const ads: Ref<{ enabled: boolean; frequency: number }> = ref({ enabled: false, frequency: 7 })

    const importEntities = (response: any) => {
        entities.value = []
        entitiesData.value = response.entities
        response.entities.data.forEach((a: any) => {
            entities.value.push(a)
        })
        if (response.csrf !== undefined) {
            csrf.value = response.csrf
        }
        if (response.columns !== undefined) {
            columns.value = response.columns
        }
        if (response.columnPreferences !== undefined) {
            columnPreferences.value = response.columnPreferences
        }
        if (response.ads !== undefined) {
            ads.value = response.ads
        }
    }

    const clientId = typeof crypto !== 'undefined' && crypto.randomUUID
        ? crypto.randomUUID()
        : `${Date.now()}-${Math.random().toString(36).slice(2)}`
    let seq = 0
    let requestToken = 0
    let retryToken = 0
    let request: AbortController | undefined
    let lastUrl = ''
    let failedTarget: { url: string; onSuccess?: (response: any) => void; isNavigation?: boolean } | null = null
    onBeforeUnmount(() => request?.abort())

    const fetchEntities = (url: string, onSuccess?: (response: any) => void, meta?: RequestMeta) => {
        lastUrl = url
        request?.abort()
        const currentRequest = new AbortController()
        request = currentRequest
        const token = ++requestToken
        const currentSeq = ++seq
        fetching.value = true
        apiError.value = false
        failedTarget = null
        if (!meta?.isRetry) {
            retrying.value = false
            retryToken++
        }
        options.onRequest?.(meta)
        const { signal } = currentRequest
        return fetch(url, {
            signal,
            headers: {
                'X-Listing-Client': clientId,
                'X-Listing-Seq': String(currentSeq),
            },
        })
            .then(response => {
                if (!response.ok) throw new Error(`HTTP ${response.status}`)
                return response.json()
            })
            .then(response => {
                if (token !== requestToken) return
                fetching.value = false
                if (response.error) {
                    apiError.value = true
                    failedTarget = { url, onSuccess, isNavigation: Boolean(meta?.isNavigation) }
                    return response
                }
                apiError.value = false
                failedTarget = null
                importEntities(response)
                options.onResponse(response)
                onSuccess?.(response)
                return response
            })
            .catch(() => {
                if (token !== requestToken) return
                fetching.value = false
                apiError.value = true
                failedTarget = { url, onSuccess, isNavigation: Boolean(meta?.isNavigation) }
            })
    }

    const retry = () => {
        const target = failedTarget
        if (!target && !apiError.value) return Promise.resolve()
        const token = ++retryToken
        retrying.value = true
        return fetchEntities(
            target?.url || lastUrl || currentApiUrl(),
            target?.onSuccess,
            { isNavigation: Boolean(target?.isNavigation), isRetry: true },
        ).finally(() => {
            if (token === retryToken) retrying.value = false
        })
    }

    const loadInitial = () => {
        return fetchEntities(currentApiUrl())
    }

    const currentApiUrl = (): string => {
        const apiUrl = new URL(options.api, window.location.origin)
        // Use only browser URL params — do not carry over any params baked into options.api
        // (e.g. parent_id from a bookmarked URL), so back-navigation correctly clears parent_id.
        apiUrl.search = ''
        const browserParams = new URLSearchParams(window.location.search)
        browserParams.forEach((value, key) => {
            apiUrl.searchParams.append(key, value)
        })
        return apiUrl.toString()
    }

    const loadPage = (page: number) => {
        paginating.value = true
        options.beforeNavigate?.()
        const browserUrl = new URL(window.location.href)
        if (page > 1) {
            browserUrl.searchParams.set('page', String(page))
        } else {
            browserUrl.searchParams.delete('page')
        }
        window.history.pushState({}, '', browserUrl)
        const url = addToUrl(currentApiUrl(), 'page', String(page))
        return fetchEntities(url).finally(() => {
            paginating.value = false
        })
    }

    const addToUrl = (url: string, param: string, value: string): string => {
        const urlObject = new URL(url, window.location.origin)
        urlObject.searchParams.set(param, value)
        return urlObject.toString()
    }

    return {
        entities,
        entitiesData,
        parent,
        csrf,
        loading,
        fetching,
        paginating,
        apiError,
        retrying,
        columns,
        columnPreferences,
        ads,
        fetchEntities,
        retry,
        loadInitial,
        loadPage,
        addToUrl,
        currentApiUrl,
    }
}
