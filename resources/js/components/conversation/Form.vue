<template>
    <form
        ref="surface"
        class="relative flex min-w-0 flex-col gap-1 rounded-xl border bg-base-100 px-2 py-2 transition-colors @sm:px-3"
        :class="privateDraft || editing?.is_whisper ? 'border-warning/70' : 'border-base-300 focus-within:border-primary/60'"
        @submit.prevent="submitMessage"
        @keydown.esc="onEscape"
    >
        <div v-if="editing || activeKind === 'scene'" class="flex min-w-0 items-center gap-2 text-xs">
            <i class="fa-solid text-base-content/70" :class="editing ? 'fa-pen' : 'fa-clapperboard'" aria-hidden="true"></i>
            <strong>{{ editing ? trans.editing : trans.scene_break }}</strong>
            <span v-if="editing" class="truncate text-base-content/75">
                {{ editing.kind === 'narrator' ? trans.narrator : (editing.kind === 'scene' ? trans.scene_break : (editing.entity ?? editing.user ?? trans.user_unknown)) }}
            </span>
        </div>
        <div v-else class="flex min-w-0 items-center gap-2 text-xs">
            <span class="shrink-0 text-base-content/70">{{ trans.speaking_as }}</span>
            <button
                ref="speakerButton"
                type="button"
                class="inline-flex min-h-6 min-w-0 max-w-64 cursor-pointer items-center gap-1.5 rounded-full bg-base-200 px-2 py-0.5 font-semibold hover:bg-base-300 disabled:cursor-default pointer-coarse:min-h-8"
                :disabled="busy"
                :aria-expanded="panel === 'speaker'"
                :aria-controls="panel === 'speaker' ? panelId : undefined"
                aria-keyshortcuts="Alt+Shift+S"
                :title="`${trans.speaking_as} · Alt+Shift+S`"
                @click="togglePanel('speaker', $event.currentTarget)"
            >
                <img v-if="currentSpeaker?.avatar" :src="currentSpeaker.avatar" alt="" class="size-4 shrink-0 rounded-full object-cover">
                <i v-else class="fa-solid text-[10px]" :class="kind === 'narrator' ? 'fa-feather-pointed' : 'fa-user'" aria-hidden="true"></i>
                <span class="truncate">{{ speakerName }}</span>
                <i class="fa-solid fa-chevron-up text-[9px] opacity-60" :class="panel === 'speaker' ? 'rotate-180' : ''" aria-hidden="true"></i>
            </button>
        </div>

        <div v-if="privateDraft || editing?.is_whisper" class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 rounded-md bg-warning/10 px-2 py-1 text-xs" role="status">
            <i class="fa-solid fa-lock shrink-0" aria-hidden="true"></i>
            <span class="min-w-0 wrap-anywhere">
                {{ audienceNames && (editing || hasAudience) ? trans.whisper_to_names.replace(':names', () => audienceNames) : (editing ? trans.whisper_toggle : audiencePrompt) }}
            </span>
            <button
                v-if="!editing && (whisperIds.length || !body.trim())"
                type="button"
                class="ml-auto shrink-0 cursor-pointer rounded px-1 text-base-content/70 hover:text-error-content"
                :aria-label="body.trim() ? trans.whisper_clear_recipients : trans.whisper_clear"
                :title="body.trim() ? trans.whisper_clear_recipients : trans.whisper_clear"
                :disabled="busy"
                @click="clearWhispers"
            >
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <div v-if="dateVisible" class="flex flex-wrap items-center gap-2">
            <input
                ref="dateInput"
                v-model="inGameDate"
                type="text"
                maxlength="191"
                class="w-full max-w-xs rounded-lg px-2 py-1 text-xs"
                :placeholder="trans.in_game_date"
                :aria-label="trans.in_game_date"
                :readonly="busy"
            >
            <div v-if="activeKind === 'scene' && locationSearchUrl" class="flex min-w-0 items-center">
                <div v-if="location" class="inline-flex min-w-0 items-center gap-1.5 rounded-full bg-base-200 py-1 pl-1.5 pr-2 text-xs">
                    <img v-if="location.image" :src="location.image" alt="" class="size-4 rounded-full object-cover">
                    <i v-else class="fa-solid fa-location-dot text-primary" aria-hidden="true"></i>
                    <span class="max-w-44 truncate font-medium">{{ location.name }}</span>
                    <button type="button" class="cursor-pointer text-base-content/60 hover:text-error-content" :aria-label="trans.clear_location" :disabled="busy" @click="clearLocation">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
                <input
                    v-else
                    ref="locationInput"
                    v-model="locationQuery"
                    type="search"
                    class="w-60 max-w-full rounded-lg px-2 py-1 text-xs"
                    :placeholder="trans.location_placeholder"
                    :aria-label="trans.location_placeholder"
                    :aria-expanded="panel === 'location'"
                    :readonly="busy"
                    @click="openLocationResults"
                    @input="onLocationSearch"
                    @keydown.enter.prevent="selectFirstLocation"
                >
            </div>
        </div>

        <input
            v-if="activeKind === 'scene'"
            ref="sceneInput"
            v-model="body"
            type="text"
            maxlength="191"
            class="w-full rounded-lg text-sm"
            :placeholder="trans.scene_title"
            :aria-label="trans.scene_title"
            :readonly="busy"
        >
        <ConversationEditor
            v-else
            :key="editing?.id ?? 'draft'"
            ref="editorRef"
            v-model="body"
            :mention-url="mentionUrl"
            :placeholder="placeholder"
            :disabled="busy"
            :enter-for-newline="enterForNewline"
            :is-letter="styleMode === 'letter'"
            :popup-open="Boolean(panel)"
            :slash-popup-id="panel === 'slash' ? panelId : undefined"
            :slash-active-option="panel === 'slash' && slashOptions.length ? `${panelId}-${slashIndex}` : undefined"
            :trans="trans"
            @submit="submitMessage"
            @input-state="onEditorInput"
            @mention-open="closePanel()"
            @typing="onTyping"
        />

        <div v-if="error || nearLimit || editingPrivacyConflict" class="flex flex-wrap justify-between gap-2 text-xs">
            <p v-if="error || editingPrivacyConflict" class="text-error-content" role="alert">{{ error || trans.whisper_edit_unavailable }}</p>
            <span v-if="nearLimit" class="ml-auto" :class="overLimit ? 'font-semibold text-error-content' : 'text-base-content/70'">
                {{ trans.char_limit_warning.replace(':remaining', String(remainingChars)) }}
            </span>
        </div>

        <div class="flex items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1 [&>button]:min-h-8! [&>button]:min-w-8 [&>button]:py-1! pointer-coarse:[&>button]:min-h-10! pointer-coarse:[&>button]:min-w-10">
                <button
                    v-if="canQuickRoll"
                    type="button"
                    class="btn2 btn-xs"
                    :class="panel === 'roll' ? 'btn-primary' : 'btn-ghost'"
                    :title="trans.roll_toggle"
                    :aria-label="trans.roll_toggle"
                    :aria-expanded="panel === 'roll'"
                    :disabled="busy"
                    @click="togglePanel('roll', $event.currentTarget)"
                >
                    <i class="fa-solid fa-dice-d20" aria-hidden="true"></i>
                    <span class="hidden @sm:inline">{{ trans.roll_toggle }}</span>
                </button>
                <button
                    v-if="!editing && activeKind !== 'scene' && (whisperTargets.length || privateDraft)"
                    ref="whisperButton"
                    type="button"
                    class="btn2 btn-xs"
                    :class="privateDraft || panel === 'whisper' ? 'bg-warning/20 text-base-content' : 'btn-ghost'"
                    :title="trans.whisper_toggle"
                    :aria-label="trans.whisper_toggle"
                    :aria-expanded="panel === 'whisper'"
                    :disabled="busy"
                    @click="toggleWhisper($event.currentTarget)"
                >
                    <i class="fa-solid fa-eye-slash" aria-hidden="true"></i>
                    <span class="hidden @sm:inline">{{ trans.whisper_toggle }}</span>
                </button>
                <button
                    v-if="!editing || activeKind !== 'scene'"
                    type="button"
                    class="btn2 btn-xs"
                    :class="panel === 'more' ? 'btn-primary' : 'btn-ghost'"
                    :title="trans.more_options"
                    :aria-label="trans.more_options"
                    :aria-expanded="panel === 'more'"
                    :disabled="busy"
                    @click="togglePanel('more', $event.currentTarget)"
                >
                    <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                </button>
            </div>
            <div class="flex shrink-0 items-center gap-1">
                <button v-if="editing" type="button" class="btn2 btn-sm btn-ghost" :disabled="busy" @click="$emit('cancel')">
                    {{ trans.cancel }}
                </button>
                <button type="submit" class="btn2 btn-sm pointer-coarse:min-h-10 disabled:cursor-not-allowed disabled:opacity-50" :class="privateDraft || editing?.is_whisper ? 'border border-warning bg-warning text-warning-content' : 'btn-primary'"
                    :title="enterForNewline ? trans.keyboard_hint_letter : trans.keyboard_hint" :aria-label="submitLabel" :disabled="!canSubmit">
                    <i v-if="busy" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <i v-else-if="!editing" class="fa-solid" :class="inlineRoll ? 'fa-dice-d20' : (privateDraft ? 'fa-lock' : 'fa-paper-plane')" aria-hidden="true"></i>
                    <span :class="{ 'sr-only @xs:not-sr-only': !editing }">{{ submitLabel }}</span>
                </button>
            </div>
        </div>

        <Teleport :to="popupTarget">
            <div
                v-if="panel"
                :id="panelId"
                ref="popup"
                class="conversation-composer-popup fixed z-[1201] overflow-y-auto overscroll-contain rounded-lg border border-base-300 bg-base-100 p-2 text-xs text-base-content shadow-xl"
                :style="popupStyle"
                :role="panel === 'slash' ? 'listbox' : 'group'"
                :aria-label="panelLabel"
            >
                <template v-if="panel === 'speaker'">
                    <input
                        ref="speakerSearch"
                        v-model="speakerQuery"
                        type="search"
                        class="mb-1 w-full rounded-md px-2 py-1.5 text-xs"
                        :placeholder="trans.search_speakers"
                        :aria-label="trans.search_speakers"
                    >
                    <button
                        v-for="option in speakerOptions"
                        :key="option.key"
                        type="button"
                        class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left hover:bg-base-200 focus-visible:bg-base-200"
                        :aria-pressed="option.selected"
                        data-panel-item
                        @click="chooseSpeaker(option)"
                    >
                        <img v-if="option.avatar" :src="option.avatar" alt="" class="size-5 shrink-0 rounded-full object-cover">
                        <i v-else class="fa-solid w-5 shrink-0 text-center text-base-content/65" :class="option.icon" aria-hidden="true"></i>
                        <span class="grow truncate">{{ option.name }}</span>
                        <i v-if="option.recent" class="fa-solid fa-clock text-base-content/50" :title="trans.recent_speakers" :aria-label="trans.recent_speakers"></i>
                        <i v-if="option.selected" class="fa-solid fa-check text-primary" aria-hidden="true"></i>
                    </button>
                    <p v-if="!speakerOptions.length" class="p-2 text-base-content/70">{{ trans.no_results }}</p>
                </template>

                <template v-else-if="panel === 'roll'">
                    <div class="mb-2 flex flex-wrap gap-1">
                        <button v-for="preset in rollPresets" :key="preset.formula" type="button" class="btn2 btn-xs btn-ghost border border-base-300" @click="applyRollPreset(preset.formula)">
                            {{ preset.label }}
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            ref="rollFormulaInput"
                            v-model="rollFormula"
                            type="text"
                            maxlength="120"
                            class="min-w-0 flex-1 basis-32 rounded-md px-2 py-1.5 text-xs"
                            :placeholder="trans.roll_formula_placeholder"
                            :aria-label="trans.roll_formula_placeholder"
                            :readonly="busy"
                            @keydown.enter.prevent="submitQuickRoll"
                        >
                        <input
                            v-model="rollLabel"
                            type="text"
                            maxlength="120"
                            class="min-w-0 flex-1 basis-32 rounded-md px-2 py-1.5 text-xs"
                            :placeholder="trans.roll_label_placeholder"
                            :aria-label="trans.roll_label_placeholder"
                            :readonly="busy"
                            @keydown.enter.prevent="submitQuickRoll"
                        >
                        <button type="button" class="btn2 btn-xs disabled:cursor-not-allowed disabled:opacity-50" :class="privateDraft ? 'bg-warning text-warning-content' : 'btn-primary'" :disabled="!canTriggerQuickRoll" @click="submitQuickRoll">
                            <i class="fa-solid" :class="privateDraft ? 'fa-lock' : 'fa-dice-d20'" aria-hidden="true"></i>
                            {{ privateDraft ? trans.roll_private : trans.roll_submit }}
                        </button>
                    </div>
                    <div v-if="privateDraft" class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 rounded-md bg-warning/10 px-2 py-1 text-xs" role="status">
                        <i class="fa-solid fa-lock shrink-0" aria-hidden="true"></i>
                        <span class="min-w-0 wrap-anywhere">
                            {{ audienceNames && hasAudience ? trans.whisper_to_names.replace(':names', () => audienceNames) : audiencePrompt }}
                        </span>
                        <button v-if="!hasAudience && whisperTargets.length" type="button" class="cursor-pointer text-link underline" @click="startWhisper()">{{ trans.whisper_to }}</button>
                        <button
                            v-if="whisperIds.length || !body.trim()"
                            type="button"
                            class="ml-auto shrink-0 cursor-pointer rounded px-1 text-base-content/70 hover:text-error-content"
                            :aria-label="body.trim() ? trans.whisper_clear_recipients : trans.whisper_clear"
                            :title="body.trim() ? trans.whisper_clear_recipients : trans.whisper_clear"
                            :disabled="busy"
                            @click="clearWhispers"
                        >
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </div>
                </template>

                <template v-else-if="panel === 'whisper'">
                    <p class="mb-2 font-semibold">{{ trans.whisper_to }}</p>
                    <div v-if="whisperTargets.length" class="flex flex-wrap gap-1.5">
                        <button
                            v-if="adminTargetIds.length"
                            type="button"
                            class="inline-flex cursor-pointer items-center gap-1 rounded-full border px-2 py-1 font-medium"
                            :class="recipientClass(allAdminsSelected)"
                            :aria-pressed="allAdminsSelected"
                            :disabled="busy"
                            data-panel-item
                            @click="toggleAdminPreset"
                        >
                            <i class="fa-solid fa-shield-halved text-[10px]" aria-hidden="true"></i>
                            {{ trans.whisper_gm_preset }}
                        </button>
                        <button
                            v-for="target in whisperTargets"
                            :key="target.id"
                            type="button"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border py-1 pl-1 pr-2 font-medium"
                            :class="recipientClass(whisperIds.includes(target.id))"
                            :aria-pressed="whisperIds.includes(target.id)"
                            :disabled="busy"
                            data-panel-item
                            @click="toggleWhisperTarget(target.id)"
                        >
                            <img v-if="target.avatar" :src="target.avatar" alt="" class="size-4 rounded-full object-cover">
                            <span v-else class="flex size-4 items-center justify-center rounded-full bg-base-300 text-[9px] font-semibold uppercase" aria-hidden="true">{{ target.name.slice(0, 1) }}</span>
                            <span class="max-w-48 truncate">{{ target.name }}</span>
                            <i v-if="whisperIds.includes(target.id)" class="fa-solid fa-check text-[9px]" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p v-else tabindex="-1" data-panel-item class="text-base-content/70">{{ trans.whisper_no_recipients }}</p>
                    <button type="button" class="btn2 btn-xs btn-ghost mt-2" @click="closePanel(true)">{{ trans.close || trans.cancel }}</button>
                </template>

                <template v-else-if="panel === 'more'">
                    <button v-if="!editing" type="button" class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left hover:bg-base-200 disabled:opacity-50" :disabled="(kind !== 'scene' && privateDraft) || busy" data-panel-item @click="toggleScene">
                        <i class="fa-solid fa-clapperboard w-4" aria-hidden="true"></i>
                        {{ kind === 'scene' ? trans.exit_scene : trans.scene_break }}
                    </button>
                    <button v-if="activeKind !== 'scene'" type="button" class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left hover:bg-base-200" :disabled="busy" data-panel-item @click="toggleDateInput">
                        <i class="fa-solid fa-calendar-day w-4" aria-hidden="true"></i>{{ dateVisible ? trans.clear_date : trans.date_toggle }}
                    </button>
                </template>

                <template v-else-if="panel === 'slash'">
                    <div
                        v-for="(option, index) in slashOptions"
                        :id="`${panelId}-${index}`"
                        :key="option.key"
                        role="option"
                        :aria-selected="index === slashIndex"
                        class="flex cursor-pointer select-none items-center gap-2 rounded-md px-2 py-1.5"
                        :class="index === slashIndex ? 'bg-base-200' : ''"
                        @pointermove="slashIndex = index"
                        @mousedown.prevent
                        @click="runSlash(option.key)"
                    >
                        <i class="fa-solid w-4 shrink-0 text-center text-base-content/65" :class="option.icon" aria-hidden="true"></i>
                        <span class="grow font-medium">{{ option.label }}</span>
                        <span class="font-mono text-base-content/65">/{{ option.key }}</span>
                    </div>
                </template>

                <template v-else-if="panel === 'location'">
                    <button
                        v-for="item in locationResults"
                        :key="item.entity_id ?? item.id"
                        type="button"
                        class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left hover:bg-base-200"
                        data-panel-item
                        @click="selectLocation(item)"
                    >
                        <img v-if="item.image" :src="item.image" alt="" class="size-5 rounded-full object-cover">
                        <span class="grow truncate font-medium">{{ item.name }}</span>
                    </button>
                    <p v-if="!locationResults.length" class="px-2 py-1 text-base-content/70">{{ locationSearching ? trans.loading : trans.no_results }}</p>
                </template>
            </div>
        </Teleport>
    </form>
