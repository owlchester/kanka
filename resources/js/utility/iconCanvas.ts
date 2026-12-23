const iconImageCache = new Map<string, string>()

const extractGlyph = (content: string): string => {
    if (!content || content === 'none' || content === 'normal') {
        return ''
    }

    const match = content.match(/^"((?:\\.|[^"\\])*)"|^'((?:\\.|[^'\\])*)'/)
    const raw = match ? (match[1] ?? match[2] ?? '') : ''
    if (!raw) {
        return ''
    }

    return raw
        .replace(/\\([0-9a-fA-F]{1,6})\s?/g, (_, hex) => String.fromCodePoint(parseInt(hex, 16)))
        .replace(/\\(.)/g, '$1')
}

export const renderIconDataUrl = async (iconClass: string): Promise<string> => {
    const normalized = (iconClass || '').trim() || 'fa-regular fa-cube'
    const cached = iconImageCache.get(normalized)
    if (cached) {
        return cached
    }

    const canvasClass = /\bfa-duotone\b/.test(normalized)
        ? (/\bfa-(solid|regular|light|thin|brands)\b/.test(normalized)
            ? normalized.replace(/\bfa-duotone\b/g, '').replace(/\s+/g, ' ').trim()
            : normalized.replace(/\bfa-duotone\b/g, 'fa-solid'))
        : normalized

    const probe = document.createElement('div')
    probe.className = 'bg-base-200 text-base-content'
    probe.style.cssText = 'position:fixed;left:-9999px;top:-9999px;visibility:hidden;pointer-events:none;'
    const iconEl = document.createElement('i')
    iconEl.className = canvasClass
    probe.appendChild(iconEl)
    document.body.appendChild(probe)

    let bgColor = '#e5e7eb'
    let fgColor = '#6b7280'
    let beforeGlyph = ''
    let afterGlyph = ''
    let beforeFont = '900 72px sans-serif'
    let afterFont = '900 72px sans-serif'

    try {
        const probeStyle = window.getComputedStyle(probe)
        bgColor = probeStyle.backgroundColor || bgColor
        fgColor = probeStyle.color || fgColor

        const iconStyle = window.getComputedStyle(iconEl)
        const before = window.getComputedStyle(iconEl, '::before')
        const after = window.getComputedStyle(iconEl, '::after')

        beforeGlyph = extractGlyph(before.content)
        afterGlyph = extractGlyph(after.content)

        beforeFont = `${before.fontWeight || iconStyle.fontWeight || '900'} 72px ${before.fontFamily || iconStyle.fontFamily || 'sans-serif'}`
        afterFont = `${after.fontWeight || iconStyle.fontWeight || '900'} 72px ${after.fontFamily || iconStyle.fontFamily || 'sans-serif'}`
    } finally {
        document.body.removeChild(probe)
    }

    if (document.fonts?.load) {
        const loads: Promise<FontFace[]>[] = []
        if (afterGlyph) {
            loads.push(document.fonts.load(afterFont, afterGlyph))
        }
        if (beforeGlyph) {
            loads.push(document.fonts.load(beforeFont, beforeGlyph))
        }
        if (loads.length > 0) {
            await Promise.allSettled(loads)
        }
    }

    const size = 160
    const canvas = document.createElement('canvas')
    canvas.width = size
    canvas.height = size
    const ctx = canvas.getContext('2d')

    if (ctx) {
        ctx.fillStyle = bgColor
        ctx.fillRect(0, 0, size, size)
        ctx.textAlign = 'center'
        ctx.textBaseline = 'middle'
        ctx.fillStyle = fgColor

        if (afterGlyph) {
            ctx.save()
            ctx.globalAlpha = 0.35
            ctx.font = afterFont
            ctx.fillText(afterGlyph, size / 2, size / 2)
            ctx.restore()
        }

        if (beforeGlyph) {
            ctx.save()
            ctx.globalAlpha = 0.7
            ctx.font = beforeFont
            ctx.fillText(beforeGlyph, size / 2, size / 2)
            ctx.restore()
        }
    }

    const dataUrl = canvas.toDataURL('image/png')
    iconImageCache.set(normalized, dataUrl)
    return dataUrl
}
