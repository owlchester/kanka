<template>
    <div
        ref="root"
        class="conversation-editor relative min-w-0"
        :class="disabled ? 'opacity-70' : ''"
    >
        <BubbleMenu
            v-if="editor"
            :id="formatMenuId"
            :editor="editor"
            plugin-key="conversationFormatMenu"
            :options="{ placement: 'top', strategy: 'fixed', flip: { padding: 8 }, shift: { padding: 8 } }"
            :append-to="popupTarget"
            :should-show="showFormatting"
            class="flex flex-wrap items-center gap-0.5 rounded-lg border border-base-300 bg-base-100 p-1 shadow-lg z-[1201]"
        >
            <button
                type="button"
                class="btn2 btn-xs"
                :class="editor.isActive('bold') ? 'btn-primary' : 'btn-ghost'"
                :title="trans.toolbar_bold"
                :aria-label="trans.toolbar_bold"
                @mousedown.prevent
                @click="toggleBold"
            >
                <i class="fa-solid fa-bold" aria-hidden="true"></i>
            </button>
            <button
                type="button"
                class="btn2 btn-xs"
                :class="editor.isActive('italic') ? 'btn-primary' : 'btn-ghost'"
                :title="trans.toolbar_italic"
                :aria-label="trans.toolbar_italic"
                @mousedown.prevent
                @click="toggleItalic"
            >
                <i class="fa-solid fa-italic" aria-hidden="true"></i>
            </button>
            <button
                type="button"
                class="btn2 btn-xs"
                :class="editor.isActive('strike') ? 'btn-primary' : 'btn-ghost'"
                :title="trans.toolbar_strike"
                :aria-label="trans.toolbar_strike"
                @mousedown.prevent
                @click="toggleStrike"
            >
                <i class="fa-solid fa-strikethrough" aria-hidden="true"></i>
            </button>
            <button
                type="button"
                class="btn2 btn-xs"
                :class="editor.isActive('code') ? 'btn-primary' : 'btn-ghost'"
                :title="trans.toolbar_code"
                :aria-label="trans.toolbar_code"
                @mousedown.prevent
                @click="toggleCode"
            >
                <i class="fa-solid fa-code" aria-hidden="true"></i>
            </button>
            <button
                type="button"
                class="btn2 btn-xs"
                :class="editor.isActive('blockquote') ? 'btn-primary' : 'btn-ghost'"
                :title="trans.toolbar_quote"
                :aria-label="trans.toolbar_quote"
                @mousedown.prevent
                @click="toggleBlockquote"
            >
                <i class="fa-solid fa-quote-left" aria-hidden="true"></i>
            </button>
        </BubbleMenu>

        <EditorContent
            :editor="editor"
            class="conversation-editor-content overflow-y-auto text-sm text-base-content"
            :class="isLetter ? 'min-h-[min(14dvh,8rem)] max-h-[min(24dvh,18rem)] font-serif' : 'min-h-9 max-h-[min(22dvh,12rem)]'"
        />
    </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, useId, watch } from 'vue'
import { EditorContent, useEditor } from '@tiptap/vue-3'
import { BubbleMenu } from '@tiptap/vue-3/menus'
import StarterKit from '@tiptap/starter-kit'
import { Placeholder } from '@tiptap/extensions'
import { Selection } from '@tiptap/pm/state'
import { exitSuggestion } from '@tiptap/suggestion'
import { Mention, MentionPluginKey } from '../../editors/tiptap/extensions/mentions/Mention'
import { MentionParser } from '../../editors/tiptap/extensions/mentions/MentionParser'
import suggestion from '../../editors/tiptap/extensions/mentions/suggestion'
import { createMentionEntityLoader } from '../../editors/tiptap/extensions/mentions/entityLoader.js'
import { docToMarkdown, markdownToHtml, serializeMention } from './markdown.js'
import { commandAtStart } from './composer.js'

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    mentionUrl: {
        type: String,
        default: '',
    },
    placeholder: {
        type: String,
        default: '',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    enterForNewline: {
        type: Boolean,
        default: false,
    },
    isLetter: {
        type: Boolean,
        default: false,
    },
    popupOpen: Boolean,
    slashPopupId: String,
    slashActiveOption: String,
    trans: {
        type: Object,
        default: () => ({}),
    },
})

