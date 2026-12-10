<template>
    <form class="flex min-w-0 flex-col gap-3 bg-base-200 px-4 py-4 sm:px-6" @submit.prevent="$emit('submit')">
        <div v-if="editing" class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
            <i class="fa-solid fa-pen text-base-content/75" aria-hidden="true"></i>
            <strong>{{ trans.editing }}</strong>
            <span class="wrap-anywhere text-base-content/75">{{ editing.kind === 'narrator' ? trans.narrator : (editing.entity ?? editing.user ?? trans.user_unknown) }}</span>
        </div>
        <div v-else class="flex min-w-0 flex-col gap-1.5 text-sm">
            <div v-if="speakers.length <= 8" class="flex flex-wrap items-center gap-1.5" role="radiogroup" :aria-label="trans.speaking_as">
                <span class="mr-1 shrink-0 font-medium text-base-content/80">{{ trans.speaking_as }}:</span>
                <button
                    v-for="option in speakers"
                    :key="option.id"
                    type="button"
                    role="radio"
                    :aria-checked="kind === 'message' && speaker === option.id"
                    :disabled="busy"
                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium transition-colors"
                    :class="kind === 'message' && speaker === option.id
                        ? 'border-primary bg-primary text-primary-content'
                        : 'border-base-300 bg-base-100 text-base-content hover:bg-base-300'"
                    @click="selectSpeaker(option.id)"
                >
                    <img
                        v-if="option.avatar"
                        :src="option.avatar"
                        alt=""
                        class="h-4 w-4 rounded-full object-cover"
                    >
                    <span class="max-w-36 truncate">{{ option.name }}</span>
                </button>
                <button
                    type="button"
                    role="radio"
                    :aria-checked="kind === 'narrator'"
                    :disabled="busy"
                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium transition-colors"
                    :class="kind === 'narrator'
                        ? 'border-primary bg-primary text-primary-content'
                        : 'border-base-300 bg-base-100 text-base-content hover:bg-base-300'"
                    @click="selectNarrator"
                >
                    <i class="fa-solid fa-feather-pointed text-[11px]" aria-hidden="true"></i>
                    <span>{{ trans.narrator }}</span>
                </button>
            </div>
            <div v-else class="flex min-w-0 flex-wrap items-center gap-2">
                <label for="conversation-speaker" class="shrink-0 font-medium">{{ trans.speaking_as }}</label>
                <select
                    id="conversation-speaker"
                    v-model="speaker"
                    class="w-full min-w-0 sm:max-w-64"
                    :disabled="busy || kind !== 'message'"
                    @change="kind = 'message'"
                >
                    <option v-for="option in speakers" :key="option.id" :value="option.id">{{ option.name }}</option>
                </select>
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium transition-colors"
                    :class="kind === 'narrator'
                        ? 'border-primary bg-primary text-primary-content'
                        : 'border-base-300 bg-base-100 text-base-content hover:bg-base-300'"
                    @click="selectNarrator"
                >
                    <i class="fa-solid fa-feather-pointed text-[11px]" aria-hidden="true"></i>
                    <span>{{ trans.narrator }}</span>
                </button>
            </div>
        </div>

        <div v-if="kind === 'scene' || showDateInput" class="flex flex-wrap items-center gap-2">
            <input
                v-model="inGameDate"
                type="text"
                maxlength="191"
                class="w-full max-w-xs rounded-lg text-xs"
                :placeholder="trans.in_game_date"
                :readonly="busy"
            >
        </div>

        <label for="conversation-message" class="sr-only">{{ trans.message }}</label>
        <div class="relative">
            <textarea
                id="conversation-message"
                ref="input"
                v-model="body"
                class="field-sizing-content min-h-18 max-h-40 w-full resize-y rounded-lg"
                rows="2"
                maxlength="4000"
                :placeholder="kind === 'scene' ? trans.scene_title : trans.message"
                :readonly="busy"
                :enterkeyhint="useEnterForNewline ? 'enter' : undefined"
                :aria-describedby="showKeyboardHint ? 'conversation-keyboard-hint' : undefined"
                @input="onInput"
                @keydown="onKeydown"
            ></textarea>

            <div
                v-if="mentionOpen && mentionResults.length"
                class="absolute bottom-full left-0 z-30 mb-1 max-h-56 w-full max-w-sm overflow-y-auto rounded-lg border border-base-300 bg-base-100 p-1 shadow-lg"
                role="listbox"
            >
                <button
                    v-for="(item, idx) in mentionResults"
                    :key="item.id"
                    type="button"
                    role="option"
                    :aria-selected="idx === mentionIndex"
                    class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-xs"
                    :class="idx === mentionIndex ? 'bg-base-200 font-medium' : 'hover:bg-base-200/70'"
                    @mousedown.prevent="insertMention(item)"
                >
                    <img v-if="item.image" :src="item.image" alt="" class="h-5 w-5 rounded-full object-cover">
                    <span class="grow truncate">{{ item.name }}</span>
                    <span class="shrink-0 text-base-content/60">{{ item.type }}</span>
                </button>
            </div>
        </div>
        <p v-if="error" class="text-sm text-error-content" role="alert">{{ error }}</p>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-1">
                <button type="button" class="btn2 btn-xs btn-ghost" :title="trans.toolbar_bold" :aria-label="trans.toolbar_bold" :disabled="busy" @click="wrapSelection('**', '**')">
                    <i class="fa-solid fa-bold" aria-hidden="true"></i>
                </button>
                <button type="button" class="btn2 btn-xs btn-ghost" :title="trans.toolbar_italic" :aria-label="trans.toolbar_italic" :disabled="busy" @click="wrapSelection('*', '*')">
                    <i class="fa-solid fa-italic" aria-hidden="true"></i>
                </button>
                <button type="button" class="btn2 btn-xs btn-ghost" :title="trans.toolbar_quote" :aria-label="trans.toolbar_quote" :disabled="busy" @click="prefixLine('> ')">
                    <i class="fa-solid fa-quote-left" aria-hidden="true"></i>
                </button>
                <button v-if="!editing" type="button" class="btn2 btn-xs btn-ghost" :title="trans.toolbar_action" :aria-label="trans.toolbar_action" :disabled="busy" @click="prefixLine('/me ')">
                    <span class="font-mono text-[11px] font-semibold">/me</span>
                </button>
                <button v-if="mentionUrl" type="button" class="btn2 btn-xs btn-ghost" :title="trans.toolbar_mention" :aria-label="trans.toolbar_mention" :disabled="busy" @click="triggerMention">
                    <i class="fa-solid fa-at" aria-hidden="true"></i>
                </button>
                <button
                    v-if="!editing"
                    type="button"
                    class="btn2 btn-xs"
                    :class="kind === 'scene' ? 'btn-primary' : 'btn-ghost'"
                    :title="trans.scene_break"
                    :aria-pressed="kind === 'scene'"
                    :disabled="busy"
                    @click="toggleSceneMode"
                >
                    <i class="fa-solid fa-clapperboard" aria-hidden="true"></i>
                    <span class="hidden sm:inline">{{ trans.scene_break }}</span>
                </button>
                <button
                    type="button"
                    class="btn2 btn-xs"
                    :class="showDateInput ? 'btn-primary' : 'btn-ghost'"
                    :title="trans.in_game_date"
                    :aria-pressed="showDateInput"
                    :disabled="busy"
                    @click="showDateInput = !showDateInput"
                >
                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                </button>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <p v-if="showKeyboardHint" id="conversation-keyboard-hint" class="text-xs text-base-content/75">
                    {{ trans.keyboard_hint }}
                </p>
                <button v-if="editing" type="button" class="btn2 btn-sm btn-default" :disabled="busy" @click="$emit('cancel')">
                    {{ trans.cancel }}
                </button>
                <button type="submit" class="btn2 btn-sm btn-primary" :disabled="blocked || !body.trim()">
                    <i v-if="busy" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <i v-else-if="!editing" class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    {{ editing ? (busy ? trans.saving : trans.save) : (busy ? trans.sending : trans.send) }}
                </button>
            </div>
        </div>
    </form>
