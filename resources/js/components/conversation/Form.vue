<template>
    <form class="flex min-w-0 flex-col gap-3 rounded-lg bg-base-100 px-4 py-4 sm:px-6" @submit.prevent="$emit('submit')">
        <div v-if="editing" class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
            <i class="fa-solid fa-pen text-base-content/75" aria-hidden="true"></i>
            <strong>{{ trans.editing }}</strong>
            <span class="wrap-anywhere text-base-content/75">
                {{ editing.kind === 'narrator' ? trans.narrator : (editing.kind === 'scene' ? trans.scene_break : (editing.entity ?? editing.user ?? trans.user_unknown)) }}
            </span>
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

        <div v-if="activeKind === 'scene' || showDateInput" class="flex flex-wrap items-center gap-2">
            <input
                ref="dateInput"
                v-model="inGameDate"
                type="text"
                maxlength="191"
                class="w-full max-w-xs rounded-lg text-xs"
                :placeholder="trans.in_game_date"
                :readonly="busy"
            >

            <div v-if="activeKind === 'scene' && locationSearchUrl" class="relative flex min-w-0 flex-wrap items-center gap-2">
                <div
                    v-if="location"
                    class="inline-flex items-center gap-1.5 rounded-full border border-base-300 bg-base-100 py-1 pl-1.5 pr-2 text-xs"
                >
                    <img v-if="location.image" :src="location.image" alt="" class="h-4 w-4 rounded-full object-cover">
                    <i v-else class="fa-solid fa-location-dot text-[11px] text-primary" aria-hidden="true"></i>
                    <span class="max-w-44 truncate font-medium">{{ location.name }}</span>
                    <button
                        type="button"
                        class="text-base-content/60 hover:text-error"
                        :aria-label="trans.clear_location"
                        :disabled="busy"
                        @click="clearLocation"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
                <div v-else class="relative w-60 max-w-full">
                    <input
                        v-model="locationQuery"
                        type="search"
                        class="w-full rounded-lg text-xs"
                        :placeholder="trans.location_placeholder"
                        :readonly="busy"
                        @input="onLocationSearch"
                    >
                    <div
                        v-if="locationResults.length || (locationQuery.trim().length >= 2 && !locationSearching)"
                        class="absolute left-0 top-full z-30 mt-1 max-h-48 w-full overflow-y-auto rounded-lg border border-base-300 bg-base-100 p-1 shadow-lg"
                    >
                        <button
                            v-for="item in locationResults"
                            :key="item.entity_id ?? item.id"
                            type="button"
                            class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-xs hover:bg-base-200"
                            @click="selectLocation(item)"
                        >
                            <img v-if="item.image" :src="item.image" alt="" class="h-5 w-5 rounded-full object-cover">
                            <span class="grow truncate font-medium">{{ item.name }}</span>
                        </button>
                        <p v-if="!locationResults.length" class="px-2 py-1.5 text-xs text-base-content/60">{{ trans.no_results }}</p>
                    </div>
                </div>
            </div>
        </div>

        <label for="conversation-message" class="sr-only">{{ trans.message }}</label>
        <input
            v-if="activeKind === 'scene'"
            id="conversation-message"
            ref="sceneInput"
            v-model="body"
            type="text"
            maxlength="191"
            class="w-full rounded-lg text-sm"
            :placeholder="trans.scene_title"
            :readonly="busy"
        >
        <ConversationEditor
            v-else
            ref="editorRef"
            v-model="body"
            :mention-url="mentionUrl"
            :placeholder="trans.message"
            :disabled="busy"
            :enter-for-newline="enterForNewline"
            :is-letter="styleMode === 'letter'"
            :trans="trans"
            @submit="onEditorSubmit"
            @typing="$emit('typing')"
        />

        <div v-if="error || nearLimit" class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <p v-if="error" class="text-sm text-error-content" role="alert">{{ error }}</p>
            <span v-else></span>
            <span
                v-if="nearLimit"
                :class="overLimit ? 'font-semibold text-error-content' : 'text-base-content/70'"
            >
                {{ (trans.char_limit_warning || ':remaining characters remaining').replace(':remaining', String(remainingChars)) }}
            </span>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1">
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
                    v-if="activeKind !== 'scene'"
                    type="button"
                    class="btn2 btn-xs"
                    :class="showDateInput ? 'btn-primary' : 'btn-ghost'"
                    :title="trans.in_game_date"
                    :aria-pressed="showDateInput"
                    :disabled="busy"
                    @click="toggleDateInput"
                >
                    <i class="fa-solid fa-calendar-day" aria-hidden="true"></i>
                    <span class="hidden sm:inline">{{ trans.date_toggle }}</span>
                </button>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <p v-if="keyboardHintText" id="conversation-keyboard-hint" class="text-xs text-base-content/75">
                    {{ keyboardHintText }}
                </p>
                <button v-if="editing" type="button" class="btn2 btn-sm btn-default" :disabled="busy" @click="$emit('cancel')">
                    {{ trans.cancel }}
                </button>
                <button type="submit" class="btn2 btn-sm btn-primary" :disabled="blocked || overLimit || !body.trim()">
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
import ConversationEditor from './ConversationEditor.vue'

