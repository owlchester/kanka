<template>
    <li
        class="box-comment min-w-0 px-3 py-1 sm:px-4"
        :class="[
            `message-author-${message.from_id}`,
            `message-real-author-${message.created_by}`,
            message.kind === 'scene'
                ? 'mt-3 bg-transparent px-0 py-2 first:mt-0'
                : [
                    grouped ? 'message-followup' : 'message-first mt-3 rounded-t-lg pt-2 first:mt-0',
                    endsGroup && 'rounded-b-lg pb-2',
                    editing ? 'bg-base-300' : (message.kind === 'narrator' ? 'border-l-4 border-primary/50 bg-base-200/70' : 'bg-base-200'),
                ],
        ]"
    >
        <div v-if="message.kind === 'scene'" class="flex items-center gap-3">
            <div class="h-px grow bg-base-300"></div>
            <div class="flex flex-col items-center gap-0.5 text-center">
                <span class="text-xs font-semibold uppercase tracking-wider text-base-content/80">{{ message.message }}</span>
                <span v-if="message.in_game_date" class="rounded-full bg-base-300 px-2 py-0.5 text-[11px] text-base-content/75">
                    {{ message.in_game_date }}
                </span>
            </div>
            <div class="h-px grow bg-base-300"></div>
            <div class="shrink-0">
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

        <div v-else-if="message.kind === 'narrator'" class="flex min-w-0 items-start gap-3">
            <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/15 text-primary" aria-hidden="true">
                <i class="fa-solid fa-feather-pointed text-xs"></i>
            </div>
            <div class="min-w-0 grow">
                <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                    <strong class="text-xs uppercase tracking-wide text-primary">{{ trans.narrator }}</strong>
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
                        class="conversation-markdown comment-text min-w-0 grow wrap-anywhere py-1 italic text-base-content/90 [&_p]:my-1 [&_p:first-child]:mt-0 [&_p:last-child]:mb-0 [&_a]:text-link"
                        v-html="message.message_html"
                    ></div>
                    <p v-else class="comment-text min-w-0 grow whitespace-pre-wrap wrap-anywhere py-1 italic text-base-content/90">
                        {{ message.message }}
                    </p>
                    <span v-if="message.is_updated" class="mt-1.5 shrink-0 text-xs text-base-content/75" :title="message.updated_at">
                        {{ trans.is_updated }}
                    </span>
                    <div class="shrink-0">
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
                        class="conversation-markdown comment-text min-w-0 grow wrap-anywhere py-1 [&_p]:my-1 [&_p:first-child]:mt-0 [&_p:last-child]:mb-0 [&_blockquote]:border-l-2 [&_blockquote]:border-base-content/30 [&_blockquote]:pl-3 [&_blockquote]:italic [&_code]:rounded [&_code]:bg-base-300 [&_code]:px-1 [&_a]:text-link [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5"
                        :class="message.is_action ? 'italic text-base-content/90' : ''"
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
                    <div class="shrink-0">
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
const timestamp = computed(() => new Date(props.message.created_at_iso).toLocaleString(document.documentElement.lang || undefined))
const speakerName = computed(() => props.message.user ?? props.message.entity ?? props.trans.user_unknown)
const speakerInitial = computed(() => speakerName.value.slice(0, 1))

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
    try {
        await navigator.clipboard.writeText(props.message.message)
    } catch {
        window.showToast(props.trans.copy_failed, 'error')
        return
    }

    close()
    window.showToast(props.trans.copied)
}
</script>