</template>

<script setup>
import { autoUpdate } from '@floating-ui/dom'
import { computed, nextTick, onMounted, onUnmounted, ref, shallowRef, useId, watch } from 'vue'
import ConversationEditor from './ConversationEditor.vue'
import { canSendToAudience, commandAtStart, hasWhisperAudience, popupPosition } from './composer.js'

const rollPresets = [
    { label: 'd20', formula: '1d20' },
    { label: '2d20 Adv', formula: '2d20kh1' },
    { label: '2d20 Dis', formula: '2d20kl1' },
    { label: 'd100', formula: '1d100' },
    { label: 'd12', formula: '1d12' },
    { label: 'd10', formula: '1d10' },
    { label: 'd8', formula: '1d8' },
    { label: 'd6', formula: '1d6' },
    { label: 'd4', formula: '1d4' },
]

const props = defineProps({
    speakers: Array,
    whisperTargets: { type: Array, default: () => [] },
    mentionUrl: String,
    locationSearchUrl: String,
    styleMode: { type: String, default: 'chat' },
    storageKey: { type: String, default: 'conversation' },
    memberMode: Boolean,
    maxLength: { type: Number, default: 4000 },
    editing: Object,
    busy: Boolean,
    blocked: Boolean,
    error: String,
    trans: { type: Object, required: true },
})
const emit = defineEmits(['submit', 'cancel', 'typing', 'roll'])
const body = defineModel({ type: String, required: true })
const speaker = defineModel('speaker', { type: Number })
const kind = defineModel('kind', { type: String, default: 'message' })
const inGameDate = defineModel('inGameDate', { type: String, default: '' })
const location = defineModel('location', { type: Object, default: null })
const whisperIds = defineModel('whisperIds', { type: Array, default: () => [] })
const whisperPending = defineModel('whisperPending', { type: Boolean, default: false })

