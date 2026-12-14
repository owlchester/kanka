import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { mergeMessages, readNewerMessages } from './thread.js'
import { matchingMessages, readPreference, writePreference } from './workspace.js'

export function useTranscript(props, layout) {
    const transcript = ref(null)
    const messages = ref([])
    const scenes = ref([])
    const firstVisible = ref(0)
    const currentScene = computed(() => atEnd.value && !browsing.value
        ? scenes.value.at(-1)
        : scenes.value.findLast(scene => scene.id <= firstVisible.value))
    const query = ref('')
    const visible = computed(() => matchingMessages(messages.value, query.value))
    const loading = ref(true)
    const ready = ref(false)
    const hasEarlier = ref(false)
    const paging = ref(false)
    const refreshing = ref(false)
    const retry = ref(null)
    const unread = ref(0)
    const atEnd = ref(true)
    const freshRolls = ref(new Set())
    const seenKey = `${props.storageKey}:seen`
    const lastVisit = Number(readPreference(seenKey))
    let seen = lastVisit
    const firstUnread = ref(null)
    let firstMessageId = 0
    let newest = 0
    // A jump into older history keeps the live tail separate until the two pages meet.
    const tail = ref(null)
    const browsing = computed(() => tail.value !== null)
    let observer
    let frame
    const timers = new Set()

    async function page(params) {
        const { data } = await window.axios.get(props.api, { params })
        return data.data
    }

    function firstRow() {
        const list = transcript.value?.querySelector('ol')
        if (!list) return null
        const top = transcript.value.getBoundingClientRect().top
        let start = 0
        let end = list.children.length
        while (start < end) {
            const mid = (start + end) >> 1
            if (list.children[mid].getBoundingClientRect().bottom <= top) start = mid + 1
            else end = mid
        }
        const row = list.children[start]
        return row?.dataset.messageId ? row : row?.nextElementSibling
    }

    function trackPosition() {
        const box = transcript.value
        if (!box) return
        atEnd.value = !browsing.value && box.scrollHeight - box.clientHeight - box.scrollTop < 32
        firstVisible.value = Number(firstRow()?.dataset.messageId ?? 0)
        if (!atEnd.value || query.value || document.hidden) return
        unread.value = 0
        const latest = messages.value.at(-1)?.id
        if (latest > seen) {
            seen = latest
            writePreference(seenKey, latest)
        }
    }

    function onScroll() {
        cancelAnimationFrame(frame)
        frame = requestAnimationFrame(trackPosition)
    }

    function moveTo(id, offset = 0) {
        const box = transcript.value
        if (!box) return
        const row = id && box.querySelector(`[data-message-id="${id}"]`)
        if (row) box.scrollTop += row.getBoundingClientRect().top - box.getBoundingClientRect().top - offset
        else box.scrollTop = box.scrollHeight
        trackPosition()
    }

    function anchor() {
        const row = firstRow()
        const offset = row && row.getBoundingClientRect().top - transcript.value.getBoundingClientRect().top
        return () => moveTo(row?.dataset.messageId, offset)
    }

    watch(layout, async () => {
        if (!ready.value) return
        const restore = atEnd.value ? () => moveTo() : anchor()
        await nextTick()
        restore()
    })

    let beforeFilter
    watch(query, async (value, previous) => {
        if (!previous) beforeFilter = atEnd.value ? () => moveTo() : anchor()
        await nextTick()
        if (!value) beforeFilter?.()
        else if (transcript.value) transcript.value.scrollTop = 0
        trackPosition()
    })

    async function load() {
        loading.value = true
        tail.value = null
        retry.value = null
        try {
            const data = await page()
            messages.value = data.messages
            scenes.value = data.scenes ?? []
            firstMessageId = Number(data.first_message_id ?? 0)
            hasEarlier.value = data.previous
            newest = data.messages.at(-1)?.id ?? 0
            firstUnread.value = lastVisit ? data.messages.find(item => item.id > lastVisit)?.id : null
            ready.value = true
        } catch {
            ready.value = false
        } finally {
            loading.value = false
        }
        await nextTick()
        if (!ready.value) return
        if (lastVisit && hasEarlier.value && messages.value[0]?.id > lastVisit) {
            // A long absence can put the first unread message before the live page.
            firstUnread.value = null
            await openHistory(lastVisit)
        } else moveTo(firstUnread.value, 40)
    }

    async function earlier() {
        const oldest = messages.value[0]?.id
        if (!hasEarlier.value || paging.value || !oldest) return
        paging.value = true
        retry.value = null
        try {
            const data = await page({ oldest })
            const restore = anchor()
            messages.value = mergeMessages(messages.value, data.messages)
            hasEarlier.value = data.previous
            if (!data.previous && messages.value[0]?.id) firstMessageId = messages.value[0].id
            await nextTick()
            restore()
            transcript.value?.focus({ preventScroll: true })
        } catch {
            retry.value = earlier
        } finally {
            paging.value = false
        }
    }

    async function jumpToScene(id) {
        if (paging.value) return
        if (messages.value.some(item => item.id === id)) {
            moveTo(id)
            transcript.value?.focus({ preventScroll: true })
            return
        }
        await openHistory(id - 1, id)
    }

    async function openHistory(cursor, sceneId = null) {
        paging.value = true
        retry.value = null
        try {
            const data = await page({ newest: cursor })
            if (sceneId && data.messages[0]?.id !== sceneId) {
                scenes.value = scenes.value.filter(scene => scene.id !== sceneId)
                return
            }
            if (!data.messages.length) return
            if (!sceneId) firstUnread.value = data.messages[0].id
            if (!tail.value) tail.value = { messages: messages.value, previous: hasEarlier.value }
            messages.value = data.messages
            hasEarlier.value = firstMessageId > 0 ? data.messages[0].id > firstMessageId : true
            mergeTail()
            await nextTick()
            moveTo(sceneId ?? data.messages[0].id, sceneId ? 0 : 40)
            if (sceneId) transcript.value?.focus({ preventScroll: true })
        } catch {
            retry.value = () => openHistory(cursor, sceneId)
        } finally {
            paging.value = false
        }
    }

    function mergeTail() {
        if (messages.value.at(-1)?.id >= tail.value.messages[0]?.id) {
            messages.value = mergeMessages(messages.value, tail.value.messages)
            tail.value = null
        }
    }

    async function later() {
        if (!browsing.value || paging.value) return
        paging.value = true
        retry.value = null
        try {
            const data = await page({ newest: messages.value.at(-1)?.id ?? 0 })
            if (!tail.value) return
            messages.value = mergeMessages(messages.value, data.messages)
            mergeTail()
            if (!data.more_newer) tail.value = null
            await nextTick()
            trackPosition()
        } catch {
            retry.value = later
        } finally {
            paging.value = false
        }
    }

    async function latest() {
        if (tail.value) {
            messages.value = tail.value.messages
            hasEarlier.value = tail.value.previous
            tail.value = null
        }
        query.value = ''
        await nextTick()
        moveTo()
    }

    function receive(incoming, fresh = false) {
        const live = tail.value?.messages ?? messages.value
        const existing = new Set(live.map(row => row.id))
        const newRows = fresh ? incoming.filter(item => !existing.has(item.id)) : []
        const changedScenes = incoming.filter(item => item.kind === 'scene')
        if (changedScenes.length) scenes.value = mergeMessages(scenes.value, changedScenes)
        if (tail.value) {
            const updates = incoming.filter(item => messages.value.some(row => row.id === item.id))
            if (updates.length) messages.value = mergeMessages(messages.value, updates)
            tail.value.messages = mergeMessages(live, incoming.filter(item => fresh || existing.has(item.id)))
        } else {
            messages.value = mergeMessages(messages.value, incoming)
        }
        for (const item of newRows) {
            if (item.kind !== 'roll') continue
            freshRolls.value.add(item.id)
            const timer = setTimeout(() => {
                freshRolls.value.delete(item.id)
                timers.delete(timer)
            }, 1200)
            timers.add(timer)
        }
        return newRows.length
    }

    function remove(id) {
        messages.value = messages.value.filter(item => item.id !== id)
        scenes.value = scenes.value.filter(item => item.id !== id)
        if (tail.value) tail.value.messages = tail.value.messages.filter(item => item.id !== id)
    }

    let refreshAgain = false
    async function refresh() {
        if (refreshing.value) {
            refreshAgain = true
            return
        }
        refreshing.value = true
        if (retry.value === refresh) retry.value = null
        try {
            await readNewerMessages(newest, cursor => page({ newest: cursor }), async (incoming, cursor) => {
                const follow = atEnd.value && !query.value && !browsing.value
                const count = receive(incoming, true)
                newest = cursor
                await nextTick()
                if (follow) moveTo()
                else unread.value += count
            })
        } catch {
            retry.value = refresh
        } finally {
            refreshing.value = false
            if (refreshAgain) {
                refreshAgain = false
                refresh()
            }
        }
    }

    async function changed(event) {
        if (!ready.value || !event) return
        if (event.action === 'created') return refresh()
        if (event.action === 'deleted') return remove(event.id)
        if (event.action !== 'updated') return
        retry.value = null
        const loaded = messages.value.some(item => item.id === event.id) || tail.value?.messages.some(item => item.id === event.id)
        if (!loaded && !scenes.value.some(item => item.id === event.id)) return
        try {
            const data = await page({ id: event.id })
            if (loaded) receive(data.messages)
            else scenes.value = mergeMessages(scenes.value, data.messages)
        } catch {
            retry.value = () => changed(event)
        }
    }

    onMounted(() => {
        observer = new ResizeObserver(() => {
            if (atEnd.value && ready.value && !browsing.value && !query.value) moveTo()
            else trackPosition()
        })
        observer.observe(transcript.value)
        document.addEventListener('visibilitychange', trackPosition)
        load()
    })
    onUnmounted(() => {
        observer?.disconnect()
        document.removeEventListener('visibilitychange', trackPosition)
        cancelAnimationFrame(frame)
        timers.forEach(timer => clearTimeout(timer))
    })

    return {
        transcript, messages, visible, scenes, currentScene, query, atEnd, firstUnread, unread, freshRolls,
        ready, loading, hasEarlier, browsing, paging, refreshing, retry,
        load, refresh, earlier, later, latest, jumpToScene, onScroll, receive, remove, changed,
    }
}
