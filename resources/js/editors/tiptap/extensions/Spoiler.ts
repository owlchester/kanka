import { Mark, markInputRule, mergeAttributes } from '@tiptap/core'

export interface SpoilerOptions {
    HTMLAttributes: Record<string, any>
}

declare module '@tiptap/core' {
    interface Commands<ReturnType> {
        spoiler: {
            setSpoiler: () => ReturnType
            toggleSpoiler: () => ReturnType
            unsetSpoiler: () => ReturnType
        }
    }
}

export const spoilerInputRegex = /(?<![|])\|\|([^\s|](?:[^|]*[^\s|])?)\|\|$/

const VOID_TAGS = new Set([
    'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input',
    'link', 'meta', 'param', 'source', 'track', 'wbr',
])

const IGNORED_BLOCK_RE = /^<(?:code|pre|script|style)\b/i
const BLOCK_BOUNDARY_RE = /^<\/?(?:p|div|li|ul|ol|h[1-6]|td|th|tr|table|thead|tbody|tfoot|blockquote|pre|br|hr|section|article|details|summary|dt|dd)\b/i
const TOKEN_RE = /(<(?:code\b[^>]*>[\s\S]*?<\/code|pre\b[^>]*>[\s\S]*?<\/pre|script\b[^>]*>[\s\S]*?<\/script|style\b[^>]*>[\s\S]*?<\/style)\s*>|<[^>]+>)/gi

type SegmentPiece = { type: 'tag' | 'text' | 'pipe'; value: string }

function findMatchingClosePipe(pieces: SegmentPiece[], startIndex: number): number | null {
    const tagStack: string[] = []
    let hasContent = false

    for (let j = startIndex; j < pieces.length; j++) {
        const piece = pieces[j]

        if (piece.type === 'pipe') {
            if (tagStack.length === 0 && hasContent) {
                return j
            }
            if (tagStack.length === 0 && !hasContent) {
                return null
            }
            continue
        }

        if (piece.type === 'text') {
            if (piece.value.trim() !== '') {
                hasContent = true
            }
            continue
        }

        const tag = piece.value
        if (tag.startsWith('<!--')) {
            continue
        }

        const closeMatch = /^<\/([a-z0-9:-]+)\s*>$/i.exec(tag)
        if (closeMatch) {
            const tagName = closeMatch[1].toLowerCase()
            if (tagStack.length === 0 || tagStack[tagStack.length - 1] !== tagName) {
                return null
            }
            tagStack.pop()
            continue
        }

        const openMatch = /^<([a-z0-9:-]+)\b([^>]*)>$/i.exec(tag)
        if (openMatch) {
            const tagName = openMatch[1].toLowerCase()
            const isSelfClosing = openMatch[2].trimEnd().endsWith('/')
            if (!isSelfClosing && !VOID_TAGS.has(tagName)) {
                tagStack.push(tagName)
            } else {
                hasContent = true
            }
        }
    }

    return null
}

function processInlineSegment(tokens: string[]): string {
    const segmentHtml = tokens.join('')
    if (!segmentHtml.includes('||')) {
        return segmentHtml
    }

    const pieces: SegmentPiece[] = []
    for (const token of tokens) {
        if (token.startsWith('<') && token.endsWith('>')) {
            pieces.push({ type: 'tag', value: token })
            continue
        }

        const parts = token.split('||')
        const lastIndex = parts.length - 1
        for (let idx = 0; idx < parts.length; idx++) {
            if (parts[idx] !== '') {
                pieces.push({ type: 'text', value: parts[idx] })
            }
            if (idx < lastIndex) {
                pieces.push({ type: 'pipe', value: '||' })
            }
        }
    }

    let result = ''
    let i = 0

    while (i < pieces.length) {
        const piece = pieces[i]
        if (piece.type !== 'pipe') {
            result += piece.value
            i++
            continue
        }

        const matchEnd = findMatchingClosePipe(pieces, i + 1)
        if (matchEnd === null) {
            result += '||'
            i++
            continue
        }

        let inner = ''
        for (let j = i + 1; j < matchEnd; j++) {
            inner += pieces[j].value
        }

        result += `<span class="spoiler">${inner}</span>`
        i = matchEnd + 1
    }

    return result
}

