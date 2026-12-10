<template>
    <div class="box-conversation flex min-w-0 flex-col overflow-hidden rounded-lg bg-base-100">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-base-300/60 bg-base-200/50 px-4 py-2.5">
            <div class="flex min-w-0 items-center gap-2">
                <div v-if="participantsList.length" class="flex -space-x-2 overflow-hidden">
                    <template v-for="item in participantsList.slice(0, 6)" :key="item.id">
                        <img
                            v-if="item.avatar"
                            :src="item.avatar"
                            :alt="item.name"
                            :title="item.name"
                            class="inline-block h-6 w-6 rounded-full object-cover ring-2 ring-base-100"
                        >
                        <span
                            v-else
                            :title="item.name"
                            class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-base-300 text-[10px] font-semibold uppercase ring-2 ring-base-100"
                        >
                            {{ item.name.slice(0, 1) }}
                        </span>
                    </template>
                    <span
                        v-if="participantsList.length > 6"
                        class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-base-300 text-[10px] font-semibold ring-2 ring-base-100"
                    >
                        +{{ participantsList.length - 6 }}
                    </span>
                </div>
                <button
                    v-if="canManage && participants"
                    type="button"
                    class="btn2 btn-sm btn-ghost gap-1.5 text-xs"
                    :aria-expanded="showParticipants"
                    @click="toggleParticipantsDrawer"
                >
                    <i class="fa-solid fa-users" aria-hidden="true"></i>
                    <span>{{ trans.participants }} ({{ participantsList.length }})</span>
                    <i class="fa-solid text-[10px]" :class="showParticipants ? 'fa-chevron-up' : 'fa-chevron-down'" aria-hidden="true"></i>
                </button>
                <span v-else class="text-xs text-base-content/75">
                    {{ trans.participants }} ({{ participantsList.length }})
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <div class="relative">
                    <input
                        v-model="filterQuery"
                        type="search"
                        class="w-36 rounded-lg py-1 pr-2 text-xs sm:w-44"
                        :placeholder="trans.filter_placeholder"
                        :aria-label="trans.filter_placeholder"
                    >
                </div>
                <button
                    type="button"
                    class="btn2 btn-sm btn-ghost"
                    :title="trans.refresh"
                    :aria-label="trans.refresh"
                    :disabled="busy || loadingEarlier || !ready"
                    @click="refresh"
                >
                    <i class="fa-solid fa-arrows-rotate" :class="refreshing ? 'fa-spin' : ''" aria-hidden="true"></i>
                </button>
                <button
                    v-if="messages.length"
                    type="button"
                    class="btn2 btn-sm btn-ghost"
                    :title="trans.export_markdown"
                    :aria-label="trans.export_markdown"
                    @click="exportTranscript"
                >
                    <i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div v-if="showParticipants && canManage" class="border-b border-base-300/60 bg-base-200/30 px-4 py-3">
            <div v-if="participantsList.length" class="mb-3 flex flex-wrap gap-1.5">
                <div
                    v-for="item in participantsList"
                    :key="item.id"
                    class="inline-flex items-center gap-1.5 rounded-full bg-base-200 py-1 pl-1.5 pr-2 text-xs"
                >
                    <img v-if="item.avatar" :src="item.avatar" alt="" class="h-5 w-5 rounded-full object-cover">
                    <span v-else class="flex h-5 w-5 items-center justify-center rounded-full bg-base-300 text-[10px] font-semibold uppercase">
                        {{ item.name.slice(0, 1) }}
                    </span>
                    <a v-if="item.url" :href="item.url" class="text-link max-w-36 truncate">{{ item.name }}</a>
                    <span v-else class="max-w-36 truncate">{{ item.name }}</span>
                    <button
                        v-if="item.delete_url"
                        type="button"
                        class="ml-0.5 text-base-content/60 hover:text-error"
                        :disabled="participantBusy"
                        :aria-label="`${trans.remove} ${item.name}`"
                        @click="removeParticipant(item)"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <p v-else class="mb-2 text-xs text-base-content/75">{{ trans.no_participants }}</p>

            <div v-if="target === 'entity' && mentionUrl" class="relative max-w-sm">
                <input
                    v-model="participantQuery"
                    type="search"
                    class="w-full rounded-lg text-sm"
                    :placeholder="trans.search_entity"
                    :disabled="participantBusy"
                    @input="onParticipantSearch"
                >
                <div
                    v-if="participantResults.length || (participantQuery.trim().length >= 2 && !participantSearching)"
                    class="mt-1 max-h-48 overflow-y-auto rounded-lg border border-base-300 bg-base-100 p-1 shadow-md"
                >
                    <button
                        v-for="entity in participantResults"
                        :key="entity.id"
                        type="button"
                        class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-xs hover:bg-base-200"
                        :disabled="participantBusy"
                        @click="addEntityParticipant(entity.id)"
                    >
                        <img v-if="entity.image" :src="entity.image" alt="" class="h-5 w-5 rounded-full object-cover">
                        <span class="grow truncate font-medium">{{ entity.name }}</span>
                        <span class="shrink-0 text-base-content/60">{{ entity.type }}</span>
                    </button>
                    <p v-if="!participantResults.length" class="px-2 py-1.5 text-xs text-base-content/60">{{ trans.no_results }}</p>
                </div>
            </div>

            <div v-else-if="target === 'user' && availableMembers.length" class="flex flex-wrap items-center gap-2">
                <select v-model="selectedMemberId" class="max-w-xs text-sm" :disabled="participantBusy">
                    <option :value="null" disabled>{{ trans.add_participant }}</option>
                    <option v-for="member in availableMembers" :key="member.id" :value="member.id">{{ member.name }}</option>
                </select>
                <button
                    type="button"
                    class="btn2 btn-sm btn-primary"
                    :disabled="!selectedMemberId || participantBusy"
                    @click="addUserParticipant"
                >
                    {{ trans.add_participant }}
                </button>
            </div>
        </div>

        <div class="relative">
            <div
                ref="transcript"
                class="box-comments max-h-[60dvh] min-h-32 overflow-y-auto overscroll-contain p-4 [overflow-anchor:none]"
                role="region"
                :aria-label="trans.messages"
                tabindex="0"
                @scroll="onTranscriptScroll"
            >
                <div v-if="loading" class="py-8 text-center text-sm text-base-content" role="status">
                    {{ trans.loading }}
                </div>
                <div v-else-if="!ready" class="flex flex-col items-center gap-2 py-8 text-sm">
                    <p class="text-error-content" role="alert">{{ trans.request_failed }}</p>
                    <button type="button" class="btn2 btn-sm btn-default" @click="loadThread">{{ trans.retry }}</button>
                </div>
                <template v-else>
                    <div v-if="hasEarlier" class="flex flex-col items-center gap-2 pb-3 pt-1">
                        <button
                            type="button"
                            class="btn2 btn-sm btn-default"
                            :aria-disabled="loadingEarlier || busy"
                            @click="loadEarlier"
                        >
                            {{ loadingEarlier ? trans.loading : trans.load_previous }}
                        </button>
                        <p v-if="historyError" class="text-sm text-error-content" role="alert">{{ trans.request_failed }}</p>
                    </div>

                    <p v-if="!messages.length" class="flex flex-col gap-1 py-8 text-center text-sm" role="status">
                        <strong>{{ trans.empty }}</strong>
                        <span v-if="canPost" class="text-base-content/75">{{ trans.first_message }}</span>
                    </p>
                    <p v-else-if="!visibleMessages.length" class="py-8 text-center text-sm text-base-content/75" role="status">
                        {{ trans.filter_empty }}
                    </p>
                    <ol v-else ref="messageList" class="m-0 list-none p-0">
                        <Message
                            v-for="(message, index) in visibleMessages"
                            :key="message.id"
                            :message="message"
                            :grouped="groupsWith(message, visibleMessages[index - 1])"
                            :ends-group="!groupsWith(visibleMessages[index + 1], message)"
                            :can-edit="canManage && !closed && message.can_edit"
                            :can-delete="canManage && message.can_delete"
                            :busy="busy || loadingEarlier"
                            :editing="editing?.id === message.id"
                            :failed="failedDelete === message.id"
                            :trans="trans"
                            @edit="startEdit(message)"
                            @remove="removeMessage(message)"
                        />
                    </ol>
                </template>
            </div>

            <button
                v-if="unreadCount > 0"
                type="button"
                class="btn2 btn-sm btn-primary absolute bottom-3 right-4 z-10 shadow-md"
                @click="jumpToLatest"
            >
                <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
                {{ trans.new_messages.replace(':count', String(unreadCount)) }}
            </button>
        </div>

        <div v-if="refreshError" class="flex flex-wrap items-center gap-2 px-4 pb-3 text-sm sm:px-6">
            <p class="text-error-content" role="alert">{{ trans.refresh_failed }}</p>
            <button type="button" class="btn2 btn-sm btn-default" :disabled="busy || loadingEarlier" @click="refresh">{{ trans.retry }}</button>
        </div>

        <Form
            v-if="ready && (canPost || editing)"
            ref="composer"
            v-model="body"
            v-model:speaker="speaker"
            v-model:kind="composeKind"
            v-model:in-game-date="composeDate"
            :speakers="localSpeakers"
            :mention-url="mentionUrl"
            :editing="editing"
            :busy="saving"
            :blocked="busy || loadingEarlier"
            :error="writeError"
            :trans="trans"
            @submit="submitMessage"
            @cancel="cancelEdit"
        />
        <div v-else-if="closed" class="flex flex-wrap items-center gap-2 bg-base-200 px-4 py-3 text-sm sm:px-6">
            <i class="fa-solid fa-lock" aria-hidden="true"></i>
            <p>{{ trans.is_closed }}</p>
        </div>
    </div>
