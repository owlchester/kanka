<template>
    <div class="box-conversation flex min-w-0 flex-col gap-3">
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-base-100 px-4 py-2.5">
            <div class="flex min-w-0 flex-wrap items-center gap-2">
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
                    @click="openParticipantsDialog"
                >
                    <i class="fa-solid fa-users" aria-hidden="true"></i>
                    <span>{{ trans.participants }} ({{ participantsList.length }})</span>
                </button>
                <span v-else class="text-xs text-base-content/75">
                    {{ trans.participants }} ({{ participantsList.length }})
                </span>

                <div
                    v-if="otherActiveUsers.length"
                    class="flex items-center gap-1.5 border-l border-base-300 pl-2"
                    :title="`${trans.online_now}: ${otherActiveUsers.map(u => u.name).join(', ')}`"
                >
                    <span class="inline-block h-2 w-2 rounded-full bg-success" aria-hidden="true"></span>
                    <div class="flex -space-x-1.5 overflow-hidden">
                        <template v-for="user in otherActiveUsers.slice(0, 4)" :key="user.id">
                            <img
                                v-if="user.image"
                                :src="user.image"
                                :alt="user.name"
                                :title="user.name"
                                class="inline-block h-5 w-5 rounded-full object-cover ring-2 ring-base-100"
                            >
                            <span
                                v-else
                                :title="user.name"
                                class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-base-300 text-[10px] font-semibold uppercase ring-2 ring-base-100"
                            >
                                {{ user.name.slice(0, 1) }}
                            </span>
                        </template>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <div class="inline-flex h-8 items-center rounded-lg border border-base-300 bg-base-100 p-0.5" role="group">
                    <button
                        v-for="mode in styleModes"
                        :key="mode.id"
                        type="button"
                        class="inline-flex h-full cursor-pointer items-center gap-1.5 rounded-md px-2 text-xs font-medium transition-colors"
                        :class="activeStyle === mode.id ? 'bg-primary text-primary-content' : 'text-base-content/75 hover:text-base-content'"
                        :aria-pressed="activeStyle === mode.id"
                        @click="activeStyle = mode.id"
                    >
                        <i :class="mode.icon" aria-hidden="true"></i>
                        <span>{{ mode.label }}</span>
                    </button>
                </div>

                <div class="relative">
                    <input
                        v-model="filterQuery"
                        type="search"
                        class="h-8 w-36 rounded-lg px-2.5 text-xs sm:w-44"
                        :placeholder="trans.filter_placeholder"
                        :aria-label="trans.filter_placeholder"
                    >
                </div>
                <span
                    v-if="realtimeError"
                    class="inline-flex items-center px-1 text-xs text-warning-content"
                    :title="trans.realtime_unavailable"
                    :aria-label="trans.realtime_unavailable"
                    role="status"
                >
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                </span>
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
            </div>
        </div>

        <Teleport to="body">
            <dialog
                v-if="canManage && participants"
                ref="participantsDialog"
                class="dialog rounded-t-2xl md:rounded-2xl bg-base-100 shadow-sm text-base-content mx-auto w-[480px] max-w-[92vw]"
                aria-modal="true"
                aria-labelledby="conversation-participants-dialog-title"
                @click.self="closeParticipantsDialog"
            >
                <header class="flex gap-4 items-center p-4 md:p-6 justify-between">
                    <h4 id="conversation-participants-dialog-title" class="text-lg font-normal">
                        {{ trans.participants }} ({{ participantsList.length }})
                    </h4>
                    <button
                        type="button"
                        class="btn2 btn-ghost btn-sm"
                        :aria-label="trans.close || trans.cancel"
                        @click="closeParticipantsDialog"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </header>

                <article class="py-2 px-4 md:px-6 max-w-2xl">
                    <div v-if="participantsList.length" class="mb-4 flex flex-wrap gap-1.5">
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
                    <p v-else class="mb-3 text-xs text-base-content/75">{{ trans.no_participants }}</p>

                    <div v-if="target === 'entity' && mentionUrl" class="relative">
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
                </article>

                <footer class="flex gap-2 md:gap-5 text-left w-full justify-end p-4 md:p-6">
                    <button type="button" class="btn2 btn-outline" @click="closeParticipantsDialog">
                        {{ trans.close || trans.cancel }}
                    </button>
                </footer>
            </dialog>
        </Teleport>

        <div class="relative">
            <div
                ref="transcript"
                class="box-comments max-h-[60dvh] min-h-32 overflow-y-auto overscroll-contain [overflow-anchor:none]"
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
                            :style-mode="activeStyle"
                            :grouped="groupsWith(message, visibleMessages[index - 1], activeStyle)"
                            :ends-group="!groupsWith(visibleMessages[index + 1], message, activeStyle)"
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

        <div v-if="typingLabel" class="flex items-center gap-2 rounded-lg bg-base-100 px-4 py-1.5 text-xs text-base-content/75 sm:px-6" role="status">
            <span class="inline-flex gap-0.5" aria-hidden="true">
                <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-primary [animation-delay:-0.2s]"></span>
                <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-primary [animation-delay:-0.1s]"></span>
                <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-primary"></span>
            </span>
            <span>{{ typingLabel }}</span>
        </div>

        <Form
            v-if="ready && (canPost || editing)"
            ref="composer"
            v-model="body"
            v-model:speaker="speaker"
            v-model:kind="composeKind"
            v-model:in-game-date="composeDate"
            v-model:location="composeLocation"
            v-model:whisper-ids="whisperUserIds"
            :speakers="localSpeakers"
            :whisper-targets="whisperTargets"
            :mention-url="mentionUrl"
            :location-search-url="locationSearchUrl"
            :style-mode="activeStyle"
            :max-length="maxLength"
            :editing="editing"
            :busy="saving"
            :blocked="busy || loadingEarlier"
            :error="writeError"
            :trans="trans"
            @submit="submitMessage"
            @roll="submitRoll"
            @cancel="cancelEdit"
            @typing="handleTyping"
        />
        <div v-else-if="closed" class="flex flex-wrap items-center gap-2 rounded-lg bg-base-100 px-4 py-3 text-sm sm:px-6">
            <i class="fa-solid fa-lock" aria-hidden="true"></i>
            <p>{{ trans.is_closed }}</p>
        </div>
    </div>
