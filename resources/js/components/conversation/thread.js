export function mergeMessages(existing, incoming) {
    const messages = new Map(existing.map(message => [message.id, message]))
    for (const message of incoming) messages.set(message.id, message)
    return [...messages.values()].sort((first, second) => first.id - second.id)
}

export function groupsWith(message, previous, styleMode = 'chat') {
    if (styleMode !== 'chat') return false
    if (!message || !previous) return false
    if ((message.kind && message.kind !== 'message') || (previous.kind && previous.kind !== 'message')) return false
    if ((!message.user && !message.entity) || (!previous.user && !previous.entity)) return false
    if (message.from_id !== previous.from_id || message.entity_id !== previous.entity_id) return false
    return Math.abs(Date.parse(message.created_at_iso) - Date.parse(previous.created_at_iso)) < 60_000
}

export async function readNewerMessages(cursor, load, receive) {
    let page
    do {
        page = await load(cursor)
        if (!page.messages.length) return
        cursor = page.messages.at(-1).id
        await receive(page.messages, cursor)
    } while (page.more_newer)
}

export function formatTranscript(title, messages) {
    const lines = [`# ${title || 'Conversation'}`, '']

    for (const msg of messages) {
        const dateSuffix = msg.in_game_date ? ` *(${msg.in_game_date})*` : ''

        if (msg.kind === 'scene') {
            const locationSuffix = msg.location?.name ? ` — ${msg.location.name}` : ''
            lines.push(`## ${msg.message}${locationSuffix}${dateSuffix}`, '')
            continue
        }

        if (msg.kind === 'narrator') {
            lines.push(`> *${msg.message}*${dateSuffix}`, '')
            continue
        }

        const speaker = msg.entity ?? msg.user ?? 'Unknown'
        const body = msg.is_action ? `*${speaker} ${msg.message.replace(/^\s*\/me\s+/, '')}*` : msg.message
        if (msg.is_action) {
            lines.push(`${body}${dateSuffix}`, '')
        } else {
            lines.push(`**${speaker}**${dateSuffix}: ${body}`, '')
        }
    }

    return lines.join('\n').trimEnd() + '\n'
}
