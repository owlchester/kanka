<template>
    <Teleport to="body" :disabled="!immersive">
        <section ref="workspace" class="box-conversation flex min-w-0 flex-col bg-base-100 text-base-content"
            :class="immersive ? 'fixed inset-0 z-[1100] h-dvh pb-[env(safe-area-inset-bottom)]' : 'relative rounded-xl'"
            :style="immersive ? viewport : { maxHeight: availableHeight }"
            :aria-label="title" @keydown.esc="exitImmersive">
            <div class="mx-auto flex min-h-0 w-full grow flex-col" :class="{ 'max-w-5xl': immersive }">
                <ConversationToolbar
                    ref="toolbar"
                    v-model:immersive="immersive"
                    v-model:reading="reading"
                    v-model:style-mode="activeStyle"
                    v-model:query="query"
                    :title="title"
                    :participants="participantsList"
                    :online="online"
                    :realtime-error="realtimeError"
                    :scenes="scenes"
                    :current-scene="currentScene"
                    :busy="busy || refreshing || !ready"
                    :export-url="exportUrl"
                    :trans="trans"
                    @participants="participantsDialog.open()"
                    @refresh="refresh"
                    @scene="jumpToScene"
                />
                <div class="relative flex min-h-0 grow flex-col">
                    <div ref="transcript" class="box-comments min-h-0 grow overflow-y-auto overscroll-contain [overflow-anchor:none]"
                        :class="activeStyle === 'letter' ? 'bg-base-200 p-2 sm:p-4' : 'px-1 py-2 sm:px-3'"
                        role="region" :aria-label="trans.messages" tabindex="0" @scroll="onScroll">
                        <div v-if="loading" class="space-y-6 px-4 py-6 motion-safe:animate-pulse" role="status">
                            <span class="sr-only">{{ trans.loading }}</span>
                            <div v-for="length in ['w-2/3', 'w-5/6', 'w-1/2']" :key="length" class="flex gap-3">
                                <span class="size-9 rounded-full bg-base-300"></span>
                                <div class="grow space-y-2">
                                    <div class="h-3 w-24 rounded-full bg-base-300"></div>
                                    <div class="h-3 rounded-full bg-base-200" :class="length"></div>
                                </div>
                            </div>
                        </div>
                        <div v-else-if="!ready" class="flex flex-col items-center gap-3 py-8 text-sm">
                            <p role="alert">{{ trans.request_failed }}</p>
                            <button type="button" class="btn2 btn-sm btn-default" @click="load">{{ trans.retry }}</button>
                        </div>
                        <template v-else>
                            <div v-if="hasEarlier" class="pb-3 text-center">
                                <button type="button" class="btn2 btn-sm btn-ghost" :disabled="busy" @click="earlier">
                                    <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
                                    {{ paging ? trans.loading : trans.load_previous }}
                                </button>
                            </div>
                            <div v-if="!messages.length" class="mx-auto flex max-w-lg flex-col items-center gap-3 px-4 py-10 text-center">
                                <span class="grid size-14 place-items-center rounded-full bg-primary/10 text-2xl text-primary">
                                    <i class="fa-solid fa-feather-pointed" aria-hidden="true"></i>
                                </span>
                                <strong class="text-lg">{{ trans.empty }}</strong>
                                <div v-if="canPost && !reading" class="flex flex-wrap items-center justify-center gap-2">
                                    <button type="button" class="btn2 btn-sm btn-default" @click="participantsDialog.open()">
                                        <i class="fa-solid fa-user-plus" aria-hidden="true"></i>{{ trans.add_participant }}
                                    </button>
                                    <button v-if="!whisperUserIds.length && !whisperPending" type="button" class="btn2 btn-sm btn-default" @click="composer.openScene()">
                                        <i class="fa-solid fa-clapperboard" aria-hidden="true"></i>{{ trans.set_scene }}
                                    </button>
                                    <button type="button" class="btn2 btn-sm btn-primary" @click="composer.focus()">{{ trans.start_writing }}</button>
                                </div>
                            </div>
                            <p v-else-if="!visible.length" class="py-8 text-center text-sm text-base-content/75" role="status">{{ trans.filter_empty }}</p>
                            <ol v-else class="mx-auto my-0 list-none p-0" :class="reading ? 'max-w-3xl' : 'max-w-5xl'">
                                <template v-for="(message, index) in visible" :key="message.id">
                                    <li v-if="!reading && !query && message.id === firstUnread" class="flex items-center gap-3 px-4 py-2 text-xs font-medium text-primary">
                                        <span class="h-px grow bg-primary/30"></span>{{ trans.new_since }}<span class="h-px grow bg-primary/30"></span>
                                    </li>
                                    <Message
                                        :message="message"
                                        :style-mode="activeStyle"
                                        :reading="reading"
                                        :fresh="freshRolls.has(message.id)"
                                        :grouped="grouped.has(message.id)"
                                        :ends-group="!grouped.has(visible[index + 1]?.id)"
                                        :can-edit="canManage && !closed && message.can_edit"
                                        :can-delete="canManage && message.can_delete"
                                        :can-reroll="canPost && !editing && !message.is_whisper && composeKind !== 'scene'"
                                        :busy="busy"
                                        :editing="editing?.id === message.id"
                                        :failed="failedDelete === message.id"
                                        :trans="trans"
                                        @edit="startEdit(message)"
                                        @remove="removeMessage(message)"
                                        @reroll="composer?.openRoll({ formula: message.metadata?.expression, label: message.metadata?.label })"
                                    />
                                </template>
                            </ol>
                            <div v-if="browsing" class="py-3 text-center">
                                <button type="button" class="btn2 btn-sm btn-ghost" :disabled="busy" @click="later">{{ trans.continue_reading }}</button>
                            </div>
                        </template>
                    </div>
                    <button v-if="ready && !query && (!atEnd || browsing || unread)" type="button"
                        class="btn2 btn-sm absolute bottom-3 right-4 z-10 shadow-md" :class="unread ? 'btn-primary' : 'btn-default'"
                        :aria-label="unread ? trans.new_messages.replace(':count', unread) : trans.back_to_latest" :title="trans.back_to_latest" @click="latest">
                        <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
                        <span v-if="unread">{{ trans.new_messages.replace(':count', unread) }}</span>
                    </button>
                </div>
                <div v-if="retry" class="flex items-center justify-center gap-2 py-2 text-sm" role="alert">
                    {{ trans.request_failed }}
                    <button type="button" class="btn2 btn-sm btn-default" @click="retry()">{{ trans.retry }}</button>
                </div>
                <div v-if="ready && canPost" v-show="!reading" class="@container relative shrink-0 overflow-y-auto px-2 pb-2 sm:px-4 sm:pb-3"
                    :style="{ maxHeight: immersive ? '65%' : 'min(40dvh, 26rem)' }">
                    <div v-if="connected" class="flex h-5 items-center gap-2 px-2 text-xs text-base-content/75" role="status">
                        <template v-if="typingLabel">
                            <span class="flex gap-0.5" aria-hidden="true">
                                <span v-for="dot in 3" :key="dot" class="size-1 rounded-full bg-primary motion-safe:animate-bounce" :style="{ animationDelay: `${dot * 100}ms` }"></span>
                            </span>
                            <span class="truncate">{{ typingLabel }}</span>
                        </template>
                    </div>
                    <Form
                        ref="composer"
                        v-model="body"
                        v-model:speaker="speaker"
                        v-model:kind="composeKind"
                        v-model:in-game-date="composeDate"
                        v-model:location="composeLocation"
                        v-model:whisper-ids="whisperUserIds"
                        v-model:whisper-pending="whisperPending"
                        :member-mode="target === 'user'"
                        :storage-key="storageKey"
                        :speakers="localSpeakers"
                        :whisper-targets="whisperTargets"
                        :mention-url="mentionUrl"
                        :location-search-url="locationSearchUrl"
                        :style-mode="activeStyle"
                        :max-length="maxLength"
                        :editing="editing"
                        :busy="saving"
                        :blocked="busy"
                        :error="writeError"
                        :trans="trans"
                        @submit="submitMessage"
                        @roll="submitRoll"
                        @cancel="cancelEdit"
                        @typing="handleTyping"
                    />
                </div>
                <div v-else-if="closed && !reading" class="flex items-center justify-center gap-2 px-4 py-3 text-sm text-base-content/70">
                    <i class="fa-solid fa-lock" aria-hidden="true"></i>{{ trans.is_closed }}
                </div>
            </div>
        </section>
    </Teleport>
    <ParticipantsDialog ref="participantsDialog" v-model:items="participantsList" :api="participants" :store-url="participantsStore"
        :mention-url="mentionUrl" :target="target" :can-manage="canManage" :online="online" :trans="trans" @speakers="updateSpeakers" />