</template>

<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import Form from './Form.vue'
import Message from './Message.vue'
import { formatTranscript, groupsWith, mergeMessages, readNewerMessages } from './thread.js'

const props = defineProps({
    api: String,
    send: String,
    target: String,
    speakers: Array,
    closed: Boolean,
    canManage: Boolean,
    participants: String,
    participantsStore: String,
    mentionUrl: String,
    title: String,
    trans: Object,
})

const transcript = ref(null)
const messageList = ref(null)
const composer = ref(null)
const messages = ref([])
const localSpeakers = ref([...(props.speakers ?? [])])
const participantsList = ref([])
const availableMembers = ref([])
const showParticipants = ref(false)
const participantBusy = ref(false)
const participantQuery = ref('')
const participantResults = ref([])
const participantSearching = ref(false)
const selectedMemberId = ref(null)
let participantSearchTimer = null
const ready = ref(false)
const loading = ref(true)
const hasEarlier = ref(false)
const loadingEarlier = ref(false)
const historyError = ref(false)
const refreshing = ref(false)
const refreshError = ref(false)
const saving = ref(false)
const deleting = ref(false)
const failedDelete = ref(null)
const writeError = ref('')
const editing = ref(null)
const draft = ref('')
const editBody = ref('')
const draftDate = ref('')
const editDate = ref('')
const speaker = ref(localSpeakers.value[0]?.id ?? null)
const composeKind = ref(props.target === 'entity' && !localSpeakers.value.length ? 'narrator' : 'message')
const filterQuery = ref('')
const unreadCount = ref(0)
let newest = 0
let pollTimer = null

