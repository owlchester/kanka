<template>
    <li
        class="box-comment group/message relative min-w-0 text-sm"
        :class="rowClasses"
        :data-message-id="message.id"
    >
        <component
            :is="message.location?.url ? 'a' : 'div'"
            v-if="scene"
            :href="message.location?.url"
            class="group/scene relative block min-w-0 text-center focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary"
            :class="artwork ? 'isolate overflow-hidden rounded-lg bg-neutral text-white' : 'text-base-content'"
        >
            <template v-if="artwork">
                <img
                    :key="artwork"
                    :src="artwork"
                    alt=""
                    loading="lazy"
                    decoding="async"
                    class="absolute inset-0 -z-20 size-full object-cover motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover/scene:scale-105"
                    @error="brokenArtwork = artwork"
                >
                <div class="absolute inset-0 -z-10 bg-linear-to-t from-black via-black/75 to-black/15" aria-hidden="true"></div>
            </template>
            <div
                class="relative flex min-w-0 flex-col gap-1.5"
                :class="artwork
                    ? 'min-h-40 items-start justify-end px-4 py-4 text-start sm:min-h-52 sm:px-7 sm:py-6'
                    : (script ? 'items-start border-y border-base-content/15 py-3 text-start' : 'items-center py-2')"
            >
                <div class="flex w-full items-center gap-3">
                    <span v-if="!artwork && !script" class="h-px min-w-4 flex-1 bg-base-content/15" aria-hidden="true"></span>
                    <span class="flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em]" :class="artwork ? 'text-white/85' : 'text-base-content/70'">
                        <i class="fa-solid fa-diamond text-[0.45rem]" aria-hidden="true"></i>
                        {{ trans.scene_break }}
                    </span>
                    <span v-if="!artwork && !script" class="h-px min-w-4 flex-1 bg-base-content/15" aria-hidden="true"></span>
                </div>
                <h3
                    v-if="message.message"
                    class="min-w-0 wrap-anywhere"
                    :class="script && !artwork ? 'font-mono text-sm font-bold uppercase tracking-wide' : 'font-serif text-xl font-semibold sm:text-2xl'"
                >
                    {{ message.message }}
                </h3>
                <div
                    v-if="message.location || message.in_game_date || message.is_whisper || (!reading && message.created_at)"
                    class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs"
                    :class="[!artwork && !script ? 'justify-center' : '', artwork ? 'text-white/90' : 'text-base-content/75']"
                >
                    <span v-if="message.location" class="inline-flex min-w-0 items-center gap-1.5" :class="message.location.url ? 'group-hover/scene:underline group-focus-visible/scene:underline' : ''">
                        <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                        <span class="wrap-anywhere">{{ message.location.name }}</span>
                        <i v-if="message.location.url" class="fa-solid fa-arrow-up-right-from-square text-[0.6rem]" aria-hidden="true"></i>
                    </span>
                    <span v-if="message.in_game_date" class="wrap-anywhere">{{ message.in_game_date }}</span>
                    <span v-if="message.is_whisper" class="inline-flex min-w-0 items-baseline gap-1.5 font-medium">
                        <i class="fa-solid fa-lock text-[0.65rem]" aria-hidden="true"></i>
                        <span class="wrap-anywhere">{{ whisperLabel }}</span>
                    </span>
                    <time v-if="!reading && message.created_at" :datetime="message.created_at_iso" :title="timestamp">{{ shortTime }}</time>
                </div>
            </div>
        </component>

        <div v-else class="min-w-0">
            <div v-if="signedLetter && message.is_whisper" class="mb-3 flex flex-wrap items-center gap-2 text-xs">
                <span class="inline-flex min-w-0 items-center gap-1.5 rounded-sm bg-warning/15 px-1.5 py-0.5 font-sans text-xs font-semibold text-base-content">
                    <i class="fa-solid fa-lock text-[0.6rem]" aria-hidden="true"></i>
                    <span class="wrap-anywhere">{{ whisperLabel }}</span>
                </span>
            </div>
            <div v-if="!grouped && !signedLetter" :class="headerClass">
                <component
                    :is="entityUrl ? 'a' : 'span'"
                    :ref="setSpeaker"
                    :href="entityUrl"
                    :data-toggle="tooltipUrl ? 'tooltip-ajax' : undefined"
                    :data-id="tooltipUrl ? message.entity_id : undefined"
                    :data-url="tooltipUrl"
                    class="min-w-0 wrap-anywhere"
                    :class="[speakerClass, entityUrl ? 'text-link focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary' : '']"
                >
                    <span
                        v-if="!script"
                        class="absolute top-0 grid shrink-0 place-items-center overflow-hidden rounded-full text-xs font-semibold uppercase ring-1 ring-base-content/10"
                        :class="[letter ? 'start-0 size-9 sm:size-11' : '-start-11 size-8', narrator ? 'bg-primary/10 text-base-content' : 'bg-base-300']"
                        aria-hidden="true"
                    >
                        <img v-if="!narrator && message.avatar" :src="message.avatar" alt="" loading="lazy" class="size-full object-cover">
                        <i v-else-if="narrator" class="fa-solid fa-feather-pointed" aria-hidden="true"></i>
                        <i v-else-if="roll" class="fa-solid fa-dice-d20" aria-hidden="true"></i>
                        <span v-else>{{ speakerInitial }}</span>
                    </span>
                    {{ speakerName }}
                </component>
                <div
                    v-if="message.is_whisper || message.in_game_date || (!reading && (message.created_at || message.is_updated))"
                    class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-base-content/70"
                    :class="[letter ? 'font-serif' : '', script && !narrator ? 'ms-3 sm:ms-[19%]' : '']"
                >
                    <span v-if="message.is_whisper" class="inline-flex min-w-0 items-center gap-1.5 rounded-sm bg-warning/15 px-1.5 py-0.5 font-sans text-xs font-semibold text-base-content">
                        <i class="fa-solid fa-lock text-[0.6rem]" aria-hidden="true"></i>
                        <span class="wrap-anywhere">{{ whisperLabel }}</span>
                    </span>
                    <span v-if="message.in_game_date" class="wrap-anywhere" :class="letter ? 'text-sm italic' : ''">{{ message.in_game_date }}</span>
                    <time v-if="!reading && message.created_at" :datetime="message.created_at_iso" :title="timestamp">{{ letter ? letterDate : shortTime }}</time>
                    <span v-if="!reading && message.is_updated" :title="message.updated_at">{{ trans.is_updated }}</span>
                </div>
            </div>
            <span v-else class="sr-only">{{ speakerName }}</span>

            <ConversationRoll
                v-if="roll"
                class="mt-1.5"
                :class="script && !narrator ? 'ms-3 sm:ms-[19%]' : ''"
                :message="message"
                :reading="reading"
                :fresh="fresh"
                :can-reroll="canReroll"
                :busy="busy"
                :trans="trans"
                @reroll="emit('reroll')"
            />
            <template v-else>
                <div
                    v-if="message.message_html"
                    class="conversation-markdown comment-text"
                    :class="[bodyClass, markdownProseClass]"
                    v-html="message.message_html"
                ></div>
                <p v-else class="comment-text whitespace-pre-wrap" :class="bodyClass">{{ bodyText }}</p>
            </template>
            <div v-if="signedLetter" class="mt-6 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-2 font-serif">
                <div
                    v-if="message.in_game_date || (!reading && (message.created_at || message.is_updated))"
                    class="flex min-w-0 flex-wrap items-baseline gap-x-2 gap-y-0.5 text-xs text-base-content/70 sm:text-sm"
                >
                    <span v-if="message.in_game_date" class="wrap-anywhere italic">{{ message.in_game_date }}</span>
                    <time v-if="!reading && message.created_at" :datetime="message.created_at_iso" :title="timestamp">{{ letterDate }}</time>
                    <span v-if="!reading && message.is_updated" :title="message.updated_at">{{ trans.is_updated }}</span>
                </div>
                <div class="ms-auto flex min-w-0 items-center gap-3 text-end text-base italic">
                    <span class="h-px w-6 shrink-0 bg-base-content/25" aria-hidden="true"></span>
                    <component
                        :is="entityUrl ? 'a' : 'span'"
                        :ref="setSpeaker"
                        :href="entityUrl"
                        :data-toggle="tooltipUrl ? 'tooltip-ajax' : undefined"
                        :data-id="tooltipUrl ? message.entity_id : undefined"
                        :data-url="tooltipUrl"
                        class="min-w-0 wrap-anywhere"
                        :class="entityUrl ? 'text-link focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary' : 'text-base-content/80'"
                    >
                        {{ speakerName }}
                    </component>
                </div>
            </div>
            <div v-if="grouped && !reading && (message.created_at || message.is_updated)" class="text-xs text-base-content/70" :class="message.is_updated ? '' : 'sr-only'">
                <time v-if="message.created_at" :datetime="message.created_at_iso" :title="timestamp" :class="message.is_updated ? 'me-2' : ''">{{ shortTime }}</time>
                <span v-if="message.is_updated" :title="message.updated_at">{{ trans.is_updated }}</span>
            </div>
        </div>

        <div v-if="!reading" class="absolute end-1.5 top-0 sm:end-3" :class="actionOffset">
            <button
                :id="`conversation-actions-${message.id}`"
                ref="trigger"
                v-tippy="popover"
                type="button"
                class="grid size-9 cursor-pointer place-items-center rounded-md bg-base-100 text-base-content/80 hover:bg-base-300 hover:text-base-content focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-safe:transition-opacity"
                :class="expanded ? '' : '[@media(hover:hover)_and_(pointer:fine)]:opacity-0 [@media(any-pointer:coarse)]:opacity-100! group-hover/message:opacity-100 group-focus-within/message:opacity-100'"
                :aria-expanded="expanded"
                :aria-controls="expanded ? `conversation-options-${message.id}` : undefined"
                :aria-label="trans.actions"
                :title="grouped ? timestamp : trans.actions"
            >
                <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
            </button>
        </div>
        <div v-if="!reading" hidden>
            <div
                :id="`conversation-options-${message.id}`"
                ref="menu"
                class="flex min-w-44 max-w-[calc(100vw-2rem)] flex-col gap-1"
                role="group"
                :aria-label="trans.actions"
                @keydown.esc.stop.prevent="close"
                @keydown.tab="leaveMenu"
            >
                <template v-if="confirming">
                    <p class="px-2 pt-1 text-sm">{{ trans.confirm_delete }}</p>
                    <div class="flex justify-end gap-1">
                        <button type="button" class="btn2 btn-sm btn-default" @click="cancelDelete">{{ trans.cancel }}</button>
                        <button type="button" class="btn2 btn-sm btn-error" :disabled="busy" @click="remove">{{ trans.remove }}</button>
                    </div>
                </template>
                <template v-else>
                    <button v-if="canEdit" type="button" :class="actionClass" :disabled="busy || editing" @click="edit">
                        <i class="fa-solid fa-pen w-4 shrink-0 text-center" aria-hidden="true"></i>
                        {{ trans.edit }}
                    </button>
                    <button type="button" :class="actionClass" @click="copy">
                        <i class="fa-regular fa-copy w-4 shrink-0 text-center" aria-hidden="true"></i>
                        {{ trans.copy }}
                    </button>
                    <button v-if="canDelete" type="button" :class="actionClass" :disabled="busy" @click="confirmDelete">
                        <i class="fa-solid fa-trash w-4 shrink-0 text-center" aria-hidden="true"></i>
                        {{ trans.remove }}
                    </button>
                </template>
            </div>
        </div>
        <p v-if="failed" class="mt-1 text-end text-sm text-error-content" role="alert">{{ trans.request_failed }}</p>
    </li>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { directive as vTippy } from 'vue-tippy'