const surface = ref(null)
const popupTarget = computed(() => surface.value?.closest('dialog[open]') ?? 'body')
const editorRef = ref(null)
const sceneInput = ref(null)
const dateInput = ref(null)
const speakerButton = ref(null)
const speakerSearch = ref(null)
const whisperButton = ref(null)
const rollFormulaInput = ref(null)
const locationInput = ref(null)
const popup = ref(null)
const panel = ref(null)
const panelAnchor = shallowRef(null)
const panelId = `conversation-composer-${useId()}`
const popupStyle = ref({ visibility: 'hidden' })
const showDateInput = ref(null)
const speakerQuery = ref('')
const slashQuery = ref('')
const slashIndex = ref(0)
const rollFormula = ref('1d20')
const rollLabel = ref('')
const locationQuery = ref('')
const locationResults = ref([])
const locationSearching = ref(false)
const recentSpeakers = ref([])
let locationSearchTimer
let locationSearchVersion = 0
let beforeScene = null
// Set during editor input, before model props have propagated back from the parent.
let privateInput = false

const mobile = window.matchMedia('(width < 48rem), (pointer: coarse)')
const useEnterForNewline = ref(mobile.matches)
const activeKind = computed(() => props.editing?.kind ?? kind.value)
const dateVisible = computed(() => activeKind.value === 'scene' || (showDateInput.value ?? Boolean(inGameDate.value)))
const enterForNewline = computed(() => useEnterForNewline.value || props.styleMode === 'letter')
const currentSpeaker = computed(() => kind.value === 'message' ? props.speakers?.find(option => option.id === speaker.value) : null)
const speakerName = computed(() => kind.value === 'narrator' ? props.trans.narrator : (currentSpeaker.value?.name ?? (props.memberMode ? props.trans.as_self : props.trans.speaking_as)))
const speakerOptions = computed(() => {
    const options = [{ key: 'narrator', name: props.trans.narrator, icon: 'fa-feather-pointed', selected: kind.value === 'narrator' }]
    if (props.memberMode) options.push({ key: 'self', name: props.trans.as_self, icon: 'fa-user', selected: kind.value === 'message' && speaker.value == null })
    const recent = recentSpeakers.value
    const rank = id => recent.includes(id) ? recent.indexOf(id) : recent.length
    const characters = [...(props.speakers ?? [])].sort((a, b) => rank(a.id) - rank(b.id))
    options.push(...characters.map(option => ({
        ...option,
        key: `character-${option.id}`,
        icon: 'fa-user',
        recent: recent.includes(option.id),
        selected: option.id === currentSpeaker.value?.id,
    })))
    const query = speakerQuery.value.trim().toLocaleLowerCase()
    return options.filter(option => !query || option.name?.toLocaleLowerCase().includes(query))
})

