import { onBeforeUnmount, ref, type Ref } from 'vue'

interface EntityApiOptions {
    api: string
    onResponse: (response: any) => void
}

export function useEntityApi(options: EntityApiOptions) {
    const entities: Ref<any[]> = ref([])
    const entitiesData: Ref<any> = ref(null)
    const parent: Ref<any> = ref(null)
    const csrf: Ref<string> = ref('')
    const loading = ref(true)
    const paginating = ref(false)
    const apiError = ref(false)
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

    let request: AbortController | undefined
    onBeforeUnmount(() => request?.abort())

    const fetchEntities = (url: string) => {
        request?.abort()
        request = new AbortController()
        const { signal } = request
        return fetch(url, { signal })
            .then(response => response.json())
            .then(response => {
                if (signal.aborted) return
                if (response.error) {
                    apiError.value = true
                    return response
                }
                apiError.value = false
                importEntities(response)
                options.onResponse(response)
                return response
            })
            .catch(() => {
                if (!signal.aborted) apiError.value = true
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
        const url = addToUrl(currentApiUrl(), 'page', String(page))
        return fetchEntities(url).then(() => {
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
        paginating,
        apiError,
        columns,
        columnPreferences,
        ads,
        fetchEntities,
        loadInitial,
        loadPage,
        addToUrl,
        currentApiUrl,
    }
}