import ConversationRoll from './ConversationRoll.vue'
import { copyToClipboard } from '../../utility/copyToClipboard.js'

const props = defineProps({
    message: Object,
    styleMode: {
        type: String,
        default: 'chat',
    },
    grouped: Boolean,
    endsGroup: Boolean,
    canEdit: Boolean,
    canDelete: Boolean,
    busy: Boolean,
    editing: Boolean,
    failed: Boolean,
    reading: Boolean,
    fresh: Boolean,
    canReroll: Boolean,
    trans: Object,
})
const emit = defineEmits(['edit', 'remove', 'reroll'])
const expanded = ref(false)
const confirming = ref(false)
const trigger = ref(null)
const menu = ref(null)
const brokenArtwork = ref(null)
const actionClass = 'flex min-h-8 w-full items-center gap-2 rounded-md px-2 py-1.5 text-left hover:bg-base-200 focus-visible:bg-base-200 disabled:opacity-50'
const markdownProseClass = '[&_p]:my-1 [&_p:first-child]:mt-0 [&_p:last-child]:mb-0 [&_h1]:text-base [&_h1]:font-bold [&_h2]:text-base [&_h2]:font-bold [&_h3]:text-sm [&_h3]:font-semibold [&_blockquote]:border-s-2 [&_blockquote]:border-base-content/30 [&_blockquote]:ps-3 [&_blockquote]:italic [&_pre]:overflow-x-auto [&_img]:max-w-full [&_code]:rounded [&_code]:bg-base-300 [&_code]:px-1 [&_a]:text-link [&_ul]:list-disc [&_ul]:ps-5 [&_ol]:list-decimal [&_ol]:ps-5 [&_hr]:my-2 [&_hr]:border-base-300'