</template>

<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { useConversationRealtime } from '../../composables/useConversationRealtime.js'
import ConversationToolbar from './ConversationToolbar.vue'
import ParticipantsDialog from './ParticipantsDialog.vue'
import Form from './Form.vue'
import Message from './Message.vue'
import { formatTypingLabel } from './markdown.js'
import { groupedMessageIds } from './thread.js'
import { readPreference, recoverDraft, writePreference } from './workspace.js'
import { useTranscript } from './useTranscript.js'

const props = defineProps({
    api: String,
    title: String,
    storageKey: String,
    exportUrl: String,
    send: String,
    target: String,
    style: { type: String, default: 'chat' },
    speakers: { type: Array, default: () => [] },
    whisperTargets: { type: Array, default: () => [] },
    closed: Boolean,
    canManage: Boolean,
    participants: String,
    participantsStore: String,
    mentionUrl: String,
    locationSearchUrl: String,
    realtime: Object,
    maxLength: { type: Number, default: 4000 },
    trans: Object,
})

const workspace = ref(null)
const toolbar = ref(null)
const immersive = ref(false)
const reading = ref(false)
const availableHeight = ref('80dvh')
const viewport = ref(null)
const styleKey = `${props.storageKey}:style`
const preferred = readPreference(styleKey)
const activeStyle = ref(['chat', 'letter', 'script'].includes(preferred) ? preferred : props.style)
watch(activeStyle, value => writePreference(styleKey, value))