</template>

<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { useConversationRealtime } from '../../composables/useConversationRealtime.js'
import Form from './Form.vue'
import Message from './Message.vue'
import { formatTypingLabel } from './markdown.js'
import { groupsWith, mergeMessages, readNewerMessages } from './thread.js'

const props = defineProps({
    api: String,
    send: String,
    target: String,
    style: {
        type: String,
        default: 'chat',
    },
    speakers: Array,
    whisperTargets: {
        type: Array,
        default: () => [],
    },
    closed: Boolean,
    canManage: Boolean,
    participants: String,
    participantsStore: String,
    mentionUrl: String,
    locationSearchUrl: String,
    realtime: Object,
    maxLength: {
        type: Number,
        default: 4000,
    },
    trans: Object,
})

const transcript = ref(null)
const messageList = ref(null)
const composer = ref(null)
const messages = ref([])
const localSpeakers = ref([...(props.speakers ?? [])])
const participantsList = ref([])
const availableMembers = ref([])
const participantsDialog = ref(null)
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
const draftLocation = ref(null)
const editLocation = ref(null)
const whisperUserIds = ref([])
const activeStyle = ref(props.style || 'chat')
const speaker = ref(localSpeakers.value[0]?.id ?? null)
const composeKind = ref(props.target === 'entity' && !localSpeakers.value.length ? 'narrator' : 'message')
const filterQuery = ref('')
const unreadCount = ref(0)
let newest = 0
let pollTimer = null

const styleModes = computed(() => [
    { id: 'chat', label: props.trans.style_chat || 'Chat', icon: 'fa-solid fa-comments' },
    { id: 'letter', label: props.trans.style_letter || 'Letter', icon: 'fa-solid fa-envelope-open-text' },
    { id: 'script', label: props.trans.style_script || 'Script', icon: 'fa-solid fa-scroll' },
])

const {
    connected: realtimeConnected,
    connectionError: realtimeError,
    activeUsers,
    typingUsers,
    sendTyping,
    stopTyping,
} = useConversationRealtime(props.realtime, {
    onMessageChanged: handleRealtimeMessageChanged,
    onConnectionError: () => {
        window.showToast?.(props.trans.realtime_unavailable, 'error')
    },
})

const otherActiveUsers = computed(() => {
    const myId = props.realtime?.user?.id
    return activeUsers.value.filter(user => user.id !== myId)
})

const typingLabel = computed(() => formatTypingLabel(typingUsers.value, props.trans))

const visibleMessages = computed(() => {
    const query = filterQuery.value.trim().toLowerCase()
    if (!query) return messages.value
    return messages.value.filter(msg =>
        (msg.message ?? '').toLowerCase().includes(query)
        || (msg.entity ?? '').toLowerCase().includes(query)
        || (msg.user ?? '').toLowerCase().includes(query)
        || (msg.in_game_date ?? '').toLowerCase().includes(query)
        || (msg.location?.name ?? '').toLowerCase().includes(query)
    )
})

const canPost = computed(() => props.canManage && !props.closed)
const busy = computed(() => saving.value || deleting.value || refreshing.value)
const body = computed({
    get: () => (editing.value ? editBody.value : draft.value),
    set: value => {
        if (editing.value) editBody.value = value
        else draft.value = value
    },
})
const composeDate = computed({
    get: () => (editing.value ? editDate.value : draftDate.value),
    set: value => {
        if (editing.value) editDate.value = value
        else draftDate.value = value
    },
})
const composeLocation = computed({
    get: () => (editing.value ? editLocation.value : draftLocation.value),
    set: value => {
        if (editing.value) editLocation.value = value
        else draftLocation.value = value
    },
})

