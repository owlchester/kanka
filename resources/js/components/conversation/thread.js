export function mergeMessages(existing, incoming) {
    const messages = new Map(existing.map(message => [message.id, message]))
    for (const message of incoming) messages.set(message.id, message)
    return [...messages.values()].sort((first, second) => first.id - second.id)
}

export function groupsWith(message, previous, styleMode = 'chat') {
    if (styleMode !== 'chat') return false
    if (!message || !previous) return false
    if (message.is_whisper || previous.is_whisper) return false
    if ((message.kind && message.kind !== 'message') || (previous.kind && previous.kind !== 'message')) return false
    if ((!message.user && !message.entity) || (!previous.user && !previous.entity)) return false
    if (message.from_id !== previous.from_id || message.entity_id !== previous.entity_id) return false
    if ((message.in_game_date || null) !== (previous.in_game_date || null)) return false
    if (!message.created_at_iso || !previous.created_at_iso) return false
    const date = new Date(message.created_at_iso)
    const previousDate = new Date(previous.created_at_iso)
    const elapsed = date - previousDate
    return elapsed >= 0 && elapsed <= 5 * 60_000 && date.toDateString() === previousDate.toDateString()
}

export function groupedMessageIds(messages, styleMode = 'chat', firstUnread = null) {
    const grouped = new Set()
    if (styleMode !== 'chat') return grouped

    let first
    for (const message of messages) {
        if (message.id !== firstUnread && groupsWith(message, first, styleMode)) {
            grouped.add(message.id)
        } else {
            first = message
        }
    }
    return grouped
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