const emit = defineEmits(['update:modelValue', 'submit', 'typing', 'input-state', 'mention-open'])

const root = ref(null)
const formatMenuId = `conversation-format-${useId()}`
const mentions = ref([])
let lastEmittedMarkdown = props.modelValue ?? ''
let mentionPopup = null

function addEntityToMentions(entity) {
    if (!entity || entity.id == null) return
    if (!mentions.value.some(item => (item.type === 'post') === (entity.type === 'post') && item.id === entity.id)) {
        mentions.value.push(entity)
    }
}

const mentionEntityLoader = createMentionEntityLoader({
    getEditor: () => editor.value,
    getEntities: () => mentions.value,
    addEntity: addEntityToMentions,
    fetchEntities: async (entityIds, postIds = []) => {
        if (!props.mentionUrl) return []
        const { data } = await window.axios.post(props.mentionUrl, { entities: entityIds, posts: postIds })
        return data
    },
})

const extensions = [
    StarterKit.configure({
        heading: { levels: [2, 3] },
        codeBlock: false,
        link: {
            openOnClick: false,
            autolink: true,
        },
    }),
    Placeholder.configure({
        placeholder: () => props.placeholder,
    }),
]

if (props.mentionUrl) {
    const mentionSuggestion = suggestion(props.mentionUrl, addEntityToMentions, { allowNew: false })
    extensions.push(
        Mention.configure({
            resolveEntity: id => (id === null ? null : mentions.value.find(item => item.type !== 'post' && item.id === Number(id)) || null),
            resolvePost: id => (id === null ? null : mentions.value.find(item => item.type === 'post' && item.id === Number(id)) || null),
            HTMLAttributes: {
                class: 'mention',
            },
            suggestion: {
                ...mentionSuggestion,
                render() {
                    const renderer = mentionSuggestion.render()
                    return {
                        ...renderer,
                        onStart(context) {
                            const container = popupTarget()
                            const lastChild = container.lastElementChild
                            renderer.onStart(context)
                            const candidate = container.lastElementChild
                            if (candidate !== lastChild && candidate?.classList.contains('mention-list')) {
                                candidate.style.zIndex = '1202'
                                mentionPopup = candidate
                            }
                            hideFormatting()
                            emit('mention-open')
                        },
                        onExit(context) {
                            mentionPopup = null
                            renderer.onExit(context)
                        },
                    }
                },
            },
            renderText({ node }) {
                return serializeMention(node.attrs)
            },
        }),
        MentionParser.configure({
            entities: mentions,
        }),
    )
}

const editor = useEditor({
    content: props.modelValue ? markdownToHtml(props.modelValue) : '',
    editable: !props.disabled,
    extensions,
    editorProps: {
        attributes: editorAttributes(),
        handleKeyDown(view, event) {
            if (props.disabled || event.isComposing || view.composing) {
                return false
            }
            if (event.key === 'Escape' && !mentionPopup && formatMenu()?.isConnected) {
                hideFormatting()
                event.preventDefault()
                event.stopPropagation()
                return true
            }
            if (mentionPopup?.isConnected) return false
            if ((event.metaKey || event.ctrlKey) && event.key === 'Enter') {
                event.preventDefault()
                if (!event.repeat) emit('submit')
                return true
            }
            if (event.key === 'Enter' && !event.shiftKey && !props.enterForNewline) {
                const inList = editor.value?.isActive('listItem')
                if (inList) {
                    return false
                }
                event.preventDefault()
                if (!event.repeat) {
                    emit('submit')
                }
                return true
            }
            return false
        },
    },
    onCreate() {
        mentionEntityLoader.load()
    },
    onUpdate({ editor: instance }) {
        const doc = instance.getJSON()
        const markdown = docToMarkdown(doc)
        // Markdown storage trims trailing whitespace, but `/w ` must still enter private mode.
        const rawFirstLine = instance.state.doc.firstChild?.type.name === 'paragraph'
            ? instance.state.doc.firstChild.textContent : ''
        const parsed = commandAtStart(markdown)
        const command = parsed && { ...parsed, hasSeparator: parsed.hasSeparator || Boolean(commandAtStart(rawFirstLine)?.hasSeparator) }
        const token = doc.content?.length === 1 && rawFirstLine.trimStart() === markdown
            ? /^\/([a-z]*)$/i.exec(markdown)?.[1]?.toLowerCase() ?? null : null
        lastEmittedMarkdown = markdown
        emit('update:modelValue', markdown)
        emit('input-state', { token, command })
        if (markdown.trim().length > 0) {
            emit('typing')
        }
        mentionEntityLoader.load()
    },
})

