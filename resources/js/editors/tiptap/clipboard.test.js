import test from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { runInNewContext } from 'node:vm'

// Exercise the component's actual handler without mounting the editor or its menus.
const source = readFileSync(new URL('./Tiptap.vue', import.meta.url), 'utf8')
const handler = source.match(/handlePaste: (\(view, event, slice\) => \{[\s\S]*?)\s*,\s*handleKeyDown:/)?.[1]
assert.ok(handler)

function paste(plainText, htmlText = '') {
    const inserted = []
    const handlePaste = runInNewContext(`(${handler})`, {
        props: {},
        editor: {
            value: {
                commands: {
                    insertContent: (content) => inserted.push(content),
                },
            },
        },
    })
    const handled = handlePaste({}, {
        clipboardData: {
            getData: (type) => type === 'text/html' ? htmlText : plainText,
        },
    }, {})

    return { handled, inserted }
}

test('rich text containing mentions is left to Tiptap instead of inserted as plain text', () => {
    const html = '<p><strong>Title</strong> [character:123]</p><table><tbody><tr><td><p>Cell</p></td></tr></tbody></table><p>Next paragraph</p>'

    assert.deepEqual(paste('Title [character:123]\nCell\nNext paragraph', html), {
        handled: false,
        inserted: [],
    })
})

test('plain-text mentions still use the mention fallback', () => {
    const text = 'Hello [character:123|Custom name|page:inventory]'

    assert.deepEqual(paste(text), {
        handled: true,
        inserted: [text],
    })
})

test('content without mentions is left to Tiptap for both clipboard formats', () => {
    for (const html of ['', '<p><em>Hello</em></p>']) {
        assert.deepEqual(paste('Hello', html), {
            handled: false,
            inserted: [],
        })
    }
})

test('plain-text clipboard serialization uses the mention identity rather than an undefined type', () => {
    const serializer = source.match(/const serializeMentionToText = (\(node: any\): string => \{[\s\S]*?)\s*const openLinkBubble/)?.[1]
    assert.ok(serializer)
    const serialize = runInNewContext(`(${serializer.replace('(node: any): string', '(node)')})`)

    assert.equal(serialize({ attrs: { id: '123', mention: 'character:123', config: 'page:inventory' } }), '[character:123|page:inventory]')
    assert.equal(serialize({ attrs: { id: null, mention: 'post:123' } }), '[post:123]')
    assert.equal(serialize({ attrs: { id: '123', mention: 'attribute_template:123' } }), '[attribute_template:123]')
    assert.equal(serialize({ attrs: { id: '123', mention: 'my-category:123', config: 'page:inventory' } }), '[my-category:123|page:inventory]')
    assert.equal(serialize({ attrs: { id: '123', mention: 'tier-1:123' } }), '[tier-1:123]')
})

test('plain-text paste handles underscores, hyphens, and digits in type codes while ignoring timestamps', () => {
    for (const text of [
        'Hello [attribute_template:123]',
        'Hello [my-category:123|Custom name|page:inventory]',
        'Hello [tier-1:123]',
    ]) {
        assert.deepEqual(paste(text), {
            handled: true,
            inserted: [text],
        })
    }

    assert.deepEqual(paste('Meeting at [12:30]'), {
        handled: false,
        inserted: [],
    })
})

test('parseMentionsFromContent extracts entity and post IDs for underscores, hyphens, and digits', () => {
    const parserFn = source.match(/const parseMentionsFromContent = (\(content: string\) => \{[\s\S]*?return \{ entityIds, postIds \}\s*\})/)?.[1]
    assert.ok(parserFn)
    const parseMentions = runInNewContext(`(${parserFn.replace('(content: string)', '(content)').replaceAll(': number[]', '')})`)

    const result = structuredClone(parseMentions('[attribute_template:10] [my-category:20] [tier-1:30] [post:40] [12:30]'))
    assert.deepEqual(result, {
        entityIds: [10, 20, 30],
        postIds: [40],
    })
})
