import { ref, type Ref } from 'vue'

interface OrderingOptions {
    currentApiUrl: () => string
    fetchEntities: (url: string) => Promise<any>
    addToUrl: (url: string, param: string, value: string) => string
    beforeNavigate?: () => void
}

export function useOrdering(options: OrderingOptions) {
    const order: Ref<Record<string, string>> = ref({})
    const ordering = ref(false)

    const setOrder = (orderData: Record<string, string> | any[]) => {
        order.value = Array.isArray(orderData) ? {} : (orderData || {})
    }

    const orderBy = (field: string, sortKey?: string | null) => {
        ordering.value = true
        const sortField = sortKey || field

        options.beforeNavigate?.()
        const url = new URL(options.currentApiUrl())
        const currentUrl = new URL(window.location.href)

        if (!currentUrl.searchParams.has('order')) {
            const beforeUrl = new URL(window.location.href)
            const entries = Object.entries(order.value)
            if (entries.length === 0) {
                beforeUrl.searchParams.set('order', 'clear')
            } else {
                const [prevField, prevDir] = entries[0]
                beforeUrl.searchParams.set('order', prevField)
                if (prevDir.toLowerCase() === 'desc') {
                    beforeUrl.searchParams.set('desc', '1')
                }
            }
            window.history.replaceState(window.history.state, '', beforeUrl)
        }

        url.searchParams.delete('reset-filter')
        url.searchParams.delete('page')
        currentUrl.searchParams.delete('reset-filter')
        currentUrl.searchParams.delete('page')

        if (isOrderingAscending(sortField)) {
            // ASC → DESC
            url.searchParams.set('order', sortField)
            url.searchParams.set('desc', '1')
            currentUrl.searchParams.set('order', sortField)
            currentUrl.searchParams.set('desc', '1')
            order.value = { [sortField]: 'desc' }
        } else if (isOrdering(sortField)) {
            // DESC → reset (clear sort)
            url.searchParams.set('order', 'clear')
            url.searchParams.delete('desc')
            currentUrl.searchParams.set('order', 'clear')
            currentUrl.searchParams.delete('desc')
            order.value = {}
        } else {
            // Not sorted → ASC
            url.searchParams.set('order', sortField)
            url.searchParams.delete('desc')
            currentUrl.searchParams.set('order', sortField)
            currentUrl.searchParams.delete('desc')
            order.value = { [sortField]: 'asc' }
        }

        options.fetchEntities(url.toString()).finally(() => {
            ordering.value = false
        })

        window.history.pushState({}, '', currentUrl)
    }

    const isOrdering = (field: string): boolean => {
        return !!order.value[field]
    }

    const isOrderingAscending = (field: string): boolean => {
        return order.value[field]?.toLowerCase() === 'asc'
    }

    const orderByClass = (field: string): string => {
        const css = 'flex items-center gap-2 px-2'
        return isOrdering(field) ? css + ' font-extrabold' : css
    }

    const orderByIcon = (field: string): string => {
        return isOrderingAscending(field)
            ? 'fa-regular fa-arrow-down-a-z'
            : 'fa-regular fa-arrow-down-z-a'
    }

    return {
        order,
        ordering,
        setOrder,
        orderBy,
        isOrdering,
        isOrderingAscending,
        orderByClass,
        orderByIcon,
    }
}
