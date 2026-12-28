import { ref, type Ref } from 'vue'

interface PerPageOptions {
    currentApiUrl: () => string
    preferencesUrl: string
    csrf: string
    fetchEntities: (url: string) => Promise<any>
    addToUrl: (url: string, param: string, value: string) => string
    subscribeUrl: string
    isSubscriber: boolean
    beforeNavigate?: () => void
}

export function usePerPage(options: PerPageOptions) {
    const perPage: Ref<number> = ref(25)
    const isSubscriber: Ref<boolean> = ref(options.isSubscriber)
    const loading: Ref<boolean> = ref(false)
    const perPageOptions: Ref<number[]> = ref([])
    const subscriberPerPageOptions: Ref<number[]> = ref([])

    const setPerPage = (value: number) => {
        perPage.value = value
    }

    const setSubscriber = (value: boolean) => {
        isSubscriber.value = value
    }

    const setOptions = (opts: number[], subscriberOpts: number[]) => {
        perPageOptions.value = opts
        subscriberPerPageOptions.value = subscriberOpts
    }

    const isSubscriberOnly = (value: number): boolean => {
        return subscriberPerPageOptions.value.includes(value)
    }

    const selectPerPage = (value: number) => {
        if (!perPageOptions.value.includes(value)) return

        if (isSubscriberOnly(value) && !isSubscriber.value) {
            ;(window as any).openDialog('primary-dialog', options.subscribeUrl)
            return
        }

        const previousPerPage = perPage.value
        options.beforeNavigate?.()
        perPage.value = value

        // Re-fetch from page 1 with the new per_page param
        const fetchUrl = options.addToUrl(
            options.addToUrl(options.currentApiUrl(), 'pp', String(value)),
            'page', '1'
        )
        loading.value = true
        options.fetchEntities(fetchUrl).finally(() => {
            loading.value = false
        })

        // Sync browser URL
        const currentUrl = new URL(window.location.href)
        if (!currentUrl.searchParams.has('pp')) {
            const beforeUrl = new URL(window.location.href)
            beforeUrl.searchParams.set('pp', String(previousPerPage))
            window.history.replaceState(window.history.state, '', beforeUrl)
        }
        currentUrl.searchParams.set('pp', String(value))
        currentUrl.searchParams.delete('page')
        window.history.pushState({}, '', currentUrl)

        // Persist preference
        if (options.preferencesUrl) {
            fetch(options.preferencesUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': options.csrf,
                },
                body: JSON.stringify({ per_page: value }),
            })
        }
    }

    return {
        perPage,
        isSubscriber,
        loading,
        perPageOptions,
        subscriberPerPageOptions,
        setPerPage,
        setSubscriber,
        setOptions,
        isSubscriberOnly,
        selectPerPage,
    }
}