/**
 * Convert inline ||spoiler|| syntax to <span class="spoiler">...</span> for Tiptap hydration.
 */
export function hydrateSpoilers(html: string): string {
    if (!html || !html.includes('||')) {
        return html
    }

    const tokens = html.split(TOKEN_RE).filter(Boolean)
    let output = ''
    let segment: string[] = []

    for (const token of tokens) {
        if (IGNORED_BLOCK_RE.test(token) || BLOCK_BOUNDARY_RE.test(token)) {
            if (segment.length > 0) {
                output += processInlineSegment(segment)
                segment = []
            }
            output += token
            continue
        }

        segment.push(token)
    }

    if (segment.length > 0) {
        output += processInlineSegment(segment)
    }

    return output
}

/**
 * Convert <span class="spoiler">...</span> back into inline ||...|| syntax for storage and source mode.
 */
export function serializeSpoilers(html: string): string {
    if (!html || !html.includes('spoiler')) {
        return html
    }

    const openSpanRe = /<span\b([^>]*)>/gi
    let result = html
    let offset = 0

    while (true) {
        openSpanRe.lastIndex = offset
        const match = openSpanRe.exec(result)
        if (!match) {
            break
        }

        const openStart = match.index
        const openEnd = openStart + match[0].length
        const attrs = match[1]
        const classMatch = /\bclass\s*=\s*(["'])([^"']*)\1/i.exec(attrs)

        if (!classMatch) {
            offset = openEnd
            continue
        }

        const classes = classMatch[2].trim().split(/\s+/).filter(Boolean)
        if (!classes.includes('spoiler')) {
            offset = openEnd
            continue
        }

        // Scan forward for matching </span> respecting nested <span> tags.
        const spanTagRe = /<(\/?)span\b[^>]*>/gi
        spanTagRe.lastIndex = openEnd
        let depth = 1
        let closeStart = -1
        let closeEnd = -1

        let spanMatch: RegExpExecArray | null
        while ((spanMatch = spanTagRe.exec(result)) !== null) {
            if (spanMatch[1] === '/') {
                depth--
                if (depth === 0) {
                    closeStart = spanMatch.index
                    closeEnd = closeStart + spanMatch[0].length
                    break
                }
            } else {
                depth++
            }
        }

        if (closeEnd === -1) {
            offset = openEnd
            continue
        }

        const inner = result.slice(openEnd, closeStart)
        const remainingClasses = classes.filter(c => c !== 'spoiler')
        const remainingAttrs = attrs
            .replace(classMatch[0], remainingClasses.length > 0 ? `class="${remainingClasses.join(' ')}"` : '')
            .trim()

        const replacement = remainingAttrs.length > 0
            ? `<span ${remainingAttrs}>||${inner}||</span>`
            : `||${inner}||`

        result = result.slice(0, openStart) + replacement + result.slice(closeEnd)
        // Advance past the opening delimiter/span so nested spoilers inside `inner` still get serialized.
        offset = remainingAttrs.length > 0 ? openStart + `<span ${remainingAttrs}>||`.length : openStart + 2
    }

    return result
}

export const Spoiler = Mark.create<SpoilerOptions>({
    name: 'spoiler',

    addOptions() {
        return {
            HTMLAttributes: {},
        }
    },

    parseHTML() {
        return [
            {
                tag: 'span.spoiler',
            },
        ]
    },

    renderHTML({ HTMLAttributes }) {
        return ['span', mergeAttributes(this.options.HTMLAttributes, HTMLAttributes, { class: 'spoiler' }), 0]
    },

    addCommands() {
        return {
            setSpoiler: () => ({ commands }) => {
                return commands.setMark(this.name)
            },
            toggleSpoiler: () => ({ commands }) => {
                return commands.toggleMark(this.name)
            },
            unsetSpoiler: () => ({ commands }) => {
                return commands.unsetMark(this.name)
            },
        }
    },

    addInputRules() {
        return [
            markInputRule({
                find: spoilerInputRegex,
                type: this.type,
            }),
        ]
    },
})