const {
    transcript, messages, visible, scenes, currentScene, query, atEnd, firstUnread, unread, freshRolls,
    ready, loading, hasEarlier, browsing, paging, refreshing, retry,
    load, refresh, earlier, later, latest, jumpToScene, onScroll, receive, remove, changed,
} = useTranscript(props, [activeStyle, immersive, reading])

const participantsList = ref([])
const participantsDialog = ref(null)
const localSpeakers = ref(props.speakers)
const composer = ref(null)
const editing = ref(null)
const saving = ref(false)
const deleting = ref(false)
const failedDelete = ref(null)
const writeError = ref('')
const busy = computed(() => saving.value || deleting.value || paging.value)
const canPost = computed(() => props.canManage && !props.closed)
const draftKey = `${props.storageKey}:draft`
const restored = canPost.value ? recoverDraft(readPreference(draftKey), props.speakers, props.whisperTargets, props.target === 'user') : null
const draft = ref(restored?.body ?? '')
const draftDate = ref(restored?.date ?? '')
const draftLocation = ref(restored?.location ?? null)
const speaker = ref(restored ? restored.speaker : props.speakers[0]?.id ?? null)
const composeKind = ref(restored?.kind ?? defaultKind())
const whisperUserIds = ref(restored?.recipients ?? [])
const whisperPending = ref(restored?.pending ?? false)
const editBody = ref('')
const editDate = ref('')
const editLocation = ref(null)

function defaultKind() {
    return props.target === 'entity' && !localSpeakers.value.length ? 'narrator' : 'message'
}

function editable(draftValue, editValue) {
    return computed({
        get: () => (editing.value ? editValue : draftValue).value,
        set: value => {
            const target = editing.value ? editValue : draftValue
            target.value = value
        },
    })
}
const body = editable(draft, editBody)
const composeDate = editable(draftDate, editDate)
const composeLocation = editable(draftLocation, editLocation)

watch([draft, draftDate, draftLocation, composeKind, speaker, whisperUserIds, whisperPending], () => {
    if (!canPost.value) return
    writePreference(draftKey, draft.value.trim() ? {
        body: draft.value, date: draftDate.value, location: draftLocation.value,
        kind: composeKind.value, speaker: speaker.value, recipients: whisperUserIds.value, pending: whisperPending.value,
    } : null)
})

function updateSpeakers(options) {
    localSpeakers.value = options
    if (props.target !== 'entity' || options.some(item => item.id === speaker.value)) return
    speaker.value = draft.value ? null : options[0]?.id ?? null
    if (!options.length && !draft.value && composeKind.value === 'message') composeKind.value = 'narrator'
}

const grouped = computed(() => query.value ? new Set() : groupedMessageIds(
    visible.value, activeStyle.value, reading.value ? null : firstUnread.value,
))

const {
    connected, connectionError: realtimeError, activeUsers, typingUsers, sendTyping, stopTyping,
} = useConversationRealtime(props.realtime, { onMessageChanged: changed })
const online = computed(() => connected.value ? activeUsers.value : [])
const typingLabel = computed(() => formatTypingLabel(typingUsers.value, props.trans))

function handleTyping() {
    if (editing.value || composeKind.value === 'scene' || whisperUserIds.value.length || whisperPending.value) return
    const participant = localSpeakers.value.find(item => item.id === speaker.value)
    const name = composeKind.value === 'narrator' ? props.trans.narrator : participant?.name ?? props.realtime?.user?.name
    sendTyping(name, participant?.avatar)
}

watch([reading, whisperPending, whisperUserIds, composeKind], () => stopTyping())
watch([visible, activeStyle, reading], async () => {
    await nextTick()
    window.ajaxTooltip?.()
})

async function startEdit(message) {
    if (busy.value || editing.value?.id === message.id) return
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
    writeError.value = ''
    await nextTick()
    document.getElementById(`conversation-actions-${id}`)?.focus({ preventScroll: true })
}

