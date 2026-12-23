import assert from 'node:assert/strict'
import test from 'node:test'
import { docToMarkdown, formatTypingLabel, markdownToHtml, serializeMention } from './markdown.js'

test('serializes Kanka mention nodes without escaping brackets or losing labels/config', () => {
    assert.equal(serializeMention({ mention: 'character:42', name: 'Lyra' }), '[character:42]')
    assert.equal(serializeMention({ mention: '[character:42]', name: 'Lyra' }), '[character:42]')
    assert.equal(serializeMention({ mention: 'character:42', name: 'Lyra', label: 'Lyra' }), '[character:42]')
    assert.equal(serializeMention({ mention: 'character:42', name: 'Lyra', label: 'The Bard' }), '[character:42|The Bard]')
    assert.equal(serializeMention({ mention: 'character:42', name: 'Lyra', config: 'alias:9' }), '[character:42|alias:9]')
})

test('serializes TipTap JSON document to clean Markdown', () => {
    const doc = {
        type: 'doc',
        content: [
            {
                type: 'heading',
                attrs: { level: 2 },
                content: [{ type: 'text', text: 'Royal Decree' }],
            },
            {
                type: 'paragraph',
                content: [
                    { type: 'text', text: 'Meet ' },
                    { type: 'mention', attrs: { mention: 'character:7', name: 'Kael' } },
                    { type: 'text', text: ' with ' },
                    { type: 'text', text: 'caution', marks: [{ type: 'bold' }, { type: 'italic' }] },
                    { type: 'text', text: ' and ' },
                    { type: 'text', text: 'haste', marks: [{ type: 'strike' }] },
                    { type: 'text', text: '.' },
                ],
            },
            {
                type: 'blockquote',
                content: [
                    { type: 'paragraph', content: [{ type: 'text', text: 'Trust no one.' }] },
                ],
            },
            {
                type: 'bulletList',
                content: [
                    { type: 'listItem', content: [{ type: 'paragraph', content: [{ type: 'text', text: 'First' }] }] },
                    { type: 'listItem', content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Second' }] }] },
                ],
            },
        ],
    }

    assert.equal(docToMarkdown(doc), [
        '## Royal Decree',
        '',
        'Meet [character:7] with ***caution*** and ~~haste~~.',
        '',
        '> Trust no one.',
        '',
        '- First',
        '- Second',
    ].join('\n'))
})

test('preserves /me actions in docToMarkdown', () => {
    const doc = {
        type: 'doc',
        content: [
            {
                type: 'paragraph',
                content: [{ type: 'text', text: '/me draws a concealed dagger' }],
            },
        ],
    }

    assert.equal(docToMarkdown(doc), '/me draws a concealed dagger')
})

test('converts Markdown to safe HTML for TipTap hydration while preserving mentions', () => {
    const html = markdownToHtml('## Letter\n**Hello** *world* [character:12|Lady_Vane] <script>alert(1)</script>\n> A quote\n- One')

    assert.equal(
        html,
        '<h2>Letter</h2><p><strong>Hello</strong> <em>world</em> [character:12|Lady_Vane] &lt;script&gt;alert(1)&lt;/script&gt;</p><blockquote><p>A quote</p></blockquote><ul><li><p>One</p></li></ul>',
    )
})

test('formats typing indicator labels for one or many speakers', () => {
    const trans = { typing_one: ':name is writing…', typing_many: ':names are writing…' }
    assert.equal(formatTypingLabel([], trans), '')
    assert.equal(formatTypingLabel([{ userId: 1, name: 'Elara' }], trans), 'Elara is writing…')
    assert.equal(formatTypingLabel([{ userId: 1, name: 'Elara' }, { userId: 2, name: 'Kael' }], trans), 'Elara, Kael are writing…')
})
