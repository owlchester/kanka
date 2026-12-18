
import { Node, mergeAttributes } from '@tiptap/core'
import { PluginKey } from '@tiptap/pm/state'
import { Suggestion } from '@tiptap/suggestion'

export interface MentionOptions {
    HTMLAttributes: Record<string, any>
    renderLabel: (props: { options: MentionOptions; node: any }) => string
    suggestion: any
    resolveEntity: (id: string | null) => any
    resolvePost: (id: string | null) => any
}

export const MentionPluginKey = new PluginKey('mention')

const mentionIdentity = (element: HTMLElement) =>
    element.getAttribute('data-mention')?.match(/^\[?([0-9_-]*[a-zA-Z][a-zA-Z0-9_-]*:\d+)(?=[|\]]|$)/)?.[1]

const mentionId = (element: HTMLElement) =>
    mentionIdentity(element)?.split(':')[1] ?? element.getAttribute('data-id')

const isPostMention = (element: HTMLElement) =>
    Boolean(mentionIdentity(element)?.startsWith('post:'))

const entityId = (element: HTMLElement) =>
    isPostMention(element) ? null : mentionId(element)

const resolveTarget = (options: MentionOptions, element: HTMLElement) =>
    isPostMention(element)
        ? options.resolvePost(mentionId(element))
        : options.resolveEntity(entityId(element))