</template>

<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue'

const props = defineProps({
    speakers: Array,
    mentionUrl: String,
    editing: Object,
    busy: Boolean,
    blocked: Boolean,
    error: String,
    trans: Object,
})
const emit = defineEmits(['submit', 'cancel'])
const body = defineModel({ type: String, required: true })
const speaker = defineModel('speaker', { type: Number })
const kind = defineModel('kind', { type: String, default: 'message' })
const inGameDate = defineModel('inGameDate', { type: String, default: '' })
const input = ref(null)
const showDateInput = ref(false)
const mobile = window.matchMedia('(width < 48rem), (pointer: coarse)')
const useEnterForNewline = ref(mobile.matches)
const showKeyboardHint = computed(() => !props.editing && !useEnterForNewline.value)
const mentionOpen = ref(false)
const mentionResults = ref([])
const mentionIndex = ref(0)
const mentionStart = ref(-1)
let mentionTimer = null

function updateKeyboardMode(event) {
    useEnterForNewline.value = event.matches
}

onMounted(() => mobile.addEventListener('change', updateKeyboardMode))
onUnmounted(() => mobile.removeEventListener('change', updateKeyboardMode))

function selectSpeaker(id) {
    kind.value = 'message'
    speaker.value = id
    input.value?.focus({ preventScroll: true })
}