const bodyCommand = computed(() => commandAtStart(body.value))
const quickCommand = computed(() => commandAtStart(rollFormula.value))
const hasAudience = computed(() => hasWhisperAudience(whisperIds.value, props.whisperTargets))
const privateDraft = computed(() => !props.editing && (whisperPending.value || whisperIds.value.length > 0 || bodyCommand.value?.private || quickCommand.value?.private))
const editingPrivacyConflict = computed(() => Boolean(props.editing && !props.editing.is_whisper && bodyCommand.value?.private))
const adminTargetIds = computed(() => props.whisperTargets.filter(target => target.is_admin).map(target => target.id))
const allAdminsSelected = computed(() => adminTargetIds.value.length > 0 && adminTargetIds.value.every(id => whisperIds.value.includes(id)))
const audienceNames = computed(() => (props.editing
    ? props.editing.whisper_recipients ?? []
    : props.whisperTargets.filter(target => whisperIds.value.includes(target.id))
).map(target => target.name).join(', '))
const audiencePrompt = computed(() => props.whisperTargets.length ? props.trans.whisper_select_recipients : props.trans.whisper_no_recipients)
const inlineRoll = computed(() => !props.editing && bodyCommand.value?.type === 'roll')
const placeholder = computed(() => {
    if (privateDraft.value || props.editing?.is_whisper) return props.trans.placeholder_whisper || props.trans.message
    if (props.styleMode === 'letter') return props.trans.placeholder_letter || props.trans.message
    if (activeKind.value === 'narrator') return props.trans.placeholder_narrator || props.trans.message
    const character = props.editing?.entity ?? currentSpeaker.value?.name
    if (character) return (props.trans.placeholder_character || props.trans.message).replace(':name', () => character)
    return props.trans.message
})
const submitLabel = computed(() => {
    if (props.editing) return props.busy ? props.trans.saving : props.trans.save
    if (inlineRoll.value) return privateDraft.value ? props.trans.roll_private : props.trans.roll_submit
    if (privateDraft.value) return props.trans.send_whisper
    return props.busy ? props.trans.sending : props.trans.send
})
const remainingChars = computed(() => props.maxLength - (body.value?.length ?? 0))
const nearLimit = computed(() => (body.value?.length ?? 0) > Math.floor(props.maxLength * 0.85))
const overLimit = computed(() => remainingChars.value < 0)
const canQuickRoll = computed(() => !props.editing && activeKind.value !== 'scene')
const audienceAllowsSend = computed(() => maySendToAudience(privateDraft.value))
const hasValidQuickFormula = computed(() => Boolean(rollFormula.value.trim())
    && !(quickCommand.value && (quickCommand.value.type !== 'roll' || !quickCommand.value.remainder)))
