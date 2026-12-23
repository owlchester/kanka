import Link from '@tiptap/extension-link'

export const CustomLink = Link.extend({
    addOptions() {
        return {
            ...this.parent?.(),
            HTMLAttributes: {
                target: null,
                rel: null,
                class: null,
            },
        }
    },

    addAttributes() {
        return {
            ...this.parent?.(),
            target: {
                default: null,
                parseHTML: (el: HTMLElement) => el.getAttribute('target') || null,
            },
            rel: {
                default: null,
                parseHTML: (el: HTMLElement) => el.getAttribute('rel') || null,
            },
            class: {
                default: 'text-link',
                parseHTML: (el: HTMLElement) => el.getAttribute('class') || 'text-link',
            },
        }
    },
})