const script = computed(() => props.styleMode === 'script')
const letter = computed(() => props.styleMode === 'letter')
const scene = computed(() => props.message.kind === 'scene')
const roll = computed(() => props.message.kind === 'roll')
const narrator = computed(() => props.message.kind === 'narrator')
const signedLetter = computed(() => letter.value && !narrator.value && !roll.value)
const direction = computed(() => narrator.value || props.message.is_action)
const artwork = computed(() => {
    const url = props.message.location?.artwork
    return url === brokenArtwork.value ? null : url
})
const language = document.documentElement.lang || undefined
const date = computed(() => new Date(props.message.created_at_iso))
const timestamp = computed(() => date.value.toLocaleString(language))
const letterDate = computed(() => date.value.toLocaleDateString(language, { dateStyle: 'long' }))
const shortTime = computed(() => {
    if (Number.isNaN(date.value.getTime())) return props.message.created_at
    const today = new Date()
    const sameDay = date.value.toDateString() === today.toDateString()
    return date.value.toLocaleString(language, {
        ...(sameDay ? {} : { month: 'short', day: 'numeric' }),
        ...(date.value.getFullYear() === today.getFullYear() ? {} : { year: 'numeric' }),
        hour: '2-digit', minute: '2-digit',
    })
})
const speakerName = computed(() => narrator.value ? props.trans.narrator : (props.message.entity ?? props.message.user ?? props.trans.user_unknown))
const speakerInitial = computed(() => [...(speakerName.value ?? '')][0] ?? '')
const entityUrl = computed(() => narrator.value ? undefined : props.message.entity_url)
const tooltipUrl = computed(() => entityUrl.value ? props.message.entity_tooltip : undefined)
const bodyText = computed(() => props.message.is_action ? props.message.message.trimStart().slice(4) : props.message.message)
const whisperLabel = computed(() => {
    const names = (props.message.whisper_recipients ?? []).map(recipient => recipient.name).filter(Boolean).join(', ')
    if (!names) return roll.value ? (props.trans.roll_private || 'Secret roll') : props.trans.whisper_toggle
    const label = roll.value ? (props.trans.whisper_secret_roll || 'Secret roll · :names') : (props.trans.whisper_to_names || 'Whisper to :names')
    return label.replace(':names', () => names)
})