const canQuickSubmit = computed(() => !props.busy && !props.blocked && canQuickRoll.value && hasValidQuickFormula.value
    && audienceAllowsSend.value)
const canTriggerQuickRoll = computed(() => !props.busy && !props.blocked && canQuickRoll.value && hasValidQuickFormula.value
    && (audienceAllowsSend.value || (privateDraft.value && !hasAudience.value && props.whisperTargets.length > 0)))
const canSubmit = computed(() => !props.busy && !props.blocked && !overLimit.value && !editingPrivacyConflict.value && Boolean(body.value?.trim())
    && audienceAllowsSend.value
    && (!inlineRoll.value || (canQuickRoll.value && Boolean(bodyCommand.value.remainder))))
const slashOptions = computed(() => {
    if (props.editing || activeKind.value === 'scene') return []
    return [
        { key: 'roll', label: props.trans.roll_toggle, icon: 'fa-dice-d20', available: true },
        { key: 'whisper', label: props.trans.whisper_toggle, icon: 'fa-eye-slash', available: true },
        { key: 'me', label: props.trans.toolbar_action, icon: 'fa-person-walking', available: true },
        { key: 'scene', label: props.trans.scene_break, icon: 'fa-clapperboard', available: !privateDraft.value },
        { key: 'narrator', label: props.trans.narrator, icon: 'fa-feather-pointed', available: true },
    ].filter(option => option.available && option.key.startsWith(slashQuery.value))
})
const panelLabel = computed(() => ({
    more: props.trans.more_options,
    location: props.trans.location_placeholder,
    roll: props.trans.roll_toggle,
    slash: props.trans.slash_commands,
    speaker: props.trans.speaking_as,
    whisper: props.trans.whisper_to,
})[panel.value])