watch(() => props.disabled, (disabled) => {
    editor.value?.setEditable(!disabled, false)
})

watch(() => [props.placeholder, props.slashPopupId, props.slashActiveOption], () => {
    // Re-render the view decorations as well as its accessible label without replacing the document.
    editor.value?.setOptions({ editorProps: { ...editor.value.options.editorProps, attributes: editorAttributes() } })
})

watch(() => props.popupOpen, open => {
    if (!open || !editor.value) return
    if (mentionPopup) exitSuggestion(editor.value.view, MentionPluginKey)
    hideFormatting()
})

watch(() => props.modelValue, (value) => {
    const next = value ?? ''
    if (!editor.value || next === lastEmittedMarkdown) {
        return
    }
    lastEmittedMarkdown = next
    editor.value.commands.setContent(next ? markdownToHtml(next) : '', { emitUpdate: false })
    mentionEntityLoader.load()
})

function editorAttributes() {
    return {
        class: 'prose-conversation focus:outline-none',
        role: 'textbox',
        'aria-multiline': 'true',
        'aria-label': props.trans.message || props.placeholder,
        'aria-placeholder': props.placeholder,
        ...(props.slashPopupId ? {
            'aria-autocomplete': 'list',
            'aria-controls': props.slashPopupId,
            ...(props.slashActiveOption ? { 'aria-activedescendant': props.slashActiveOption } : {}),
        } : {}),
    }
}

function popupTarget() {
    return root.value?.closest('dialog[open]') ?? document.body
}

function formatMenu() {
    return document.getElementById(formatMenuId)
}

function showFormatting({ editor: instance, state, view }) {
    return !props.popupOpen && !mentionPopup && instance.isEditable && !state.selection.empty && view.hasFocus()
        && Boolean(state.doc.textBetween(state.selection.from, state.selection.to).trim())
}

function hideFormatting() {
    editor.value?.commands.setMeta('conversationFormatMenu', 'hide')
}

function dismissEditorPopup(event) {
    if (root.value?.contains(event.target)) return
    if (mentionPopup && !mentionPopup.contains(event.target)) exitSuggestion(editor.value.view, MentionPluginKey)
    const formatting = formatMenu()
    if (formatting && !formatting.contains(event.target)) hideFormatting()
}

onMounted(() => document.addEventListener('pointerdown', dismissEditorPopup, true))
onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', dismissEditorPopup, true)
    mentionEntityLoader.destroy()
    editor.value?.destroy()
})

function focus(options = {}) {
    const instance = editor.value
    if (!instance) return
    if (options.atEnd) instance.view.dispatch(instance.state.tr.setSelection(Selection.atEnd(instance.state.doc)))
    instance.view.focus()
}

function replaceSlash(value) {
    const instance = editor.value
    if (!instance || !/^\/[a-z]*$/i.test(docToMarkdown(instance.getJSON()))) return
    const { doc } = instance.state
    const chain = instance.chain().deleteRange({ from: 1, to: doc.content.size - 1 })
    if (value) chain.insertContent(value)
    chain.run()
    instance.view.focus()
}

