/** Parse only leading composer commands; use a word boundary like the server's roll parser. */
export function commandAtStart(text) {
    const match = String(text ?? '').trimStart().match(/^\/(wroll|roll|r|whisper|w)\b(\s*)([\s\S]*)$/i)
    if (!match) return null

    const name = match[1].toLowerCase()
    const type = name === 'whisper' || name === 'w' ? 'whisper' : 'roll'
    const remainder = match[3].trim()
    return {
        type,
        // The server can strip another roll prefix after the composer removes the first one.
        private: name.startsWith('w') || (type === 'roll' && /^(?:\/(?:roll|r)\b\s*)*\/w(?:roll|hisper)?\b/i.test(remainder)),
        hasSeparator: match[2].length > 0,
        remainder,
    }
}

/** Fail closed on recovered audiences whose recipients are no longer available. */
export function hasWhisperAudience(ids, targets) {
    const targetIds = new Set(targets.map(target => target.id))
    return ids.length > 0 && ids.every(id => targetIds.has(id))
}

export function canSendToAudience({ isPrivate, pending, hasAudience, scene = false }) {
    return !pending && (!isPrivate || (hasAudience && !scene))
}

/** Keep the popover above its anchor unless there is very little room above it. */
export function popupPosition(anchor, viewport, preferredWidth) {
    const margin = 8
    const gap = 6
    const right = viewport.left + viewport.width - margin
    const bottom = viewport.top + viewport.height - margin
    const aboveEnd = Math.min(anchor.top - gap, bottom)
    const belowStart = Math.max(anchor.bottom + gap, viewport.top + margin)
    const above = aboveEnd - viewport.top - margin
    const below = bottom - belowStart
    const opensAbove = above >= 96 || above >= below
    const width = Math.max(0, Math.min(preferredWidth, viewport.width - margin * 2))
    const maxHeight = Math.max(0, Math.min(288, opensAbove ? above : below))
    return {
        left: `${Math.min(Math.max(anchor.left, viewport.left + margin), right - width)}px`,
        top: `${opensAbove ? aboveEnd : belowStart}px`,
        transform: opensAbove ? 'translateY(-100%)' : undefined,
        width: `${width}px`,
        maxHeight: `${maxHeight}px`,
        visibility: maxHeight && width ? 'visible' : 'hidden',
    }
}