watch([panel, panelAnchor], ([name, anchor], _, onCleanup) => {
    if (!name || !anchor || !popup.value) return
    const element = popup.value
    const update = () => {
        if (!anchor.isConnected) return closePanel()
        const viewport = window.visualViewport
        popupStyle.value = popupPosition(anchor.getBoundingClientRect(), {
            width: viewport?.width ?? document.documentElement.clientWidth,
            height: viewport?.height ?? document.documentElement.clientHeight,
            left: viewport?.offsetLeft ?? 0,
            top: viewport?.offsetTop ?? 0,
        }, name === 'roll' || name === 'whisper' ? 352 : name === 'more' ? 192 : 256)
    }
    const cleanup = autoUpdate(anchor, element, update)
    window.visualViewport?.addEventListener('resize', update)
    window.visualViewport?.addEventListener('scroll', update)
    onCleanup(() => {
        cleanup()
        window.visualViewport?.removeEventListener('resize', update)
        window.visualViewport?.removeEventListener('scroll', update)
    })
}, { flush: 'post' })

watch(() => props.editing?.id, () => {
    closePanel()
    showDateInput.value = null
    resetLocationSearch()
})
watch(body, value => {
    privateInput = Boolean(commandAtStart(value)?.private)
})
watch(quickCommand, command => {
    if (command?.private && !hasAudience.value) whisperPending.value = true
})
watch(() => props.busy, busy => {
    if (busy) closePanel()
})
watch(activeKind, (next, previous) => {
    if (next !== previous && panel.value === 'location') closePanel()
    if (next !== 'scene') resetLocationSearch()
})
watch(() => props.storageKey, key => {
    try {
        const saved = JSON.parse(localStorage.getItem(`${key}:recent-speakers`) || '[]')
        recentSpeakers.value = Array.isArray(saved) ? saved.filter(Number.isInteger).slice(0, 5) : []
    } catch {
        recentSpeakers.value = []
    }
}, { immediate: true })

function positionPanel(name, anchor = surface.value, focusField = true) {
    if (!anchor || props.busy) return
    if (panel.value !== name || panelAnchor.value !== anchor) popupStyle.value = { visibility: 'hidden' }
    panel.value = name
    panelAnchor.value = anchor
    if (name === 'speaker') speakerQuery.value = ''
    if (focusField) nextTick(() => {
        if (panel.value !== name) return
        const focusTarget = name === 'speaker' ? speakerSearch.value : name === 'roll'
            ? rollFormulaInput.value : popup.value?.querySelector('[data-panel-item]:not(:disabled)')
        focusTarget?.focus({ preventScroll: true })
    })
}

function togglePanel(name, anchor) {
    if (panel.value === name) closePanel(true)
    else positionPanel(name, anchor)
}

function closePanel(restoreFocus = false) {
    if (panel.value === 'whisper' && !whisperIds.value.length && !body.value?.trim() && !bodyCommand.value?.private && !quickCommand.value?.private) {
        whisperPending.value = false
    }
    const anchor = panelAnchor.value
    panel.value = null
    panelAnchor.value = null
    if (restoreFocus) {
        if (anchor && anchor !== surface.value && anchor.isConnected) anchor.focus({ preventScroll: true })
        else focusActiveInput()
    }
}

function focusActiveInput() {
    nextTick(() => {
        if (activeKind.value === 'scene') sceneInput.value?.focus({ preventScroll: !props.editing })
        else editorRef.value?.focus({ atEnd: Boolean(props.editing) })
    })
}

function onPointerDown(event) {
    if (!panel.value || popup.value?.contains(event.target)) return
    if (panelAnchor.value !== surface.value && panelAnchor.value?.contains(event.target)) return
    if (panel.value === 'slash' && editorRef.value?.contains(event.target)) return
    closePanel()
}

function onFocusIn(event) {
    if (!panel.value || popup.value?.contains(event.target) || panelAnchor.value === event.target) return
    if (editorRef.value?.contains(event.target) && (panel.value === 'slash' || panel.value === 'whisper')) return
    closePanel()
}

function onEscape(event) {
    if (!props.editing || props.busy || event.isComposing || event.defaultPrevented || panel.value) return
    event.preventDefault()
    event.stopPropagation()
    emit('cancel')
}