function stripWhisperCommand() {
    const instance = editor.value
    if (!instance) return
    const command = commandAtStart(docToMarkdown(instance.getJSON()))
    if (command?.type !== 'whisper') return
    // The stripped value can equal the previous model (e.g. typing `/w ` into
    // an empty editor), so update Tiptap directly rather than relying on a prop watcher.
    lastEmittedMarkdown = command.remainder
    instance.commands.setContent(command.remainder ? markdownToHtml(command.remainder) : '', { emitUpdate: false })
    emit('update:modelValue', command.remainder)
    mentionEntityLoader.load()
}

function contains(target) {
    return root.value?.contains(target) ?? false
}

function toggleBold() {
    editor.value?.chain().focus().toggleBold().run()
}

function toggleItalic() {
    editor.value?.chain().focus().toggleItalic().run()
}

function toggleStrike() {
    editor.value?.chain().focus().toggleStrike().run()
}

function toggleCode() {
    editor.value?.chain().focus().toggleCode().run()
}

function toggleBlockquote() {
    editor.value?.chain().focus().toggleBlockquote().run()
}

function toggleHeading() {
    editor.value?.chain().focus().toggleHeading({ level: 2 }).run()
}

function toggleBulletList() {
    editor.value?.chain().focus().toggleBulletList().run()
}

function toggleOrderedList() {
    editor.value?.chain().focus().toggleOrderedList().run()
}

function insertActionPrefix() {
    if (!editor.value) return
    const current = docToMarkdown(editor.value.getJSON())
    if (current.trimStart().startsWith('/me ')) {
        editor.value.commands.focus()
        return
    }
    editor.value.chain().focus('start').insertContent('/me ').run()
}

function triggerMention() {
    if (!editor.value) return
    const { from } = editor.value.state.selection
    const prevChar = from > 1 ? editor.value.state.doc.textBetween(from - 1, from) : ''
    const insert = prevChar && !/\s/.test(prevChar) ? ' @' : '@'
    editor.value.chain().focus().insertContent(insert).run()
}

function isActive(name, attrs) {
    return editor.value?.isActive(name, attrs) ?? false
}

defineExpose({
    focus,
    contains,
    replaceSlash,
    stripWhisperCommand,
    toggleBold,
    toggleItalic,
    toggleStrike,
    toggleCode,
    toggleBlockquote,
    toggleHeading,
    toggleBulletList,
    toggleOrderedList,
    insertActionPrefix,
    triggerMention,
    isActive,
})
</script>

<style scoped>
.conversation-editor-content :deep(.ProseMirror) {
    padding: 0.375rem 0.125rem;
    min-height: inherit;
    outline: none;
}

.conversation-editor-content :deep(.ProseMirror p.is-editor-empty:first-child::before) {
    content: attr(data-placeholder);
    float: left;
    height: 0;
    pointer-events: none;
    opacity: 0.55;
}

.conversation-editor-content :deep(.ProseMirror p) {
    margin: 0.25rem 0;
}

.conversation-editor-content :deep(.ProseMirror p:first-child) {
    margin-top: 0;
}

.conversation-editor-content :deep(.ProseMirror p:last-child) {
    margin-bottom: 0;
}

.conversation-editor-content :deep(.ProseMirror h2) {
    font-size: 1.05rem;
    font-weight: 700;
    margin: 0.35rem 0;
}

.conversation-editor-content :deep(.ProseMirror h3) {
    font-size: 0.95rem;
    font-weight: 600;
    margin: 0.3rem 0;
}

.conversation-editor-content :deep(.ProseMirror blockquote) {
    border-left: 2px solid currentColor;
    opacity: 0.85;
    padding-left: 0.75rem;
    font-style: italic;
    margin: 0.25rem 0;
}

.conversation-editor-content :deep(.ProseMirror ul) {
    list-style-type: disc;
    padding-left: 1.25rem;
    margin: 0.25rem 0;
}

.conversation-editor-content :deep(.ProseMirror ol) {
    list-style-type: decimal;
    padding-left: 1.25rem;
    margin: 0.25rem 0;
}

.conversation-editor-content :deep(.ProseMirror code) {
    border-radius: 0.25rem;
    padding: 0.1rem 0.25rem;
    background-color: var(--color-base-200, rgba(128, 128, 128, 0.15));
    font-size: 0.85em;
}
</style>
