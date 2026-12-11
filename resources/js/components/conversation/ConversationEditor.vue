<template>
    <div
        class="conversation-editor relative rounded-lg border border-base-300 bg-base-100 transition-colors focus-within:border-primary"
        :class="disabled ? 'opacity-70' : ''"
    >
        <BubbleMenu
            v-if="editor"
            :editor="editor"
            :options="{ placement: 'top' }"
            class="flex items-center gap-0.5 rounded-lg border border-base-300 bg-base-100 p-1 shadow-lg"
        >
            <button
                type="button"
                class="btn2 btn-xs"
                :class="editor.isActive('bold') ? 'btn-primary' : 'btn-ghost'"
                :title="trans.toolbar_bold"
                :aria-label="trans.toolbar_bold"
                @mousedown.prevent="toggleBold"
            >
                <i class="fa-solid fa-bold" aria-hidden="true"></i>
            </button>
            <button
                type="button"
                class="btn2 btn-xs"
                :class="editor.isActive('italic') ? 'btn-primary' : 'btn-ghost'"
                :title="trans.toolbar_italic"
                :aria-label="trans.toolbar_italic"
                @mousedown.prevent="toggleItalic"
            >
                <i class="fa-solid fa-italic" aria-hidden="true"></i>
            </button>
            <button
                type="button"
                class="btn2 btn-xs"
                :class="editor.isActive('strike') ? 'btn-primary' : 'btn-ghost'"
                :title="trans.toolbar_strike"
                :aria-label="trans.toolbar_strike"
                @mousedown.prevent="toggleStrike"
            >
                <i class="fa-solid fa-strikethrough" aria-hidden="true"></i>
            </button>
            <button
                type="button"
                class="btn2 btn-xs"
                :class="editor.isActive('code') ? 'btn-primary' : 'btn-ghost'"
                :title="trans.toolbar_code"
                :aria-label="trans.toolbar_code"
                @mousedown.prevent="toggleCode"
            >
                <i class="fa-solid fa-code" aria-hidden="true"></i>
            </button>
            <button
                type="button"
                class="btn2 btn-xs"
                :class="editor.isActive('blockquote') ? 'btn-primary' : 'btn-ghost'"
                :title="trans.toolbar_quote"
                :aria-label="trans.toolbar_quote"
                @mousedown.prevent="toggleBlockquote"
            >
                <i class="fa-solid fa-quote-left" aria-hidden="true"></i>
            </button>
        </BubbleMenu>

        <EditorContent
            :editor="editor"
            class="conversation-editor-content px-3 py-2 text-sm text-base-content"
            :class="isLetter ? 'min-h-36 max-h-96 overflow-y-auto' : 'min-h-16 max-h-48 overflow-y-auto'"
        />
    </div>
</template>

<script setup>
import { onBeforeUnmount, ref, watch } from 'vue'
import { EditorContent, useEditor } from '@tiptap/vue-3'
import { BubbleMenu } from '@tiptap/vue-3/menus'
import StarterKit from '@tiptap/starter-kit'
import { Placeholder } from '@tiptap/extensions'
import { Mention } from '../../editors/tiptap/extensions/mentions/Mention'
import { MentionParser } from '../../editors/tiptap/extensions/mentions/MentionParser'
import suggestion from '../../editors/tiptap/extensions/mentions/suggestion'
import { createMentionEntityLoader } from '../../editors/tiptap/extensions/mentions/entityLoader.js'
import { docToMarkdown, markdownToHtml, serializeMention } from './markdown.js'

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
    trans: {
        type: Object,
        default: () => ({}),
    },
})

const emit = defineEmits(['update:modelValue', 'submit', 'typing'])

const mentions = ref([])
let lastEmittedMarkdown = props.modelValue ?? ''

function addEntityToMentions(entity) {
    if (!entity || entity.id == null) return
    if (!mentions.value.some(item => item.id === entity.id)) {
        mentions.value.push(entity)
    }
}

const mentionEntityLoader = createMentionEntityLoader({
    getEditor: () => editor.value,
    getEntities: () => mentions.value,
    addEntity: addEntityToMentions,
    fetchEntities: async (ids) => {
        if (!props.mentionUrl) return []
        const { data } = await window.axios.post(props.mentionUrl, { entities: ids, posts: [] })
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
    extensions.push(
        Mention.configure({
            resolveEntity: id => (id === null ? null : mentions.value.find(item => item.id === Number(id)) || null),
            HTMLAttributes: {
                class: 'mention',
            },
            suggestion: suggestion(props.mentionUrl, addEntityToMentions, { allowNew: false }),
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
        attributes: {
            class: 'prose-conversation focus:outline-none',
            'aria-label': props.placeholder || 'Message',
        },
        handleKeyDown(view, event) {
            if (props.disabled) {
                return false
            }
            if ((event.metaKey || event.ctrlKey) && event.key === 'Enter') {
                event.preventDefault()
                emit('submit')
                return true
            }
            if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && !props.enterForNewline) {
                if (document.querySelector('.mention-list')) {
                    return false
                }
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
        const markdown = docToMarkdown(instance.getJSON())
        lastEmittedMarkdown = markdown
        emit('update:modelValue', markdown)
        if (markdown.trim().length > 0) {
            emit('typing')
        }
        mentionEntityLoader.load()
    },
})

watch(() => props.disabled, (disabled) => {
    editor.value?.setEditable(!disabled)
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

onBeforeUnmount(() => {
    mentionEntityLoader.destroy()
    editor.value?.destroy()
})

function focus(options = {}) {
    if (!editor.value) return
    editor.value.commands.focus(options.atEnd ? 'end' : undefined)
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