function onKeyDown(event) {
    const inComposer = surface.value?.contains(event.target) || popup.value?.contains(event.target)
    if (!inComposer || event.isComposing) return
    if (event.key === 'Escape' && panel.value) {
        event.preventDefault()
        event.stopPropagation()
        closePanel(true)
        return
    }
    if (event.code === 'KeyS' && event.altKey && event.shiftKey && !event.metaKey && !event.ctrlKey && speakerButton.value && !props.busy) {
        event.preventDefault()
        if (!event.repeat) togglePanel('speaker', speakerButton.value)
        return
    }
    if (panel.value === 'slash' && slashOptions.value.length && !event.ctrlKey && !event.metaKey && !event.altKey && !event.shiftKey) {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault()
            const step = event.key === 'ArrowDown' ? 1 : -1
            slashIndex.value = (slashIndex.value + step + slashOptions.value.length) % slashOptions.value.length
            document.getElementById(`${panelId}-${slashIndex.value}`)?.scrollIntoView({ block: 'nearest' })
        } else if (event.key === 'Enter' || event.key === 'Tab') {
            event.preventDefault()
            event.stopPropagation()
            if (!event.repeat) runSlash(slashOptions.value[slashIndex.value]?.key)
        }
        return
    }
    if (!['speaker', 'location', 'more'].includes(panel.value)) return
    if (event.key === 'Enter' && event.target === speakerSearch.value) {
        event.preventDefault()
        if (!event.repeat) popup.value?.querySelector('[data-panel-item]')?.click()
    } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        const options = [...(popup.value?.querySelectorAll('[data-panel-item]:not(:disabled)') ?? [])]
        if (!options.length) return
        event.preventDefault()
        const index = options.indexOf(event.target)
        const next = event.key === 'ArrowDown' ? (index + 1) % options.length : (index < 0 ? options.length - 1 : (index - 1 + options.length) % options.length)
        options[next].focus()
    }
}

function onEditorInput({ token, command }) {
    privateInput = Boolean(command?.private)
    if (props.editing || props.busy) return
    if (command?.private && (command.type === 'roll' || command.hasSeparator || command.remainder)) {
        if (command.type === 'whisper' || !hasAudience.value) {
            if (panel.value !== 'whisper' && (!whisperPending.value || command.type === 'whisper')) startWhisper(undefined, false)
            else if (!hasAudience.value) whisperPending.value = true
        }
        if (command.type === 'whisper') {
            nextTick(() => editorRef.value?.stripWhisperCommand())
            return
        }
    }
    if (token !== null) {
        slashQuery.value = token
        slashIndex.value = 0
        if (slashOptions.value.length) {
            positionPanel('slash', surface.value, false)
            return
        }
    }
    if (panel.value === 'slash') closePanel()
}

function onTyping() {
    if (!privateInput && !privateDraft.value && !props.editing) emit('typing')
}

function runSlash(key) {
    if (!key || !slashOptions.value.some(option => option.key === key)) return
    // Check before removing the command text or replacing an open private panel.
    if (key === 'scene' && (privateInput || privateDraft.value)) return
    closePanel()
    if (key === 'me') {
        editorRef.value?.replaceSlash('/me ')
        return
    }
    if (key === 'whisper') startWhisper(undefined, false)
    editorRef.value?.replaceSlash('')
    if (key === 'roll') openRoll()
    if (key === 'narrator') chooseSpeaker({ key: 'narrator' })
    if (key === 'scene') openScene()
}

function chooseSpeaker(option) {
    if (props.busy || props.editing || activeKind.value === 'scene') return
    closePanel()
    if (option.key === 'narrator') {
        kind.value = 'narrator'
    } else if (option.key === 'self') {
        if (!props.memberMode) return
        speaker.value = null
        kind.value = 'message'
    } else {
        speaker.value = option.id
        kind.value = 'message'
        recentSpeakers.value = [option.id, ...recentSpeakers.value.filter(id => id !== option.id)].slice(0, 5)
        try { localStorage.setItem(`${props.storageKey}:recent-speakers`, JSON.stringify(recentSpeakers.value)) } catch {}
    }
    focusActiveInput()
}

function openScene() {
    if (props.busy || props.editing || privateInput || privateDraft.value) return
    if (kind.value !== 'scene') beforeScene = kind.value
    kind.value = 'scene'
    closePanel()
    focusActiveInput()
}

function toggleScene() {
    if (kind.value !== 'scene') return openScene()
    if (props.busy || props.editing) return
    const canSpeak = props.memberMode || props.speakers?.some(option => option.id === speaker.value)
    kind.value = beforeScene ?? (canSpeak ? 'message' : 'narrator')
    beforeScene = null
    closePanel()
    focusActiveInput()
}

function toggleDateInput() {
    closePanel()
    showDateInput.value = !dateVisible.value
    if (showDateInput.value) nextTick(() => dateInput.value?.focus({ preventScroll: true }))
    else {
        inGameDate.value = ''
        focusActiveInput()
    }
}

function startWhisper(anchor, focusField = true) {
    if (props.editing || activeKind.value === 'scene' || props.busy) return
    whisperPending.value = !hasAudience.value
    positionPanel('whisper', anchor ?? whisperButton.value ?? surface.value, focusField)
}

function toggleWhisper(anchor) {
    if (panel.value === 'whisper') closePanel(true)
    else startWhisper(anchor)
}

function recipientClass(selected) {
    return selected ? 'border-warning bg-warning/20' : 'border-base-300 bg-base-100 hover:bg-base-200'
}

function setRecipients(ids) {
    const available = new Set(props.whisperTargets.map(target => target.id))
    const next = [...new Set(ids)].filter(id => available.has(id))
    whisperPending.value = next.length === 0
    whisperIds.value = next
}

