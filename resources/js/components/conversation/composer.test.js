import { strict as assert } from 'node:assert'
import { test } from 'node:test'
import { canSendToAudience, commandAtStart, hasWhisperAudience, popupPosition } from './composer.js'

test('recognizes private message intent even before there is a message body', () => {
    assert.deepEqual(commandAtStart('/w'), { type: 'whisper', private: true, hasSeparator: false, remainder: '' })
    assert.deepEqual(commandAtStart(' /WHISPER '), { type: 'whisper', private: true, hasSeparator: true, remainder: '' })
    assert.deepEqual(commandAtStart('/w\nKeep the [location:42] secret'), {
        type: 'whisper', private: true, hasSeparator: true, remainder: 'Keep the [location:42] secret',
    })
    assert.equal(commandAtStart('/whispering'), null)
    assert.equal(commandAtStart('Talk about /whisper'), null)
})

test('recognizes secret rolls, including when a slash roll wrapper is removed before sending', () => {
    assert.deepEqual(commandAtStart('/wroll 2d20kh1 Stealth'), {
        type: 'roll', private: true, hasSeparator: true, remainder: '2d20kh1 Stealth',
    })
    assert.equal(commandAtStart('/roll /r /wroll 1d20').private, true)
    assert.equal(commandAtStart('/wroll(1d20)').private, true)
    assert.equal(commandAtStart('/wroll').private, true)
    assert.equal(commandAtStart('/r 1d20 /wroll label').private, false)
    assert.equal(commandAtStart('/scene'), null)
})

test('a private send requires recipients, can never post a scene, and fails closed for stale recipients', () => {
    const targets = [{ id: 2 }, { id: 4 }]
    assert.equal(hasWhisperAudience([], targets), false)
    assert.equal(hasWhisperAudience([2, 9], targets), false)
    assert.equal(hasWhisperAudience([4, 2], targets), true)

    assert.equal(canSendToAudience({ isPrivate: false, pending: false, hasAudience: false, scene: true }), true)
    assert.equal(canSendToAudience({ isPrivate: false, pending: true, hasAudience: true }), false)
    assert.equal(canSendToAudience({ isPrivate: true, pending: false, hasAudience: true }), true)
    assert.equal(canSendToAudience({ isPrivate: true, pending: true, hasAudience: false }), false)
    assert.equal(canSendToAudience({ isPrivate: true, pending: true, hasAudience: true }), false)
    assert.equal(canSendToAudience({ isPrivate: true, pending: false, hasAudience: false }), false)
    assert.equal(canSendToAudience({ isPrivate: true, pending: false, hasAudience: true, scene: true }), false)
})

test('popover opens above the anchor, stays within screen, and falls below an anchor near the top', () => {
    assert.deepEqual(popupPosition({ left: 370, top: 550, bottom: 570 }, { left: 0, top: 0, width: 390, height: 600 }, 256), {
        left: '126px', top: '544px', transform: 'translateY(-100%)', width: '256px', maxHeight: '288px', visibility: 'visible',
    })
    assert.deepEqual(popupPosition({ left: 12, top: 130, bottom: 150 }, { left: 20, top: 100, width: 180, height: 200 }, 256), {
        left: '28px', top: '156px', transform: undefined, width: '164px', maxHeight: '136px', visibility: 'visible',
    })
})
