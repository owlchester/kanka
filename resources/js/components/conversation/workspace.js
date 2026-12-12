// Preferences are optional: blocked storage should never prevent reading or posting.
export function readPreference(key) {
    try {
        return JSON.parse(localStorage.getItem(key))
    } catch {
        return null
    }
}

export function writePreference(key, value) {
    try {
        if (value == null) localStorage.removeItem(key)
        else localStorage.setItem(key, JSON.stringify(value))
    } catch {
        // Private browsing or storage quota exceeded.
    }
}

export function recoverDraft(saved, speakers, targets, memberMode) {
    if (!saved || typeof saved.body !== 'string' || !['message', 'narrator', 'scene'].includes(saved.kind)) return null
    if (!Array.isArray(saved.recipients)) return null
    const recipients = saved.recipients.filter(id => targets.some(target => target.id === id))
    const pending = saved.pending || recipients.length !== saved.recipients.length
    if (saved.kind === 'scene' && (pending || recipients.length)) return null
    const speaker = speakers.find(item => item.id === saved.speaker)?.id ?? null
    return {
        body: saved.body,
        date: typeof saved.date === 'string' ? saved.date : '',
        location: saved.kind === 'scene' ? saved.location : null,
        kind: saved.kind,
        speaker: memberMode ? null : speaker,
        // Do not silently narrow an audience or turn a private draft into a public post.
        recipients: pending ? [] : recipients,
        pending: Boolean(pending),
    }
}

export function matchingMessages(messages, query) {
    const term = query.trim().toLowerCase()
    if (!term) return messages
    return messages.filter(item => [item.message, item.entity, item.user, item.in_game_date, item.location?.name]
        .some(value => value?.toLowerCase().includes(term)))
}