let speakerElement
function setSpeaker(element) {
    if (element === speakerElement) return
    speakerElement?._tippy?.destroy()
    speakerElement = element
}
onBeforeUnmount(() => setSpeaker(null))
watch(tooltipUrl, () => speakerElement?._tippy?.destroy())

const rowClasses = computed(() => [
    `message-author-${props.message.from_id}`,
    `message-real-author-${props.message.created_by}`,
    props.editing ? 'bg-primary/10' : props.message.is_whisper ? 'bg-warning/5' : '',
    props.message.is_whisper && 'border-s-2 border-warning/60',
    !scene.value && !letter.value && 'pe-3 sm:pe-6',
    !props.reading && !scene.value && '[@media(hover:none),(any-pointer:coarse)]:pe-12!',
    !props.reading && !letter.value && !script.value && !scene.value && 'hover:bg-base-200/50 focus-within:bg-base-200/50',
    scene.value
        ? 'my-3'
        : letter.value
            ? 'mx-auto my-4 max-w-[72ch] rounded-lg bg-base-100 px-5 py-5 shadow-sm first:mt-0 last:mb-0 sm:my-6 sm:px-8 sm:py-8'
            : script.value
                ? [
                    'mx-auto max-w-4xl ps-3 sm:ps-8',
                    (props.message.is_whisper || props.editing) ? 'my-1 py-3' : 'pb-1 pt-4',
                ]
                : [
                    'ps-14 sm:ps-16',
                    props.grouped ? 'message-followup py-px' : 'message-first mt-2 pb-px pt-1 first:mt-0',
                    props.endsGroup && 'pb-1',
                    !props.reading && '[@media(hover:none),(any-pointer:coarse)]:min-h-9',
                ],
])