export const Mention = Node.create<MentionOptions>({
    name: 'mention',

    addOptions() {
        return {
            HTMLAttributes: {},
            resolveEntity: () => null,
            resolvePost: () => null,
            renderLabel({ options, node }) {
                // Use label if set, otherwise fall back to name (from data-name attribute)
                return node.attrs.label || node.attrs.name || node.attrs.id
            },
            suggestion: {
                char: '@',
                pluginKey: MentionPluginKey,
                command: ({ editor, range, props }) => {
                    // increase range.to by one when the next node is of type "text"
                    // and starts with a space character
                    const nodeAfter = editor.view.state.selection.$to.nodeAfter
                    const overrideSpace = nodeAfter?.text?.startsWith(' ')

                    if (overrideSpace) {
                        range.to += 1
                    }

                    // Use inject for posts, new, and attributes; mention for entities
                    const textToInsert = props.section === 'entities' ? props.mention : props.inject
                    const activeMarks = (
                        (range.from < range.to ? editor.state.doc.nodeAt(range.from)?.marks : null)
                        ?? editor.state.storedMarks
                        ?? editor.state.doc.resolve(range.from).marks()
                    ).map(mark => mark.toJSON())

                    const textNode = (text: string) => (
                        activeMarks.length > 0
                            ? { type: 'text', text, marks: activeMarks }
                            : { type: 'text', text }
                    )

                    editor
                        .chain()
                        .focus()
                        .insertContentAt(range, [
                            textNode(textToInsert),
                            textNode(' '),
                        ])
                        .run()

                    if (typeof window !== 'undefined') {
                        window.getSelection()?.collapseToEnd()
                    }
                },
                allow: ({ state, range }) => {
                    const $from = state.doc.resolve(range.from)
                    const type = state.schema.nodes[this.name]
                    const allow = !!$from.parent.type.contentMatch.matchType(type)

                    return allow
                },
            },
        }
    },

    group: 'inline',

    inline: true,

    selectable: true,

    atom: true,

    draggable: true,

    addAttributes() {
        return {
            id: {
                default: null,
                parseHTML: mentionId,
                renderHTML: attributes => {
                    if (!attributes.id) {
                        return {}
                    }

                    return {
                        'data-id': attributes.id,
                    }
                },
            },

            label: {
                default: null,
                parseHTML: element => element.getAttribute('data-label'),
                renderHTML: attributes => {
                    if (!attributes.label) {
                        return {}
                    }

                    return {
                        'data-label': attributes.label,
                    }
                },
            },

            name: {
                default: null,
                parseHTML: element => element.getAttribute('data-name'),
                renderHTML: attributes => {
                    if (!attributes.name) {
                        return {}
                    }

                    return {
                        'data-name': attributes.name,
                    }
                },
            },

            mention: {
                default: null,
                parseHTML: element => mentionIdentity(element) ?? element.getAttribute('data-mention'),
                renderHTML: attributes => {
                    if (!attributes.mention) {
                        return {}
                    }

                    return {
                        'data-mention': `[${attributes.mention}]`
                    }
                },
            },

            image: {
                default: null,
                parseHTML: element => resolveTarget(this.options, element)?.image || element.getAttribute('data-image'),
                renderHTML: attributes => {
                    return {}
                    if (!attributes.image) {
                        return {}
                    }

                    return {
                        'data-image': attributes.image,
                    }
                },
            },

            imageAlt: {
                default: null,
                parseHTML: element => resolveTarget(this.options, element)?.image_alt || element.getAttribute('data-image-alt'),
                renderHTML: () => ({}),
            },

            entity: {
                default: null,
                // Resolve against the destination editor rather than trusting clipboard entity data.
                parseHTML: element => resolveTarget(this.options, element),
                renderHTML: attributes => {
                    return {}
                }
            },

            url: {
                default: null,
                parseHTML: element => resolveTarget(this.options, element)?.url || element.getAttribute('data-url'),
                renderHTML: attributes => {
                    return {}
                    if (!attributes.url) {
                        return {}
                    }

                    return {
                        'data-url': attributes.url,
                    }
                },
            },
            config: {
                default: null,
                parseHTML: element => element.getAttribute('data-config'),
                renderHTML: attributes => {
                    if (!attributes.config) {
                        return {
                            'data-config': ''
                        }
                    }

                    return {
                        'data-config': attributes.config,
                    }
                },
            },
        }
    },

    parseHTML() {
        return [
            {
                tag: 'a[data-mention]',
                priority: 60,
            },
            {
                tag: `span[data-mention]`,
            },
        ]
    },

    renderHTML({ node, HTMLAttributes }) {
        const label = this.options.renderLabel({
            options: this.options,
            node,
        })

        // Build inner content wrapper with styling
        const innerContent: any[] = []

        if (node.attrs.image) {
            innerContent.push([
                'img',
                {
                    src: node.attrs.image,
                    class: 'inline-block w-4 h-4 rounded-full object-cover mr-1 align-middle',
                    alt: node.attrs.imageAlt || label,
                },
            ])
        } else if (node.attrs.mention?.startsWith('post:')) {
            innerContent.push([
                'i',
                {
                    class: 'fa-regular fa-newspaper text-xs opacity-70',
                    'aria-hidden': 'true',
                },
            ])
        }

        innerContent.push(label)

        // If the node has a config with an "alias:id" property, show an alias icon
        if (node.attrs.config) {
            const aliasPart = node.attrs.config.split('|').find((part: string) => part.startsWith('alias:'))
            if (aliasPart) {
                innerContent.push([
                    'i',
                    {
                        class: 'fa-regular fa-masks-theater',
                    }
                ])
            }
        }

        return [
            'a',
            mergeAttributes(
                { 'data-type': 'mention' },
                this.options.HTMLAttributes,
                HTMLAttributes
            ),
            [
                'span',
                {
                    class: 'rounded-xl bg-base-200 hover:bg-base-300 text-base-content px-2 py-0.5 inline-flex items-center gap-1 cursor-pointer'
                },
                ...innerContent
            ]
        ]
    },

    renderText({ node }) {
        return node.attrs.mention || `[${node.attrs.label}]`
    },

    addKeyboardShortcuts() {
        return {
            Backspace: () =>
                this.editor.commands.command(({ tr, state }) => {
                    let isMention = false
                    const { selection } = state
                    const { empty, anchor } = selection

                    if (!empty) {
                        return false
                    }

                    state.doc.nodesBetween(anchor - 1, anchor, (node, pos) => {
                        if (node.type.name === this.name) {
                            isMention = true
                            tr.insertText(
                                this.options.suggestion.char || '',
                                pos,
                                pos + node.nodeSize
                            )

                            return false
                        }
                    })

                    return isMention
                }),
        }
    },

    addProseMirrorPlugins() {
        return [
            Suggestion({
                editor: this.editor,
                ...this.options.suggestion,
            }),
        ]
    },
})
