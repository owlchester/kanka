import test from 'node:test'
import assert from 'node:assert/strict'
import { recoverDraft } from './workspace.js'

const privateDraft = { body: 'Only for you', kind: 'message', speaker: 7, recipients: [2, 3] }

test('recovering a private draft requires the same audience and speaker', () => {
    const targets = [{ id: 2 }, { id: 3 }]
    const restored = recoverDraft(privateDraft, [{ id: 7 }], targets, false)
    assert.deepEqual(restored.recipients, [2, 3])
    assert.equal(restored.speaker, 7)
    assert.equal(restored.pending, false)

    const changed = recoverDraft(privateDraft, [{ id: 5 }], targets.slice(1), false)
    assert.equal(changed.speaker, null)
    assert.deepEqual(changed.recipients, [])
    assert.equal(changed.pending, true)
})

test('pending whisper stays private on reload and cannot be recovered as a public scene', () => {
    const saved = { ...privateDraft, recipients: [], pending: true }
    assert.equal(recoverDraft(saved, [], [], true).pending, true)
    assert.equal(recoverDraft({ ...saved, kind: 'scene' }, [], [], true), null)
})