function selectNarrator() {
    kind.value = 'narrator'
    input.value?.focus({ preventScroll: true })
}

function toggleSceneMode() {
    kind.value = kind.value === 'scene' ? 'message' : 'scene'
    input.value?.focus({ preventScroll: true })
}

function closeMentions() {
    mentionOpen.value = false
    mentionResults.value = []
    mentionIndex.value = 0
    mentionStart.value = -1
}

function onInput() {
    if (!props.mentionUrl || !input.value) return
    const pos = input.value.selectionStart ?? 0
    const before = input.value.value.slice(0, pos)
    const match = before.match(/(?:^|\s)@([^\s@\n]{1,40})$/)
    if (!match) {
        closeMentions()
        return
    }
    const query = match[1]
    mentionStart.value = pos - query.length - 1
    clearTimeout(mentionTimer)
    mentionTimer = setTimeout(async () => {
        try {
            const { data } = await window.axios.get(props.mentionUrl, { params: { q: query } })
            mentionResults.value = data.entities ?? []
            mentionIndex.value = 0
            mentionOpen.value = mentionResults.value.length > 0
        } catch {
            closeMentions()
        }
    }, 200)
}

function insertMention(item) {
    if (!input.value || mentionStart.value < 0) return
    const pos = input.value.selectionStart ?? body.value.length
    const token = `${item.mention} `
    body.value = body.value.slice(0, mentionStart.value) + token + body.value.slice(pos)
    const nextPos = mentionStart.value + token.length
    closeMentions()
    nextTick(() => {
        input.value?.focus()
        input.value?.setSelectionRange(nextPos, nextPos)
    })
}

async function wrapSelection(before, after) {
    const el = input.value
    if (!el) return
    const start = el.selectionStart ?? 0
    const end = el.selectionEnd ?? 0
    const selected = body.value.slice(start, end)
    body.value = body.value.slice(0, start) + before + selected + after + body.value.slice(end)
    await nextTick()
    el.focus()
    const cursor = selected ? start + before.length + selected.length + after.length : start + before.length
    el.setSelectionRange(cursor, cursor)
}

async function prefixLine(prefix) {
    const el = input.value
    if (!el) return
    if (body.value.startsWith(prefix)) {
        el.focus()
        return
    }
    body.value = prefix + body.value
    await nextTick()
    el.focus()
}

async function triggerMention() {
    const el = input.value
    if (!el) return
    const pos = el.selectionStart ?? body.value.length
    const needsSpace = pos > 0 && !/\s/.test(body.value[pos - 1])
    const insert = needsSpace ? ' @' : '@'
    body.value = body.value.slice(0, pos) + insert + body.value.slice(pos)
    await nextTick()
    el.focus()
    const nextPos = pos + insert.length
    el.setSelectionRange(nextPos, nextPos)
}

function onKeydown(event) {
    if (!props.busy && (event.metaKey || event.ctrlKey) && !event.altKey) {
        const key = event.key.toLowerCase()
        if (key === 'b') {
            event.preventDefault()
            wrapSelection('**', '**')
            return
        }
        if (key === 'i') {
            event.preventDefault()
            wrapSelection('*', '*')
            return
        }
    }
    if (mentionOpen.value && mentionResults.value.length) {
        if (event.key === 'ArrowDown') {
            event.preventDefault()
            mentionIndex.value = (mentionIndex.value + 1) % mentionResults.value.length
            return
        }
        if (event.key === 'ArrowUp') {
            event.preventDefault()
            mentionIndex.value = (mentionIndex.value - 1 + mentionResults.value.length) % mentionResults.value.length
            return
        }
        if (event.key === 'Enter' || event.key === 'Tab') {
            event.preventDefault()
            insertMention(mentionResults.value[mentionIndex.value])
            return
        }
        if (event.key === 'Escape') {
            event.preventDefault()
            closeMentions()
            return
        }
    }
    if (event.key === 'Enter') {
        onEnter(event)
    }
}

function onEnter(event) {
    if (useEnterForNewline.value || event.shiftKey || event.isComposing) return
    event.preventDefault()
    if (!props.blocked && !event.repeat) emit('submit')
}

defineExpose({ focus: () => input.value?.focus({ preventScroll: !props.editing }) })
</script>
