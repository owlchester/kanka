const PRESERVED_ATTR_RE = /\b(?:id|class)\s*=/i
const INLINE_FORMAT_TAG_RE = /<\/?(?:span|font|b|strong|i|em|u|s|strike|mark|small|big|sub|sup)\b([^>]*)>/gi
const SKIP_OR_HEADING_RE = /<(code|pre)\b[^>]*>[\s\S]*?<\/\1\s*>|<h([1-6])(\b[^>]*)>([\s\S]*?)<\/h\2\s*>/gi

function isEffectivelyEmptyHeadingContent(inner: string): boolean {
    const remaining = inner.replace(INLINE_FORMAT_TAG_RE, (tag, attrs: string) => {
        return PRESERVED_ATTR_RE.test(attrs) ? tag : ''
    })

    return remaining.trim() === ''
}

/**
 * Removes empty heading elements (<h1>-<h6>) that contain no meaningful
 * content and no id/class attributes. In Summernote and on rendered pages
 * these collapse to 0px height, whereas ProseMirror inserts a trailing <br>
 * that turns them into large blank gaps.
 */
export function stripEmptyHeadings(html: string): string {
    if (!html || !/<h[1-6]\b/i.test(html)) {
        return html
    }

    return html.replace(
        SKIP_OR_HEADING_RE,
        (match, skippedTag: string | undefined, _level: string | undefined, attrs: string | undefined, inner: string | undefined) => {
            if (skippedTag) {
                return match
            }

            if (attrs && PRESERVED_ATTR_RE.test(attrs)) {
                return match
            }

            return isEffectivelyEmptyHeadingContent(inner ?? '') ? '' : match
        },
    )
}