const headerClass = computed(() => [
    'relative flex min-w-0 flex-wrap gap-x-2 gap-y-0.5',
    letter.value
        ? 'min-h-9 flex-col justify-center ps-12 sm:min-h-11 sm:ps-14'
        : script.value
            ? (narrator.value ? 'items-baseline' : 'flex-col')
            : 'items-baseline',
])

const speakerClass = computed(() => letter.value
    ? 'font-serif text-lg font-semibold leading-tight'
    : script.value
        ? ['font-mono text-xs font-semibold uppercase tracking-[0.14em]', !narrator.value && 'ms-8 sm:ms-[34%]']
        : (narrator.value ? 'text-xs font-semibold uppercase tracking-widest text-base-content/75' : 'font-semibold'))

const bodyClass = computed(() => [
    'min-w-0 wrap-anywhere',
    signedLetter.value
        ? 'font-serif text-base leading-relaxed sm:text-lg'
        : letter.value
            ? 'mt-3 font-serif text-base leading-relaxed sm:text-lg'
            : script.value
                ? [
                    'mt-0.5 font-mono leading-relaxed',
                    narrator.value ? 'max-w-[68ch]' : 'ms-3 max-w-[54ch] sm:ms-[19%] sm:w-3/5',
                ]
                : (narrator.value ? 'mt-1 border-s border-base-content/20 ps-2.5 leading-relaxed' : 'leading-snug'),
    direction.value && 'italic text-base-content/85',
])

const actionOffset = computed(() => scene.value
    ? (artwork.value ? 'mt-3' : 'mt-2')
    : letter.value
        ? 'mt-2 sm:mt-3'
        : script.value
            ? 'mt-2.5'
            : '')
const popover = {
    content: () => menu.value,
    appendTo: () => document.body,
    theme: 'kanka-dropdown',
    placement: 'bottom-end',
    trigger: 'click',
    interactive: true,
    role: 'presentation',
    aria: { content: null, expanded: false },
    zIndex: 1200,
    onShow() {
        expanded.value = true
    },
    onMount: focusFirstAction,
    onHide() {
        if (menu.value?.contains(document.activeElement)) trigger.value?.focus({ preventScroll: true })
        expanded.value = false
        confirming.value = false
    },
}

watch(() => props.reading, reading => {
    if (reading) close()
})

function close() {
    trigger.value?._tippy?.hide()
}

function focusFirstAction() {
    menu.value?.querySelector('button:not(:disabled)')?.focus({ preventScroll: true })
}

function leaveMenu(event) {
    const actions = menu.value.querySelectorAll('button:not(:disabled)')
    if (event.target === (event.shiftKey ? actions[0] : actions[actions.length - 1])) {
        if (event.shiftKey) event.preventDefault()
        close()
    }
}

async function confirmDelete() {
    confirming.value = true
    await nextTick()
    focusFirstAction()
}

async function cancelDelete() {
    confirming.value = false
    await nextTick()
    focusFirstAction()
}

function remove() {
    close()
    emit('remove')
}

function edit() {
    close()
    emit('edit')
}

async function copy() {
    const metadata = props.message.metadata
    const text = roll.value && metadata
        ? `${metadata.label ? `${metadata.label}: ` : ''}${metadata.expression} = ${metadata.total}`
        : props.message.message
    try {
        await copyToClipboard(text)
    } catch {
        window.showToast(props.trans.copy_failed, 'error')
        return
    }

    close()
    window.showToast(props.trans.copied)
}
</script>
