import { getStyleProperty } from '@tiptap/core'
import { TextStyle } from '@tiptap/extension-text-style'
import { Color } from '@tiptap/extension-color'
import Highlight from '@tiptap/extension-highlight'

const getFontTextColor = (element: HTMLElement): string | null => {
    const inlineColor = getStyleProperty(element, 'color') || element.style?.color || null
    if (inlineColor) {
        return inlineColor.replace(/['"]+/g, '').trim() || null
    }

    const attrColor = element.getAttribute('color')?.trim()
    return attrColor || null
}

const getFontBackgroundColor = (element: HTMLElement): string | null => {
    const bgColor = getStyleProperty(element, 'background-color') || element.style?.backgroundColor || null
    return bgColor?.trim() || null
}

/**
 * Legacy Summernote content frequently uses deprecated `<font color="...">` and
 * `<font style="background-color: ...">` tags. These extensions parse them into
 * Tiptap's native `textStyle` (`<span style="color: ...">`) and `highlight`
 * (`<mark>`) marks on load so colors are preserved, editable in the toolbar,
 * and upgraded to standard HTML5 on save.
 */
export const CustomTextStyle = TextStyle.extend({
    parseHTML() {
        return [
            ...(this.parent?.() ?? []),
            {
                tag: 'font',
                consuming: false,
                getAttrs: (element) => {
                    if (typeof element === 'string') {
                        return false
                    }

                    return getFontTextColor(element) ? {} : false
                },
            },
        ]
    },
})

export const CustomColor = Color.extend({
    addGlobalAttributes() {
        return [
            {
                types: this.options.types,
                attributes: {
                    color: {
                        default: null,
                        parseHTML: (element) => {
                            const styleColor = getStyleProperty(element, 'color') || element.style?.color || null
                            const value = styleColor
                                || (element.tagName?.toLowerCase() === 'font' ? element.getAttribute('color') : null)

                            return value?.replace(/['"]+/g, '').trim() || null
                        },
                        renderHTML: (attributes) => {
                            if (!attributes.color) {
                                return {}
                            }

                            return {
                                style: `color: ${attributes.color}`,
                            }
                        },
                    },
                },
            },
        ]
    },
})

export const CustomHighlight = Highlight.extend({
    parseHTML() {
        return [
            ...(this.parent?.() ?? []),
            {
                tag: 'font',
                consuming: false,
                getAttrs: (element) => {
                    if (typeof element === 'string') {
                        return false
                    }

                    return getFontBackgroundColor(element) ? {} : false
                },
            },
        ]
    },
})
