const MENTION_TOKEN_RE = /\[[0-9_-]*[a-zA-Z][a-zA-Z0-9_-]*:\d+(?:\|[^\]]+)?\]/g

export function serializeMention(attrs = {}) {
    let base = String(attrs.mention ?? '').trim()
    if (base.startsWith('[') && base.endsWith(']')) {
        base = base.slice(1, -1)
    }

    // If mention already contains pipes (e.g. from parseHTML data-mention), keep base type:id
    const pipeIdx = base.indexOf('|')
    const baseIdentity = pipeIdx !== -1 ? base.slice(0, pipeIdx) : base

    if (!baseIdentity) {
        return attrs.label ? `[${attrs.label}]` : ''
    }

    const parts = [baseIdentity]
    const label = attrs.label ? String(attrs.label).trim() : ''
    const name = attrs.name ? String(attrs.name).trim() : ''
    if (label && label !== name) {
        parts.push(label)
    }

    const config = attrs.config ? String(attrs.config).trim() : ''
    if (config) {
        parts.push(config)
    }

    return `[${parts.join('|')}]`
}

export function docToMarkdown(doc) {
    if (!doc || !Array.isArray(doc.content)) {
        return ''
    }

    const blocks = doc.content.map(node => serializeBlock(node)).filter(text => text !== null)
    return blocks.join('\n\n').replace(/\n{3,}/g, '\n\n').trim()
}

function serializeBlock(node, listDepth = 0) {
    if (!node) return ''

    switch (node.type) {
        case 'paragraph':
            return serializeInline(node.content)
        case 'heading': {
            const level = Math.min(Math.max(Number(node.attrs?.level) || 2, 1), 6)
            return `${'#'.repeat(level)} ${serializeInline(node.content)}`
        }
        case 'blockquote': {
            const inner = (node.content ?? []).map(child => serializeBlock(child, listDepth)).join('\n\n')
            return inner
                .split('\n')
                .map(line => (line === '' ? '>' : `> ${line}`))
                .join('\n')
        }
        case 'bulletList':
            return serializeList(node, listDepth, false)
        case 'orderedList':
            return serializeList(node, listDepth, true)
        case 'horizontalRule':
            return '---'
        case 'codeBlock':
            return `\`\`\`\n${serializeInline(node.content)}\n\`\`\``
        default:
            return serializeInline(node.content)
    }
}

function serializeList(listNode, depth, ordered) {
    const indent = '  '.repeat(depth)
    const start = Number(listNode.attrs?.start) || 1
    const items = listNode.content ?? []

    return items
        .map((item, idx) => {
            const marker = ordered ? `${start + idx}. ` : '- '
            const children = item.content ?? []
            const lines = []
            children.forEach((child, childIdx) => {
                if (child.type === 'bulletList' || child.type === 'orderedList') {
                    lines.push(serializeBlock(child, depth + 1))
                } else {
                    const text = serializeBlock(child, depth)
                    if (childIdx === 0) {
                        lines.push(`${indent}${marker}${text}`)
                    } else {
                        lines.push(`${indent}  ${text}`)
                    }
                }
            })
            return lines.join('\n')
        })
        .join('\n')
}

function serializeInline(nodes) {
    if (!Array.isArray(nodes) || !nodes.length) {
        return ''
    }

    return nodes
        .map(node => {
            if (node.type === 'hardBreak') {
                return '\n'
            }
            if (node.type === 'mention') {
                return serializeMention(node.attrs)
            }
            if (node.type !== 'text') {
                return ''
            }
            return applyMarks(node.text ?? '', node.marks)
        })
        .join('')
}

function applyMarks(text, marks) {
    if (!Array.isArray(marks) || !marks.length) {
        return text
    }

    let result = text
    // Apply code first, then emphasis/strike, then link outermost
    const orderedMarks = [...marks].sort((a, b) => markOrder(a.type) - markOrder(b.type))
    for (const mark of orderedMarks) {
        switch (mark.type) {
            case 'code':
                result = `\`${result}\``
                break
            case 'bold':
                result = `**${result}**`
                break
            case 'italic':
                result = `*${result}*`
                break
            case 'strike':
                result = `~~${result}~~`
                break
            case 'link': {
                const href = mark.attrs?.href
                if (href) {
                    result = `[${result}](${href})`
                }
                break
            }
        }
    }
    return result
}

function markOrder(type) {
    switch (type) {
        case 'code': return 1
        case 'italic': return 2
        case 'bold': return 3
        case 'strike': return 4
        case 'link': return 5
        default: return 10
    }
}

