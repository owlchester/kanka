import assert from 'node:assert/strict'
import test from 'node:test'
import { groupedMessageIds, groupsWith, mergeMessages, readNewerMessages } from './thread.js'

const message = (id, seconds = 0, speaker = {}) => ({
    id,
    from_id: 1,
    user: null,
    entity: 'Speaker',
    entity_id: 1,
    created_at_iso: new Date(seconds * 1000).toISOString(),
    ...speaker,
})

test('merges overlapping pages in order without duplicating a locally sent message', () => {
    const posted = { ...message(4), message: 'Posted' }
    const fetched = { ...message(4), message: 'Fetched' }

    assert.deepEqual(mergeMessages([message(2), message(3), fetched], [message(1), posted]), [
        message(1), message(2), message(3), posted,
    ])
})

test('groups adjacent messages by the same known speaker up to five minutes apart', () => {
    assert.equal(groupsWith(message(2, 300), message(1)), true)
    assert.equal(groupsWith(message(2, 301), message(1)), false)
    assert.equal(groupsWith(message(2, 59, { entity_id: null, entity: null, user: 'Member' }), message(1)), false)
    assert.equal(groupsWith(message(2, 59, { entity: null }), message(1)), false)
    assert.equal(groupsWith(message(2, 59, { kind: 'narrator' }), message(1)), false)
    assert.equal(groupsWith(message(2, 59), message(1, 0, { kind: 'scene' })), false)
    assert.equal(groupsWith(message(2, 59), undefined), false)
    assert.equal(groupsWith(message(2, 59), message(1), 'letter'), false)
    assert.equal(groupsWith(message(2, 59), message(1), 'script'), false)
    assert.equal(groupsWith(message(2, 59, { kind: 'roll' }), message(1)), false)
    assert.equal(groupsWith(message(2, 59, { is_whisper: true }), message(1)), false)
    assert.equal(groupsWith(message(2, 59), message(1, 0, { is_whisper: true })), false)
    assert.equal(groupsWith(message(2, 59, { is_whisper: true }), message(1, 0, { is_whisper: true })), false)
    assert.equal(groupsWith(message(2, 59), message(1, 60)), false)
    assert.equal(groupsWith(message(2, 59, { created_at_iso: 'invalid' }), message(1)), false)
})

test('does not group across either an in-game date change or local midnight', () => {
    const beforeMidnight = new Date(2026, 8, 1, 23, 59).toISOString()
    const afterMidnight = new Date(2026, 8, 2, 0, 0).toISOString()

    assert.equal(groupsWith(message(2, 59, { in_game_date: '17 Spring' }), message(1)), false)
    assert.equal(groupsWith(message(2, 59), message(1, 0, { in_game_date: '17 Spring' })), false)
    assert.equal(groupsWith(message(2, 59, { in_game_date: '17 Spring' }), message(1, 0, { in_game_date: '17 Spring' })), true)
    assert.equal(groupsWith(message(2, 59, { in_game_date: '18 Spring' }), message(1, 0, { in_game_date: '17 Spring' })), false)
    assert.equal(groupsWith(message(2, 0, { created_at_iso: afterMidnight }), message(1, 0, { created_at_iso: beforeMidnight })), false)
})

test('marks follow-ups only within five minutes of the first message in each group', () => {
    const messages = [message(1), message(2, 240), message(3, 301), message(4, 310), message(5, 311, { kind: 'scene' }), message(6, 312)]

    assert.deepEqual([...groupedMessageIds(messages)], [2, 4])
    assert.deepEqual([...groupedMessageIds(messages, 'chat', 2)], [3, 4])
    assert.equal(groupedMessageIds(messages, 'letter').size, 0)
})

test('continues from the last received message when refreshing after a partially loaded page sequence', async () => {
    let cursor = 0
    let thread = []
    const load = async after => {
        if (after === 0) return { messages: [message(1), message(2)], more_newer: true }
        throw new Error('Refresh failed')
    }
    const receive = (messages, newest) => {
        thread = mergeMessages(thread, messages)
        cursor = newest
    }

    await assert.rejects(readNewerMessages(cursor, load, receive), /Refresh failed/)
    await readNewerMessages(cursor, async after => {
        assert.equal(after, 2)
        return { messages: [message(3)], more_newer: false }
    }, receive)
    assert.deepEqual(thread.map(item => item.id), [1, 2, 3])
})