async function submitMessage() {
    const text = body.value.trim()
    if (!text || text.length > props.maxLength) return
    if (editing.value) {
        const payload = { message: text, in_game_date: editDate.value.trim() || null }
        if (editing.value.kind === 'scene') payload.location_entity_id = editLocation.value?.id ?? null
        return save(payload, { original: editing.value })
    }
    const payload = { message: text, kind: composeKind.value, in_game_date: draftDate.value.trim() || null }
    if (composeKind.value === 'scene') payload.location_entity_id = draftLocation.value?.id ?? null
    return save(payload)
}

function submitRoll({ formula, label, whisper_user_ids: recipients, fromDraft = false }) {
    if (editing.value || composeKind.value === 'scene' || !formula) return
    return save({
        kind: 'roll',
        message: label ? `${formula} ${label}` : formula,
        in_game_date: draftDate.value.trim() || null,
    }, { recipients, fromDraft })
}

async function save(payload, { original, recipients = whisperUserIds.value, fromDraft = true } = {}) {
    if (busy.value || !canPost.value) return
    if (!original) {
        if (whisperPending.value || (recipients.length && payload.kind === 'scene')) return
        if (recipients.length) payload.whisper_user_ids = [...recipients]
        if (props.target === 'entity' && composeKind.value === 'message') {
            if (!speaker.value) {
                writeError.value = props.trans.no_speaker
                return
            }
            payload.entity_id = speaker.value
        }
    }
    saving.value = true
    writeError.value = ''
    stopTyping()
    try {
        const { data } = original
            ? await window.axios.put(original.delete_url, payload)
            : await window.axios.post(props.send, payload)
        if (original) {
            receive([data.data])
            await cancelEdit()
            return
        }
        if (fromDraft) {
            draft.value = ''
            draftDate.value = ''
            draftLocation.value = null
            if (composeKind.value === 'scene') composeKind.value = defaultKind()
        }
        receive([data.data], true)
        await latest()
        refresh()
    } catch (exception) {
        writeError.value = Object.values(exception.response?.data?.errors ?? {})[0]?.[0] ?? props.trans.request_failed
    } finally {
        saving.value = false
        await nextTick()
        if (!original || writeError.value) composer.value?.focus()
    }
}

async function removeMessage(message) {
    if (busy.value) return
    deleting.value = true
    failedDelete.value = null
    try {
        await window.axios.delete(message.delete_url)
        const index = messages.value.findIndex(item => item.id === message.id)
        if (editing.value?.id === message.id) await cancelEdit()
        remove(message.id)
        if (!messages.value.length && hasEarlier.value) await load()
        await nextTick()
        const neighbor = messages.value[index] ?? messages.value.at(-1)
        const fallback = document.getElementById(`conversation-actions-${neighbor?.id}`) ?? transcript.value
        fallback?.focus({ preventScroll: true })
    } catch {
        failedDelete.value = message.id
    } finally {
        deleting.value = false
    }
}

function measure() {
    if (!workspace.value) return
    if (immersive.value) {
        // On mobile the keyboard can shrink only the visual viewport, leaving 100dvh unchanged.
        const view = window.visualViewport
        viewport.value = view && view.scale === 1 ? { top: `${view.offsetTop}px`, height: `${view.height}px` } : null
        return
    }
    const offset = workspace.value.getBoundingClientRect().top + window.scrollY
    availableHeight.value = `max(24rem, 55dvh, calc(100dvh - ${offset + 16}px))`
}

function exitImmersive(event) {
    if (!event.defaultPrevented && !document.querySelector('dialog[open], [data-tippy-root] [data-state="visible"]')) immersive.value = false
}

let previousOverflow
let background
function restorePage() {
    if (previousOverflow === undefined) return
    window.visualViewport?.removeEventListener('scroll', measure)
    window.visualViewport?.removeEventListener('resize', measure)
    document.body.style.overflow = previousOverflow
    previousOverflow = undefined
    if (background) background.inert = false
}

watch(immersive, async expanded => {
    if (expanded) {
        previousOverflow = document.body.style.overflow
        document.body.style.overflow = 'hidden'
        background = workspace.value.closest('body > *')
        if (background) background.inert = true
        window.visualViewport?.addEventListener('scroll', measure)
        window.visualViewport?.addEventListener('resize', measure)
    } else restorePage()
    await nextTick()
    measure()
    toolbar.value?.focusExpand()
})

function poll() {
    if (!connected.value && !document.hidden && ready.value && !props.closed && !editing.value && !busy.value) refresh()
}
watch(connected, online => {
    // Catch up on messages that arrived between the last poll and reconnecting.
    if (online && ready.value && !props.closed) refresh()
})
let timer
onMounted(() => {
    measure()
    timer = setInterval(poll, 15000)
    document.addEventListener('visibilitychange', poll)
    window.addEventListener('resize', measure)
})
onUnmounted(() => {
    restorePage()
    clearInterval(timer)
    document.removeEventListener('visibilitychange', poll)
    window.removeEventListener('resize', measure)
})
</script>