export function markdownToHtml(markdown) {
    const raw = String(markdown ?? '').replace(/\r\n?/g, '\n').trim()
    if (!raw) {
        return ''
    }

    // Protect Kanka mention tokens before escaping/inline formatting so underscores or brackets aren't mangled
    const mentionPlaceholders = []
    const protectedText = raw.replace(MENTION_TOKEN_RE, (match) => {
        const token = `KANKAMENTION${mentionPlaceholders.length}TOKEN`
        mentionPlaceholders.push(escapeHtml(match))
        return token
    })

    const lines = protectedText.split('\n')
    const htmlBlocks = []
    let i = 0

    while (i < lines.length) {
        const line = lines[i]

        if (line.trim() === '') {
            i++
            continue
        }

        if (/^---+$/.test(line.trim())) {
            htmlBlocks.push('<hr>')
            i++
            continue
        }

        const headingMatch = line.match(/^(#{1,3})\s+(.*)$/)
        if (headingMatch) {
            const level = headingMatch[1].length
            htmlBlocks.push(`<h${level}>${formatInline(headingMatch[2])}</h${level}>`)
            i++
            continue
        }

        if (/^>\s?/.test(line)) {
            const quoteLines = []
            while (i < lines.length && /^>\s?/.test(lines[i])) {
                quoteLines.push(lines[i].replace(/^>\s?/, ''))
                i++
            }
            htmlBlocks.push(`<blockquote><p>${quoteLines.map(formatInline).join('<br>')}</p></blockquote>`)
            continue
        }

        if (/^[-*]\s+/.test(line)) {
            const items = []
            while (i < lines.length && /^[-*]\s+/.test(lines[i])) {
                items.push(`<li><p>${formatInline(lines[i].replace(/^[-*]\s+/, ''))}</p></li>`)
                i++
            }
            htmlBlocks.push(`<ul>${items.join('')}</ul>`)
            continue
        }

        if (/^\d+\.\s+/.test(line)) {
            const items = []
            while (i < lines.length && /^\d+\.\s+/.test(lines[i])) {
                items.push(`<li><p>${formatInline(lines[i].replace(/^\d+\.\s+/, ''))}</p></li>`)
                i++
            }
            htmlBlocks.push(`<ol>${items.join('')}</ol>`)
            continue
        }

        const paragraphLines = []
        while (
            i < lines.length
            && lines[i].trim() !== ''
            && !/^---+$/.test(lines[i].trim())
            && !/^(#{1,3})\s+/.test(lines[i])
            && !/^>\s?/.test(lines[i])
            && !/^[-*]\s+/.test(lines[i])
            && !/^\d+\.\s+/.test(lines[i])
        ) {
            paragraphLines.push(lines[i])
            i++
        }
        htmlBlocks.push(`<p>${paragraphLines.map(formatInline).join('<br>')}</p>`)
    }

    let html = htmlBlocks.join('')
    mentionPlaceholders.forEach((value, idx) => {
        html = html.replaceAll(`KANKAMENTION${idx}TOKEN`, value)
    })

    return html
}

function escapeHtml(text) {
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
}

function formatInline(text) {
    let escaped = escapeHtml(text)

    // Protect inline code spans first
    const codeTokens = []
    escaped = escaped.replace(/`([^`]+)`/g, (_, code) => {
        const token = `KANKACODE${codeTokens.length}TOKEN`
        codeTokens.push(`<code>${code}</code>`)
        return token
    })

    // Links [text](url) — allow only safe schemes
    escaped = escaped.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (full, label, href) => {
        if (!/^(https?:\/\/|mailto:|\/)/i.test(href)) {
            return full
        }
        return `<a href="${href}">${label}</a>`
    })

    escaped = escaped.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
    escaped = escaped.replace(/~~([^~]+)~~/g, '<s>$1</s>')
    escaped = escaped.replace(/(?<!\*)\*([^*]+)\*(?!\*)/g, '<em>$1</em>')

    codeTokens.forEach((value, idx) => {
        escaped = escaped.replaceAll(`KANKACODE${idx}TOKEN`, value)
    })

    return escaped
}

export function formatTypingLabel(typingUsers, trans = {}) {
    if (!Array.isArray(typingUsers) || !typingUsers.length) {
        return ''
    }
    const names = typingUsers.map(user => user.name).filter(Boolean)
    if (!names.length) {
        return ''
    }
    if (names.length === 1) {
        return (trans.typing_one || ':name is writing…').replace(':name', names[0])
    }
    const joined = names.slice(0, 3).join(', ') + (names.length > 3 ? ` +${names.length - 3}` : '')
    return (trans.typing_many || ':names are writing…').replace(':names', joined)
}