const visibleMessages = computed(() => {
    const query = filterQuery.value.trim().toLowerCase()
    if (!query) return messages.value
    return messages.value.filter(msg =>
        (msg.message ?? '').toLowerCase().includes(query)
        || (msg.entity ?? '').toLowerCase().includes(query)
        || (msg.user ?? '').toLowerCase().includes(query)
        || (msg.in_game_date ?? '').toLowerCase().includes(query)
    )
})

const canPost = computed(() => props.canManage && !props.closed)
const busy = computed(() => saving.value || deleting.value || refreshing.value)
const body = computed({
    get: () => editing.value ? editBody.value : draft.value,
    set: value => {
        if (editing.value) editBody.value = value
        else draft.value = value
    },
})
const composeDate = computed({
    get: () => editing.value ? editDate.value : draftDate.value,
    set: value => {
        if (editing.value) editDate.value = value
        else draftDate.value = value
    },
})

function applyParticipantsPayload(data) {
    participantsList.value = data.participants ?? []
    localSpeakers.value = data.speakers ?? []
    availableMembers.value = data.available_members ?? []
    if (!localSpeakers.value.some(item => item.id === speaker.value)) {
        speaker.value = localSpeakers.value[0]?.id ?? null
    }
}

async function loadParticipants() {
    if (!props.participants) return
    try {
        const { data } = await window.axios.get(props.participants)
        applyParticipantsPayload(data)
    } catch {
        // Keep initial state if participant fetch fails
    }
}

