import test from 'node:test'
import assert from 'node:assert/strict'
import { copyToClipboard } from './copyToClipboard.js'

function mockDom({ execResult = true, execThrows = false } = {}) {
    let removed = false
    const textArea = {
        value: '',
        style: {},
        select() {},
        remove() { removed = true },
    }
    globalThis.document = {
        body: { append() {} },
        createElement: () => textArea,
        execCommand: () => {
            if (execThrows) throw new Error('denied')
            return execResult
        },
    }
    return { isRemoved: () => removed }
}

function setNavigator(value) {
    Object.defineProperty(globalThis, 'navigator', { value, configurable: true })
}

test('returns true when navigator.clipboard.writeText succeeds', async () => {
    globalThis.window = { isSecureContext: true }
    globalThis.document = { body: {} }
    setNavigator({ clipboard: { writeText: async () => {} } })
    assert.equal(await copyToClipboard('name=Rowan'), true)
})

test('returns false when navigator.clipboard.writeText is denied', async () => {
    globalThis.window = { isSecureContext: true }
    globalThis.document = { body: {} }
    setNavigator({ clipboard: { writeText: async () => { throw new Error('NotAllowedError') } } })
    assert.equal(await copyToClipboard('name=Rowan'), false)
})

test('returns accurate status on execCommand fallback and cleans up textarea', async () => {
    globalThis.window = { isSecureContext: false }
    setNavigator({})

    const okDom = mockDom({ execResult: true })
    assert.equal(await copyToClipboard('name=Rowan'), true)
    assert.equal(okDom.isRemoved(), true)

    const failDom = mockDom({ execResult: false })
    assert.equal(await copyToClipboard('name=Rowan'), false)
    assert.equal(failDom.isRemoved(), true)

    const throwDom = mockDom({ execThrows: true })
    assert.equal(await copyToClipboard('name=Rowan'), false)
    assert.equal(throwDom.isRemoved(), true)
})

test('other clipboard callers check boolean status and avoid false success toasts', async () => {
    const fs = await import('node:fs')
    for (const file of [
        './CampaignShareModal.vue',
        '../gallery/Gallery.vue',
        '../gallery/components/ImageInspector.vue',
        '../clipboard.js',
    ]) {
        const content = fs.readFileSync(new URL(file, import.meta.url), 'utf8')
        assert.match(content, /await copyToClipboard\(/)
        assert.match(content, /'error'/)
    }
})
