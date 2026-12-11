<template>
    <li
        class="box-comment min-w-0 px-3 py-1 sm:px-4"
        :class="rowClasses"
    >
        <!-- Scene Divider (all modes, tailored per style) -->
        <div
            v-if="message.kind === 'scene'"
            class="flex items-center gap-3"
            :class="styleMode === 'script' ? 'my-2 bg-base-100 px-3 py-2' : ''"
        >
            <div v-if="styleMode !== 'script'" class="h-px grow bg-base-300"></div>
            <div
                class="flex flex-col gap-1"
                :class="styleMode === 'script' ? 'grow items-start text-left' : 'items-center text-center'"
            >
                <span
                    class="text-xs font-semibold uppercase tracking-wider text-base-content/85"
                    :class="styleMode === 'script' ? 'tracking-widest text-base-content' : ''"
                >
                    {{ message.message }}
                </span>
                <div v-if="message.location || message.in_game_date" class="flex flex-wrap items-center gap-1.5" :class="styleMode === 'script' ? '' : 'justify-center'">
                    <a
                        v-if="message.location"
                        :href="message.location.url"
                        class="inline-flex items-center gap-1.5 rounded-full border border-base-300 bg-base-100 px-2 py-0.5 text-[11px] font-medium text-base-content/85 hover:border-primary"
                    >
                        <img
                            v-if="message.location.image"
                            :src="message.location.image"
                            alt=""
                            class="h-3.5 w-3.5 rounded-full object-cover"
                        >
                        <i v-else class="fa-solid fa-location-dot text-[10px] text-primary" aria-hidden="true"></i>
                        <span>{{ message.location.name }}</span>
                    </a>
                    <span v-if="message.in_game_date" class="rounded-full bg-base-300 px-2 py-0.5 text-[11px] text-base-content/75">
                        {{ message.in_game_date }}
                    </span>
                </div>
            </div>
            <div v-if="styleMode !== 'script'" class="h-px grow bg-base-300"></div>
            <div :class="actionsContainerClass">
                <button
                    :id="`conversation-actions-${message.id}`"
                    ref="trigger"
                    v-tippy="popover"
                    type="button"
                    class="btn2 btn-sm btn-ghost min-h-8 min-w-8 shrink-0 justify-center"
                    :aria-expanded="expanded"
                    :aria-controls="expanded ? `conversation-options-${message.id}` : undefined"
                    :aria-label="trans.actions"
                >
                    <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <!-- Roll Card (all modes) -->
        <div v-else-if="message.kind === 'roll'" class="flex min-w-0 items-start gap-3">
            <div class="mt-0.5 w-9 shrink-0">
                <img
                    v-if="message.avatar"
                    :src="message.avatar"
                    :alt="speakerName"
                    class="h-9 w-9 rounded-full object-cover"
                >
                <span
                    v-else
                    class="flex h-9 w-9 items-center justify-center rounded-full bg-primary/15 text-primary"
                    aria-hidden="true"
                >
                    <i class="fa-solid fa-dice-d20 text-sm"></i>
                </span>
            </div>
            <div class="min-w-0 grow">
                <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                    <strong class="min-w-0 wrap-anywhere text-sm">
                        <a v-if="message.entity_url" class="text-link" :href="message.entity_url">{{ message.entity }}</a>
                        <template v-else>{{ speakerName }}</template>
                    </strong>
                    <span
                        v-if="message.is_whisper"
                        class="inline-flex items-center gap-1 rounded-full bg-warning/15 px-2 py-0.5 text-[11px] font-medium text-warning-content"
                    >
                        <i class="fa-solid fa-eye-slash text-[10px]" aria-hidden="true"></i>
                        <span>{{ whisperBadgeLabel }}</span>
                    </span>
                    <span v-if="message.in_game_date" class="rounded-full bg-base-300 px-2 py-0.5 text-[11px] text-base-content/75">
                        {{ message.in_game_date }}
                    </span>
                    <time class="text-xs text-base-content/75" :datetime="message.created_at_iso" :title="timestamp">
                        {{ message.created_at }}
                    </time>
                </div>

                <div class="mt-1.5 flex items-center justify-between gap-3 rounded-lg border border-base-300/80 bg-base-200/50 px-3 py-2">
                    <div class="min-w-0 grow">
                        <div class="flex flex-wrap items-center gap-2">
                            <span v-if="rollMeta?.label" class="text-sm font-semibold text-base-content">
                                {{ rollMeta.label }}
                            </span>
                            <code class="rounded bg-base-300 px-1.5 py-0.5 font-mono text-xs text-base-content/85">
                                {{ rollMeta?.expression ?? message.message }}
                            </code>
                            <span
                                v-if="rollMeta?.highlight === 'crit'"
                                class="rounded-full bg-success/20 px-2 py-0.5 text-[11px] font-semibold text-success-content"
                            >
                                {{ trans.roll_crit || 'Nat 20' }}
                            </span>
                            <span
                                v-else-if="rollMeta?.highlight === 'fumble'"
                                class="rounded-full bg-error/20 px-2 py-0.5 text-[11px] font-semibold text-error-content"
                            >
                                {{ trans.roll_fumble || 'Nat 1' }}
                            </span>
                        </div>
                        <div v-if="rollMeta?.rolls?.length" class="mt-1.5 flex flex-wrap items-center gap-1.5 text-xs">
                            <template v-for="(term, termIdx) in rollMeta.rolls" :key="termIdx">
                                <span
                                    v-for="(val, dieIdx) in term.kept"
                                    :key="`k-${termIdx}-${dieIdx}`"
                                    class="inline-flex min-w-6 items-center justify-center rounded border border-base-300 bg-base-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold"
                                >
                                    {{ val }}
                                </span>
                                <span
                                    v-for="(val, dieIdx) in term.dropped"
                                    :key="`d-${termIdx}-${dieIdx}`"
                                    class="inline-flex min-w-6 items-center justify-center rounded border border-base-300/60 bg-base-200 px-1.5 py-0.5 font-mono text-[11px] text-base-content/45 line-through"
                                >
                                    {{ val }}
                                </span>
                            </template>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <span
                            class="text-2xl font-bold tabular-nums"
                            :class="rollMeta?.highlight === 'crit' ? 'text-success-content' : (rollMeta?.highlight === 'fumble' ? 'text-error-content' : 'text-base-content')"
                        >
                            {{ rollMeta?.total ?? '' }}
                        </span>
                    </div>
                </div>
            </div>
            <div :class="actionsContainerClass">
                <button
                    :id="`conversation-actions-${message.id}`"
                    ref="trigger"
                    v-tippy="popover"
                    type="button"
                    class="btn2 btn-sm btn-ghost min-h-8 min-w-8 shrink-0 justify-center"
                    :aria-expanded="expanded"
                    :aria-controls="expanded ? `conversation-options-${message.id}` : undefined"
                    :aria-label="trans.actions"
                >
                    <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <!-- Letter Mode -->
        <div v-else-if="styleMode === 'letter'" class="flex flex-col gap-3">
            <div class="flex items-start justify-between gap-3 border-b border-base-300/60 pb-2.5">
                <div class="flex min-w-0 items-center gap-3">
                    <div
                        v-if="message.kind === 'narrator'"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/15 text-primary"
                        aria-hidden="true"
                    >
                        <i class="fa-solid fa-feather-pointed text-xs"></i>
                    </div>
                    <img
                        v-else-if="message.avatar"
                        :src="message.avatar"
                        :alt="speakerName"
                        class="h-9 w-9 shrink-0 rounded-full object-cover"
                    >
                    <span
                        v-else
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-base-300 text-xs font-semibold uppercase text-base-content"
                        aria-hidden="true"
                    >
                        {{ speakerInitial }}
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                            <strong v-if="message.kind === 'narrator'" class="text-xs uppercase tracking-wider text-primary">
                                {{ trans.narrator }}
                            </strong>
                            <strong v-else class="wrap-anywhere text-sm">
                                <a v-if="message.entity_url" class="text-link" :href="message.entity_url">{{ message.entity }}</a>
                                <template v-else>{{ speakerName }}</template>
                            </strong>
                            <span
                                v-if="message.is_whisper"
                                class="inline-flex items-center gap-1 rounded-full bg-warning/15 px-2 py-0.5 text-[11px] font-medium text-warning-content"
                            >
                                <i class="fa-solid fa-eye-slash text-[10px]" aria-hidden="true"></i>
                                <span>{{ whisperBadgeLabel }}</span>
                            </span>
                            <span v-if="message.in_game_date" class="rounded-full bg-base-300 px-2 py-0.5 text-[11px] font-medium text-base-content/80">
                                {{ message.in_game_date }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2 text-xs text-base-content/70">
                            <time :datetime="message.created_at_iso" :title="timestamp">{{ message.created_at }}</time>
                            <span v-if="message.is_updated" :title="message.updated_at">{{ trans.is_updated }}</span>
                        </div>
                    </div>
                </div>
                <div :class="actionsContainerClass">
                    <button
                        :id="`conversation-actions-${message.id}`"
                        ref="trigger"
                        v-tippy="popover"
                        type="button"
                        class="btn2 btn-sm btn-ghost min-h-8 min-w-8 shrink-0 justify-center"
                        :aria-expanded="expanded"
                        :aria-controls="expanded ? `conversation-options-${message.id}` : undefined"
                        :aria-label="trans.actions"
                    >
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <div
                v-if="message.message_html"
                class="conversation-markdown comment-text min-w-0 wrap-anywhere leading-relaxed"
                :class="[markdownProseClass, (message.kind === 'narrator' || message.is_action) ? 'italic text-base-content/90' : '']"
                v-html="message.message_html"
            ></div>
            <p
                v-else
                class="comment-text min-w-0 whitespace-pre-wrap wrap-anywhere leading-relaxed"
                :class="(message.kind === 'narrator' || message.is_action) ? 'italic text-base-content/90' : ''"
            >
                {{ message.message }}
            </p>
        </div>

        <!-- Script Mode -->
        <div v-else-if="styleMode === 'script'" class="flex items-start gap-3">
            <div class="min-w-0 grow" :class="message.kind === 'narrator' ? 'pl-4 sm:pl-8' : ''">
                <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                    <span
                        v-if="message.kind === 'narrator'"
                        class="text-[11px] font-semibold uppercase tracking-widest text-primary"
                    >
                        {{ trans.narrator }}
                    </span>
                    <strong v-else class="text-xs font-bold uppercase tracking-widest text-base-content">
                        <a v-if="message.entity_url" class="text-link" :href="message.entity_url">{{ message.entity }}</a>
                        <template v-else>{{ speakerName }}</template>
                    </strong>
                    <span
                        v-if="message.is_whisper"
                        class="inline-flex items-center gap-1 rounded-full bg-warning/15 px-2 py-0.5 text-[11px] font-medium text-warning-content"
                    >
                        <i class="fa-solid fa-eye-slash text-[10px]" aria-hidden="true"></i>
                        <span>{{ whisperBadgeLabel }}</span>
                    </span>
                    <span v-if="message.in_game_date" class="rounded-full bg-base-300 px-2 py-0.5 text-[11px] text-base-content/75">
                        {{ message.in_game_date }}
                    </span>
                    <time class="text-[11px] text-base-content/60" :datetime="message.created_at_iso" :title="timestamp">
                        {{ message.created_at }}
                    </time>
                    <span v-if="message.is_updated" class="text-[11px] text-base-content/60" :title="message.updated_at">
                        {{ trans.is_updated }}
                    </span>
                </div>
                <div
                    v-if="message.message_html"
                    class="conversation-markdown comment-text min-w-0 wrap-anywhere pt-0.5"
                    :class="[markdownProseClass, (message.kind === 'narrator' || message.is_action) ? 'italic text-base-content/85' : '']"
                    v-html="message.message_html"
                ></div>
                <p
                    v-else
                    class="comment-text min-w-0 whitespace-pre-wrap wrap-anywhere pt-0.5"
                    :class="(message.kind === 'narrator' || message.is_action) ? 'italic text-base-content/85' : ''"
                >
                    {{ message.message }}
                </p>
            </div>
            <div :class="actionsContainerClass">
                <button
                    :id="`conversation-actions-${message.id}`"
                    ref="trigger"
                    v-tippy="popover"
                    type="button"
                    class="btn2 btn-sm btn-ghost min-h-8 min-w-8 shrink-0 justify-center"
                    :aria-expanded="expanded"
                    :aria-controls="expanded ? `conversation-options-${message.id}` : undefined"
                    :aria-label="trans.actions"
                >
                    <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <!-- Chat Mode: Narrator -->
        <div v-else-if="message.kind === 'narrator'" class="flex min-w-0 items-start gap-3">
            <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/15 text-primary" aria-hidden="true">
                <i class="fa-solid fa-feather-pointed text-xs"></i>
            </div>
            <div class="min-w-0 grow">
                <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                    <strong class="text-xs uppercase tracking-wide text-primary">{{ trans.narrator }}</strong>
                    <span
                        v-if="message.is_whisper"
                        class="inline-flex items-center gap-1 rounded-full bg-warning/15 px-2 py-0.5 text-[11px] font-medium text-warning-content"
                    >
                        <i class="fa-solid fa-eye-slash text-[10px]" aria-hidden="true"></i>
                        <span>{{ whisperBadgeLabel }}</span>
                    </span>
                    <span v-if="message.in_game_date" class="rounded-full bg-base-300 px-2 py-0.5 text-[11px] text-base-content/75">
                        {{ message.in_game_date }}
                    </span>
                    <time class="text-xs text-base-content/75" :datetime="message.created_at_iso" :title="timestamp">
                        {{ message.created_at }}
                    </time>
                </div>
                <div class="flex min-w-0 items-start gap-2">
                    <div
                        v-if="message.message_html"
                        class="conversation-markdown comment-text min-w-0 grow wrap-anywhere py-1 italic text-base-content/90"
                        :class="markdownProseClass"
                        v-html="message.message_html"
                    ></div>
                    <p v-else class="comment-text min-w-0 grow whitespace-pre-wrap wrap-anywhere py-1 italic text-base-content/90">
                        {{ message.message }}
                    </p>
                    <span v-if="message.is_updated" class="mt-1.5 shrink-0 text-xs text-base-content/75" :title="message.updated_at">
                        {{ trans.is_updated }}
                    </span>
                    <div :class="actionsContainerClass">
                        <button
                            :id="`conversation-actions-${message.id}`"
                            ref="trigger"
                            v-tippy="popover"
                            type="button"
                            class="btn2 btn-sm btn-ghost min-h-8 min-w-8 shrink-0 justify-center"
                            :aria-expanded="expanded"
                            :aria-controls="expanded ? `conversation-options-${message.id}` : undefined"
                            :aria-label="trans.actions"
                        >
                            <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chat Mode: Standard Message -->
        <div v-else class="flex min-w-0 items-start gap-3">
            <div v-if="!grouped" class="mt-0.5 w-9 shrink-0">
                <img
                    v-if="message.avatar"
                    :src="message.avatar"
                    :alt="speakerName"
                    class="h-9 w-9 rounded-full object-cover"
                >
                <span
                    v-else
                    class="flex h-9 w-9 items-center justify-center rounded-full bg-base-300 text-xs font-semibold uppercase text-base-content"
                    aria-hidden="true"
                >
                    {{ speakerInitial }}
                </span>
            </div>
            <div v-else class="w-9 shrink-0" aria-hidden="true"></div>

            <div class="min-w-0 grow">
                <div :class="grouped ? 'sr-only' : 'flex flex-wrap items-baseline gap-x-2 gap-y-0.5'">
                    <strong class="min-w-0 wrap-anywhere text-sm">
                        <a v-if="!grouped && message.entity_url" class="text-link" :href="message.entity_url">{{ message.entity }}</a>
                        <template v-else>{{ speakerName }}</template>
                    </strong>
                    <span
                        v-if="message.is_whisper"
                        class="inline-flex items-center gap-1 rounded-full bg-warning/15 px-2 py-0.5 text-[11px] font-medium text-warning-content"
                    >
                        <i class="fa-solid fa-eye-slash text-[10px]" aria-hidden="true"></i>
                        <span>{{ whisperBadgeLabel }}</span>
                    </span>
                    <span v-if="message.in_game_date" class="rounded-full bg-base-300 px-2 py-0.5 text-[11px] text-base-content/75">
                        {{ message.in_game_date }}
                    </span>
                    <time class="text-xs text-base-content/75" :datetime="message.created_at_iso" :title="timestamp">
                        {{ message.created_at }}
                    </time>
                </div>
                <div class="flex min-w-0 items-start gap-2">
                    <div
                        v-if="message.message_html"
                        class="conversation-markdown comment-text min-w-0 grow wrap-anywhere py-1"
                        :class="[markdownProseClass, message.is_action ? 'italic text-base-content/90' : '']"
                        v-html="message.message_html"
                    ></div>
                    <p
                        v-else
                        class="comment-text min-w-0 grow whitespace-pre-wrap wrap-anywhere py-1"
                        :class="message.is_action ? 'italic text-base-content/90' : ''"
                    >
                        {{ message.message }}
                    </p>
                    <span v-if="message.is_updated" class="mt-1.5 shrink-0 text-xs text-base-content/75" :title="message.updated_at">
                        {{ trans.is_updated }}
                    </span>
                    <div :class="actionsContainerClass">
                        <button
                            :id="`conversation-actions-${message.id}`"
                            ref="trigger"
                            v-tippy="popover"
                            type="button"
                            class="btn2 btn-sm btn-ghost min-h-8 min-w-8 shrink-0 justify-center"
                            :aria-expanded="expanded"
                            :aria-controls="expanded ? `conversation-options-${message.id}` : undefined"
                            :aria-label="trans.actions"
                        >
                            <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div hidden>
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
        <p v-if="failed" class="pb-2 text-right text-sm text-error-content" role="alert">{{ trans.request_failed }}</p>
    </li>
</template>

<script setup>
import { computed, nextTick, ref } from 'vue'
import { directive as vTippy } from 'vue-tippy'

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
    trans: Object,
})
const emit = defineEmits(['edit', 'remove'])
const expanded = ref(false)
const confirming = ref(false)
const trigger = ref(null)
const menu = ref(null)
const actionClass = 'flex min-h-8 w-full items-center gap-2 rounded-md px-2 py-1.5 text-left hover:bg-base-200 focus-visible:bg-base-200 disabled:opacity-50'
const markdownProseClass = '[&_p]:my-1 [&_p:first-child]:mt-0 [&_p:last-child]:mb-0 [&_h1]:text-base [&_h1]:font-bold [&_h2]:text-base [&_h2]:font-bold [&_h3]:text-sm [&_h3]:font-semibold [&_blockquote]:border-l-2 [&_blockquote]:border-base-content/30 [&_blockquote]:pl-3 [&_blockquote]:italic [&_code]:rounded [&_code]:bg-base-300 [&_code]:px-1 [&_a]:text-link [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_hr]:my-2 [&_hr]:border-base-300'