function toggleParticipantsDrawer() {
    showParticipants.value = !showParticipants.value
}

function onParticipantSearch() {
    clearTimeout(participantSearchTimer)
    const q = participantQuery.value.trim()
    if (q.length < 2) {
        participantResults.value = []
        return
    }
    participantSearching.value = true
    participantSearchTimer = setTimeout(async () => {
        try {
            const { data } = await window.axios.get(props.mentionUrl, { params: { q } })
            const existingIds = new Set(participantsList.value.map(item => item.participant_id))
            participantResults.value = (data.entities ?? []).filter(item => !existingIds.has(item.id))
        } catch {
            participantResults.value = []
        } finally {
            participantSearching.value = false
        }
    }, 200)
}

async function addEntityParticipant(entityId) {
    if (!props.participantsStore || participantBusy.value) return
    participantBusy.value = true
    try {
        const { data } = await window.axios.post(props.participantsStore, { entity_ids: [entityId] })
        applyParticipantsPayload(data)
        participantQuery.value = ''
        participantResults.value = []
    } finally {
        participantBusy.value = false
    }
}

async function addUserParticipant() {
    if (!props.participantsStore || !selectedMemberId.value || participantBusy.value) return
    participantBusy.value = true
    try {
        const { data } = await window.axios.post(props.participantsStore, { user_ids: [selectedMemberId.value] })
        applyParticipantsPayload(data)
        selectedMemberId.value = null
    } finally {
        participantBusy.value = false
    }
}

async function removeParticipant(item) {
    if (!item.delete_url || participantBusy.value) return
    participantBusy.value = true
    try {
        const { data } = await window.axios.delete(item.delete_url)
        applyParticipantsPayload(data)
    } finally {
        participantBusy.value = false
    }
}

function scrollToLatest() {
    transcript.value.scrollTop = transcript.value.scrollHeight
    unreadCount.value = 0
}

function jumpToLatest() {
    scrollToLatest()
}

function onTranscriptScroll() {
    const box = transcript.value
    if (box && box.scrollHeight - box.scrollTop - box.clientHeight < 32) {
        unreadCount.value = 0
    }
}

function exportTranscript() {
    const markdown = formatTranscript(props.title, messages.value)
    const slug = (props.title || 'conversation')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '') || 'conversation'
    const blob = new Blob([markdown], { type: 'text/markdown;charset=utf-8' })
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = `${slug}.md`
    document.body.appendChild(link)
    link.click()
    link.remove()
    URL.revokeObjectURL(url)
}

async function loadThread() {
    loading.value = true
    try {
        const { data } = await window.axios.get(props.api)
        messages.value = data.data.messages
        hasEarlier.value = data.data.previous
        newest = messages.value.at(-1)?.id ?? 0
        ready.value = true
    } catch {
        ready.value = false
    } finally {
        loading.value = false
    }
    if (ready.value) {
        await nextTick()
        scrollToLatest()
    }
}

async function loadEarlier(event) {
    const oldest = messages.value[0]?.id
    if (!hasEarlier.value || loadingEarlier.value || busy.value || !oldest) return
    const button = event.currentTarget
    loadingEarlier.value = true
    historyError.value = false
    try {
        const { data } = await window.axios.get(props.api, { params: { oldest } })
        const anchor = messageList.value.firstElementChild
        const previousTop = anchor.getBoundingClientRect().top
        const restoreFocus = document.activeElement === button
        messages.value = mergeMessages(messages.value, data.data.messages)
        hasEarlier.value = data.data.previous
        loadingEarlier.value = false
        await nextTick()
        transcript.value.scrollTop += anchor.getBoundingClientRect().top - previousTop
        if (restoreFocus && (!hasEarlier.value || button.getBoundingClientRect().bottom <= transcript.value.getBoundingClientRect().top)) {
            transcript.value.focus({ preventScroll: true })
        }
    } catch {
        historyError.value = true
    } finally {
        loadingEarlier.value = false
    }
}