const props = defineProps({
    speakers: Array,
    mentionUrl: String,
    locationSearchUrl: String,
    styleMode: {
        type: String,
        default: 'chat',
    },
    maxLength: {
        type: Number,
        default: 4000,
    },
    editing: Object,
    busy: Boolean,
    blocked: Boolean,
    error: String,
    trans: Object,
})
const emit = defineEmits(['submit', 'cancel', 'typing'])
const body = defineModel({ type: String, required: true })
const speaker = defineModel('speaker', { type: Number })
const kind = defineModel('kind', { type: String, default: 'message' })
const inGameDate = defineModel('inGameDate', { type: String, default: '' })
const location = defineModel('location', { type: Object, default: null })

const editorRef = ref(null)
const sceneInput = ref(null)
const dateInput = ref(null)
const showDateInput = ref(false)
const locationQuery = ref('')
const locationResults = ref([])
const locationSearching = ref(false)
let locationSearchTimer = null

const mobile = window.matchMedia('(width < 48rem), (pointer: coarse)')
const useEnterForNewline = ref(mobile.matches)
const activeKind = computed(() => props.editing?.kind ?? kind.value)
const enterForNewline = computed(() => useEnterForNewline.value || props.styleMode === 'letter')
const keyboardHintText = computed(() => {
    if (props.editing || activeKind.value === 'scene') return ''
    if (props.styleMode === 'letter') return props.trans.keyboard_hint_letter || ''
    return useEnterForNewline.value ? '' : props.trans.keyboard_hint
})

const remainingChars = computed(() => props.maxLength - (body.value?.length ?? 0))
const nearLimit = computed(() => (body.value?.length ?? 0) > Math.floor(props.maxLength * 0.85))
const overLimit = computed(() => remainingChars.value < 0)

function updateKeyboardMode(event) {
    useEnterForNewline.value = event.matches
}

onMounted(() => mobile.addEventListener('change', updateKeyboardMode))
onUnmounted(() => {
    mobile.removeEventListener('change', updateKeyboardMode)
    clearTimeout(locationSearchTimer)
})

function focusActiveInput() {
    nextTick(() => {
        if (activeKind.value === 'scene') {
            sceneInput.value?.focus({ preventScroll: !props.editing })
        } else {
            editorRef.value?.focus({ atEnd: Boolean(props.editing) })
        }
    })
}

function selectSpeaker(id) {
    kind.value = 'message'
    speaker.value = id
    focusActiveInput()
}

function selectNarrator() {
    kind.value = 'narrator'
    focusActiveInput()
}

function toggleSceneMode() {
    kind.value = kind.value === 'scene' ? 'message' : 'scene'
    focusActiveInput()
}

function toggleDateInput() {
    showDateInput.value = !showDateInput.value
    if (showDateInput.value) {
        nextTick(() => dateInput.value?.focus())
    }
}

function onEditorSubmit() {
    if (!props.blocked && !overLimit.value && body.value.trim()) {
        emit('submit')
    }
}

function onLocationSearch() {
    clearTimeout(locationSearchTimer)
    const q = locationQuery.value.trim()
    if (q.length < 2) {
        locationResults.value = []
        return
    }
    locationSearching.value = true
    locationSearchTimer = setTimeout(async () => {
        try {
            const { data } = await window.axios.get(props.locationSearchUrl, { params: { q, entity: 1 } })
            locationResults.value = Array.isArray(data) ? data : (data.data ?? [])
        } catch {
            locationResults.value = []
        } finally {
            locationSearching.value = false
        }
    }, 200)
}

function selectLocation(item) {
    location.value = {
        id: item.entity_id ?? item.id,
        name: item.name,
        image: item.image ?? null,
        url: item.url ?? null,
    }
    locationQuery.value = ''
    locationResults.value = []
}

function clearLocation() {
    location.value = null
}

defineExpose({ focus: focusActiveInput })
</script>