const timestamp = computed(() => new Date(props.message.created_at_iso).toLocaleString(document.documentElement.lang || undefined))
const speakerName = computed(() => props.message.user ?? props.message.entity ?? props.trans.user_unknown)
const speakerInitial = computed(() => speakerName.value.slice(0, 1))
const rollMeta = computed(() => (props.message.kind === 'roll' ? props.message.metadata : null))
const whisperBadgeLabel = computed(() => {
    const names = (props.message.whisper_recipients ?? []).map(recipient => recipient.name).filter(Boolean).join(', ')
    if (!names) {
        return props.trans.whisper_toggle || 'Whisper'
    }
    if (props.message.kind === 'roll') {
        return (props.trans.whisper_secret_roll || 'Secret roll · :names').replace(':names', names)
    }
    return (props.trans.whisper_to_names || 'Whisper to :names').replace(':names', names)
})

const rowClasses = computed(() => {
    const base = [
        'group',
        `message-author-${props.message.from_id}`,
        `message-real-author-${props.message.created_by}`,
    ]
    const whisperBorder = props.message.is_whisper ? 'border border-dashed border-warning/60' : ''
    if (props.message.kind === 'scene') {
        return [...base, 'mt-3 bg-transparent px-0 py-2 first:mt-0']
    }
    if (props.styleMode === 'letter') {
        return [
            ...base,
            'mt-4 rounded-xl border p-5 first:mt-0 sm:p-6',
            props.editing ? 'border-primary bg-base-300' : (props.message.is_whisper ? 'border-dashed border-warning/60 bg-base-100' : (props.message.kind === 'narrator' ? 'border-primary/50 bg-base-100' : 'border-base-300/80 bg-base-100')),
        ]
    }
    if (props.styleMode === 'script') {
        return [
            ...base,
            'mt-2 border-l-2 py-1.5 pl-3 pr-2 first:mt-0',
            props.editing ? 'border-primary bg-base-300' : (props.message.is_whisper ? 'border-warning/70 bg-base-100' : (props.message.kind === 'narrator' ? 'border-primary/40 bg-base-100' : 'border-base-300 bg-base-100')),
        ]
    }
    if (props.message.kind === 'roll') {
        return [
            ...base,
            'mt-3 rounded-lg py-2 first:mt-0',
            whisperBorder,
            props.editing ? 'bg-base-300' : 'bg-base-100',
        ]
    }
    return [
        ...base,
        props.grouped ? 'message-followup' : 'message-first mt-3 rounded-t-lg pt-2 first:mt-0',
        props.endsGroup && 'rounded-b-lg pb-2',
        whisperBorder,
        props.editing ? 'bg-base-300' : (props.message.kind === 'narrator' ? 'border border-primary/50 bg-base-100' : 'bg-base-100'),
    ]
})

const actionsContainerClass = computed(() => [
    'shrink-0 transition-opacity',
    expanded.value
        ? 'opacity-100'
        : '[@media(hover:hover)]:opacity-0 [@media(hover:hover)]:group-hover:opacity-100 [@media(hover:hover)]:focus-within:opacity-100',
])

const popover = {
    content: () => menu.value,
    appendTo: () => document.body,
    theme: 'kanka-dropdown',
    placement: 'bottom-end',
    trigger: 'click',
    interactive: true,
    role: 'presentation',
    aria: { content: null, expanded: false },
    zIndex: 890,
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
    const text = props.message.kind === 'roll' && rollMeta.value
        ? `${rollMeta.value.label ? `${rollMeta.value.label}: ` : ''}${rollMeta.value.expression} = ${rollMeta.value.total}`
        : props.message.message
    try {
        await navigator.clipboard.writeText(text)
    } catch {
        window.showToast(props.trans.copy_failed, 'error')
        return
    }

    close()
    window.showToast(props.trans.copied)
}
</script>