function toggleWhisperTarget(userId) {
    setRecipients(whisperIds.value.includes(userId) ? whisperIds.value.filter(id => id !== userId) : [...whisperIds.value, userId])
}

function toggleAdminPreset() {
    setRecipients(allAdminsSelected.value ? whisperIds.value.filter(id => !adminTargetIds.value.includes(id)) : [...whisperIds.value, ...adminTargetIds.value])
}

function clearWhispers() {
    const keepPrivate = Boolean(body.value?.trim())
    if (!keepPrivate) {
        rollFormula.value = '1d20'
        rollLabel.value = ''
    }
    // Clearing recipients is not permission to publish text that was written privately.
    whisperPending.value = keepPrivate
    whisperIds.value = []
    closePanel()
    focusActiveInput()
}

function openRoll(payload = {}) {
    if (!canQuickRoll.value || props.busy) return
    rollFormula.value = payload.formula || '1d20'
    rollLabel.value = payload.label || ''
    if (commandAtStart(rollFormula.value)?.private && !hasAudience.value) whisperPending.value = true
    positionPanel('roll')
}

function applyRollPreset(formula) {
    rollFormula.value = formula
    nextTick(() => rollFormulaInput.value?.focus({ preventScroll: true }))
}

function maySendToAudience(isPrivate) {
    return canSendToAudience({
        isPrivate,
        pending: !props.editing && whisperPending.value,
        hasAudience: hasAudience.value,
        scene: activeKind.value === 'scene',
    })
}

function dispatchRoll(formula, label, fromDraft, requiresAudience) {
    if (!canQuickRoll.value || props.busy || props.blocked || !formula
        || !maySendToAudience(requiresAudience || privateDraft.value || privateInput || commandAtStart(formula)?.private)) return
    emit('roll', { formula, label, whisper_user_ids: [...whisperIds.value], ...(fromDraft ? { fromDraft: true } : {}) })
    closePanel()
}

function submitQuickRoll(event) {
    if (event?.isComposing || event?.repeat || !canTriggerQuickRoll.value) return
    if (privateDraft.value && !hasAudience.value) {
        startWhisper()
        return
    }
    dispatchRoll(quickCommand.value?.remainder ?? rollFormula.value.trim(), rollLabel.value.trim(), false, Boolean(quickCommand.value?.private))
}

function submitMessage() {
    if (props.busy || props.blocked) return
    const command = bodyCommand.value
    if (!props.editing && activeKind.value !== 'scene' && command?.private && (!hasAudience.value || command.type === 'whisper')) {
        startWhisper()
        if (command.type === 'whisper') editorRef.value?.stripWhisperCommand()
        return
    }
    if (!canSubmit.value || (!props.editing && !maySendToAudience(privateInput))) return
    if (inlineRoll.value) {
        dispatchRoll(command.remainder, '', true, command.private)
        return
    }
    closePanel()
    emit('submit')
}

function openLocationResults() {
    if (locationQuery.value.trim().length >= 2 && locationInput.value) positionPanel('location', locationInput.value, false)
}

function selectFirstLocation(event) {
    if (!event.isComposing && panel.value === 'location' && locationResults.value.length) selectLocation(locationResults.value[0])
}

function resetLocationSearch() {
    clearTimeout(locationSearchTimer)
    locationSearchVersion++
    locationQuery.value = ''
    locationResults.value = []
    locationSearching.value = false
}

function onLocationSearch() {
    clearTimeout(locationSearchTimer)
    const version = ++locationSearchVersion
    const q = locationQuery.value.trim()
    locationResults.value = []
    locationSearching.value = q.length >= 2
    if (!locationSearching.value) {
        if (panel.value === 'location') closePanel()
        return
    }
    openLocationResults()
    locationSearchTimer = setTimeout(async () => {
        try {
            const { data } = await window.axios.get(props.locationSearchUrl, { params: { q, entity: 1 } })
            if (version === locationSearchVersion) locationResults.value = Array.isArray(data) ? data : (data.data ?? [])
        } catch {
            if (version === locationSearchVersion) locationResults.value = []
        } finally {
            if (version === locationSearchVersion) locationSearching.value = false
        }
    }, 200)
}

function selectLocation(item) {
    if (props.busy) return
    location.value = { id: item.entity_id ?? item.id, name: item.name, image: item.image ?? null, url: item.url ?? null }
    resetLocationSearch()
    closePanel()
    focusActiveInput()
}

function clearLocation() {
    location.value = null
    nextTick(() => locationInput.value?.focus({ preventScroll: true }))
}

function updateKeyboardMode(event) {
    useEnterForNewline.value = event.matches
}

onMounted(() => {
    mobile.addEventListener('change', updateKeyboardMode)
    document.addEventListener('pointerdown', onPointerDown, true)
    document.addEventListener('keydown', onKeyDown, true)
    document.addEventListener('focusin', onFocusIn)
})
onUnmounted(() => {
    mobile.removeEventListener('change', updateKeyboardMode)
    document.removeEventListener('pointerdown', onPointerDown, true)
    document.removeEventListener('keydown', onKeyDown, true)
    document.removeEventListener('focusin', onFocusIn)
    resetLocationSearch()
})

defineExpose({ focus: focusActiveInput, openScene, openRoll })
</script>
