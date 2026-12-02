import { Extension } from '@tiptap/core'

export const PreserveId = Extension.create({
    name: 'preserveId',

    addGlobalAttributes() {
        return [
            {
                types: ['blockquote', 'paragraph', 'heading', 'bulletList', 'orderedList', 'listItem', 'codeBlock', 'image', 'table', 'tableRow', 'tableCell', 'tableHeader', 'iframe', 'div', 'p', 'details', 'summary', 'detailsSummary', 'link'],
                attributes: {
                    id: {
                        default: null,
                        parseHTML: (el: HTMLElement) => el.getAttribute('id') || null,
                        renderHTML: (attrs: Record<string, any>) => attrs.id ? { id: attrs.id } : {},
                    },
                },
            },
        ]
    },
})