function handleTyping() {
    if (editing.value || composeKind.value === 'scene' || whisperUserIds.value.length > 0) return
    let speakerName = props.realtime?.user?.name
    let speakerAvatar = props.realtime?.user?.avatar ?? null
    if (composeKind.value === 'narrator') {
        speakerName = props.trans.narrator || speakerName
    } else if (props.target === 'entity' && speaker.value !== null) {
        const activeSpeaker = localSpeakers.value.find(item => item.id === speaker.value)
        if (activeSpeaker) {
            speakerName = activeSpeaker.name
            speakerAvatar = activeSpeaker.avatar ?? null
        }
    }
    sendTyping(speakerName, speakerAvatar)
}

async function handleRealtimeMessageChanged(payload) {
    if (!payload || !ready.value) return
    if (payload.action === 'created') {
        await refresh()
        return
    }
    if (payload.action === 'deleted') {
        messages.value = messages.value.filter(item => item.id !== payload.id)
        return
    }
    if (payload.action === 'updated') {
        try {
            const { data } = await window.axios.get(props.api, { params: { id: payload.id } })
            const updated = data?.data?.messages ?? []
            if (updated.length) {
                messages.value = mergeMessages(messages.value, updated)
            }
        } catch {
            // Fall back silently; next poll or manual refresh will sync
        }
    }
}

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

function openParticipantsDialog() {
    participantsDialog.value?.showModal()
}

function closeParticipantsDialog() {
    participantsDialog.value?.close()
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
    editLocation.value = message.location ? { ...message.location } : null
    writeError.value = ''
    await nextTick()
    composer.value?.focus()
}

async function cancelEdit() {
    const id = editing.value?.id
    editing.value = null
    editDate.value = ''
    editLocation.value = null
    writeError.value = ''
    await nextTick()
    document.getElementById(`conversation-actions-${id}`)?.focus({ preventScroll: true })
}

async function submitMessage() {
    const text = body.value.trim()
    if (busy.value || loadingEarlier.value || !text) return
    const original = editing.value
    const isStandard = composeKind.value === 'message'
    const isSlashRoll = isStandard && /^\/(?:wroll|roll|r)\b/i.test(text)
    if (!original && (!canPost.value || (isStandard && !isSlashRoll && props.target === 'entity' && speaker.value === null))) return
    saving.value = true
    writeError.value = ''
    stopTyping()
    let sent = false
    try {
        if (original) {
            const updatePayload = {
                message: text,
                in_game_date: editDate.value.trim() || null,
            }
            if (original.kind === 'scene') {
                updatePayload.location_entity_id = editLocation.value?.id ?? null
            }
            const { data } = await window.axios.put(original.delete_url, updatePayload)
            messages.value = mergeMessages(messages.value, [data.data])
            await cancelEdit()
        } else {
            const payload = {
                message: text,
                kind: composeKind.value,
                in_game_date: draftDate.value.trim() || null,
            }
            if (composeKind.value === 'scene') {
                payload.location_entity_id = draftLocation.value?.id ?? null
            } else if (whisperUserIds.value.length > 0) {
                payload.whisper_user_ids = [...whisperUserIds.value]
            }
            if (props.target === 'entity' && isStandard && speaker.value !== null) payload.entity_id = speaker.value
            const { data } = await window.axios.post(props.send, payload)
            messages.value = mergeMessages(messages.value, [data.data])
            draft.value = ''
            draftDate.value = ''
            draftLocation.value = null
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

async function submitRoll({ formula, label, whisper_user_ids: rollWhispers }) {
    if (busy.value || loadingEarlier.value || !canPost.value) return
    const combined = label ? `${formula} ${label}` : formula
    saving.value = true
    writeError.value = ''
    stopTyping()
    let sent = false
    try {
        const payload = {
            message: combined,
            kind: 'roll',
            in_game_date: draftDate.value.trim() || null,
        }
        if (props.target === 'entity' && composeKind.value === 'message' && speaker.value !== null) {
            payload.entity_id = speaker.value
        }
        if (rollWhispers?.length) {
            payload.whisper_user_ids = rollWhispers
        }
        const { data } = await window.axios.post(props.send, payload)
        messages.value = mergeMessages(messages.value, [data.data])
        sent = true
    } catch (error) {
        const response = error.response
        writeError.value = response?.status === 422 ? (Object.values(response.data?.errors ?? {})[0]?.[0] ?? props.trans.request_failed) : props.trans.request_failed
    } finally {
        saving.value = false
    }
    if (sent) {
        await nextTick()
        scrollToLatest()
        await refresh()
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
    if (
        realtimeConnected.value
        || document.visibilityState !== 'visible'
        || !ready.value
        || props.closed
        || editing.value
        || busy.value
        || loadingEarlier.value
    ) {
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
    clearTimeout(participantSearchTimer)
    document.removeEventListener('visibilitychange', handleVisibilityChange)
})
</script>