async function refresh() {
    if (refreshing.value) return
    refreshing.value = true
    refreshError.value = false
    try {
        await readNewerMessages(newest, async cursor => {
            const { data } = await window.axios.get(props.api, { params: { newest: cursor } })
            return data.data
        }, async (incoming, cursor) => {
            const box = transcript.value
            const atEnd = box.scrollHeight - box.scrollTop - box.clientHeight < 32
            const prevIds = new Set(messages.value.map(item => item.id))
            const addedCount = incoming.filter(item => !prevIds.has(item.id)).length
            messages.value = mergeMessages(incoming, messages.value)
            newest = cursor
            await nextTick()
            if (atEnd) {
                scrollToLatest()
            } else if (addedCount > 0) {
                unreadCount.value += addedCount
            }
        })
    } catch {
        refreshError.value = true
    } finally {
        refreshing.value = false
    }
}

async function startEdit(message) {
    if (busy.value || loadingEarlier.value || editing.value?.id === message.id) return
    editing.value = message
    editBody.value = message.message
    editDate.value = message.in_game_date ?? ''
    writeError.value = ''
    await nextTick()
    composer.value?.focus()
}

async function cancelEdit() {
    const id = editing.value?.id
    editing.value = null
    editDate.value = ''
    writeError.value = ''
    await nextTick()
    document.getElementById(`conversation-actions-${id}`)?.focus({ preventScroll: true })
}

async function submitMessage() {
    const text = body.value.trim()
    if (busy.value || loadingEarlier.value || !text) return
    const original = editing.value
    const isStandard = composeKind.value === 'message'
    if (!original && (!canPost.value || (isStandard && props.target === 'entity' && speaker.value === null))) return
    saving.value = true
    writeError.value = ''
    let sent = false
    try {
        if (original) {
            const { data } = await window.axios.put(original.delete_url, {
                message: text,
                in_game_date: editDate.value.trim() || null,
            })
            messages.value = mergeMessages(messages.value, [data.data])
            await cancelEdit()
        } else {
            const payload = {
                message: text,
                kind: composeKind.value,
                in_game_date: draftDate.value.trim() || null,
            }
            if (props.target === 'entity' && isStandard) payload.entity_id = speaker.value
            const { data } = await window.axios.post(props.send, payload)
            messages.value = mergeMessages(messages.value, [data.data])
            draft.value = ''
            draftDate.value = ''
            if (composeKind.value === 'scene') {
                composeKind.value = props.target === 'entity' && !localSpeakers.value.length ? 'narrator' : 'message'
            }
            sent = true
        }
    } catch (error) {
        const response = error.response
        writeError.value = response?.status === 422 ? (Object.values(response.data?.errors ?? {})[0]?.[0] ?? props.trans.request_failed) : props.trans.request_failed
    } finally {
        saving.value = false
    }
    if (sent) {
        await nextTick()
        scrollToLatest()
        composer.value?.focus()
        await refresh()
    } else if (writeError.value) {
        await nextTick()
        composer.value?.focus()
    }
}

async function removeMessage(message) {
    if (busy.value || loadingEarlier.value) return
    deleting.value = true
    failedDelete.value = null
    try {
        await window.axios.delete(message.delete_url)
        if (editing.value?.id === message.id) await cancelEdit()
        const index = messages.value.findIndex(item => item.id === message.id)
        messages.value = messages.value.filter(item => item.id !== message.id)
        if (!messages.value.length && hasEarlier.value) await loadThread()
        else {
            await nextTick()
            if (document.activeElement === document.body) {
                const neighbor = messages.value[index] ?? messages.value.at(-1)
                const fallback = document.getElementById(`conversation-actions-${neighbor?.id}`) ?? transcript.value
                fallback.focus({ preventScroll: true })
            }
        }
    } catch {
        failedDelete.value = message.id
    } finally {
        deleting.value = false
    }
}

watch(messages, async () => {
    await nextTick()
    window.ajaxTooltip?.()
})

function pollIfVisible() {
    if (document.visibilityState !== 'visible' || !ready.value || props.closed || editing.value || busy.value || loadingEarlier.value) {
        return
    }
    refresh()
}

function handleVisibilityChange() {
    if (document.visibilityState === 'visible') {
        pollIfVisible()
    }
}

onMounted(() => {
    loadThread()
    loadParticipants()
    pollTimer = setInterval(pollIfVisible, 15_000)
    document.addEventListener('visibilitychange', handleVisibilityChange)
})

onUnmounted(() => {
    clearInterval(pollTimer)
    document.removeEventListener('visibilitychange', handleVisibilityChange)
})
</script>
