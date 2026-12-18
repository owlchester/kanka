import test from 'node:test'
import assert from 'node:assert/strict'
import { getSchema } from '@tiptap/core'
import StarterKit from '@tiptap/starter-kit'
import { EditorState } from '@tiptap/pm/state'
import { Spoiler, spoilerInputRegex, hydrateSpoilers, serializeSpoilers } from './Spoiler.ts'
import { Mention } from './mentions/Mention.ts'
import { MentionParser } from './mentions/MentionParser.ts'

const schema = getSchema([
    StarterKit,
    Spoiler,
])

test('spoiler mark HTML round trip preserves span.spoiler', () => {
    const spoilerMark = schema.marks.spoiler
    const [tag, attrs, hole] = spoilerMark.spec.toDOM(spoilerMark.create())

    assert.equal(tag, 'span')
    assert.equal(attrs.class, 'spoiler')
    assert.equal(hole, 0)

    const parseRules = spoilerMark.spec.parseDOM
    assert.equal(parseRules[0].tag, 'span.spoiler')
})

test('spoilerInputRegex matches ||text|| and rejects |||text|| or empty/whitespace', () => {
    const match = spoilerInputRegex.exec('Hello ||secret text||')
    assert.ok(match)
    assert.equal(match[1], 'secret text')

    const singleChar = spoilerInputRegex.exec('||x||')
    assert.ok(singleChar)
    assert.equal(singleChar[1], 'x')

    assert.equal(spoilerInputRegex.exec('|||triple||'), null)
    assert.equal(spoilerInputRegex.exec('||||'), null)
    assert.equal(spoilerInputRegex.exec('||   ||'), null)
})

test('spoiler mark can be toggled on a ProseMirror document', () => {
    const spoilerMark = schema.marks.spoiler
    const doc = schema.node('doc', null, [
        schema.node('paragraph', null, [schema.text('secret', [spoilerMark.create()])]),
    ])

    const state = EditorState.create({ doc, schema })
    const textNode = state.doc.firstChild.firstChild
    assert.equal(textNode.marks.length, 1)
    assert.equal(textNode.marks[0].type.name, 'spoiler')
})

test('hydrateSpoilers converts inline ||text|| and skips code, attributes, blocks, empty, and unbalanced tags', () => {
    assert.equal(
        hydrateSpoilers('<p>The butler ||did it|| and ||ran||!</p>'),
        '<p>The butler <span class="spoiler">did it</span> and <span class="spoiler">ran</span>!</p>',
    )

    assert.equal(
        hydrateSpoilers('<p>||<strong>Bold</strong> [character:123]||</p>'),
        '<p><span class="spoiler"><strong>Bold</strong> [character:123]</span></p>',
    )

    assert.equal(
        hydrateSpoilers('<p title="a || b"><code>||code||</code> <pre>||pre||</pre></p>'),
        '<p title="a || b"><code>||code||</code> <pre>||pre||</pre></p>',
    )

    assert.equal(
        hydrateSpoilers('<p>||open</p><p>close||</p>'),
        '<p>||open</p><p>close||</p>',
    )

    assert.equal(hydrateSpoilers('<p>||||</p>'), '<p>||||</p>')
    assert.equal(hydrateSpoilers('<p>||   ||</p>'), '<p>||   ||</p>')
    assert.equal(hydrateSpoilers('<p><b>||unbalanced</b>||</p>'), '<p><b>||unbalanced</b>||</p>')
})

test('serializeSpoilers converts span.spoiler back to ||text|| and preserves non-spoiler spans', () => {
    assert.equal(
        serializeSpoilers('<p>Public <span class="spoiler">secret</span> end</p>'),
        '<p>Public ||secret|| end</p>',
    )

    assert.equal(
        serializeSpoilers('<p><span class="spoiler">nested <span class="inner">span</span> inside</span></p>'),
        '<p>||nested <span class="inner">span</span> inside||</p>',
    )

    assert.equal(
        serializeSpoilers('<p><span class="spoiler">one</span> and <span class="spoiler">two</span></p>'),
        '<p>||one|| and ||two||</p>',
    )

    assert.equal(
        serializeSpoilers('<p><span class="other">untouched</span></p>'),
        '<p><span class="other">untouched</span></p>',
    )

    assert.equal(
        serializeSpoilers('<p><span class="extra spoiler" data-x="1">kept</span></p>'),
        '<p><span class="extra" data-x="1">||kept||</span></p>',
    )

    const original = '<p>Hello ||<strong>world</strong>|| and ||second||!</p>'
    assert.equal(serializeSpoilers(hydrateSpoilers(original)), original)
})

test('MentionParser preserves spoiler mark when converting [character:123] inside a spoiler', () => {
    const entity = { id: 123, name: 'Aeloria', type: 'character', url: '/characters/123' }
    const parserExt = MentionParser.configure({ entities: [entity] })
    const mentionExt = Mention.configure({ resolveEntity: id => id === '123' ? entity : null })
    const fullSchema = getSchema([StarterKit, Spoiler, mentionExt, parserExt])

    const spoilerMark = fullSchema.marks.spoiler.create()
    const doc = fullSchema.node('doc', null, [
        fullSchema.node('paragraph', null, [fullSchema.text('[character:123]', [spoilerMark])]),
    ])

    let state = EditorState.create({
        doc,
        schema: fullSchema,
        plugins: parserExt.config.addProseMirrorPlugins.call({ options: { entities: [entity] } }),
    })

    // Trigger appendTransaction with a docChanged transaction
    const tr = state.tr.insertText(' ', state.doc.content.size - 1)
    state = state.apply(tr)

    const firstNode = state.doc.firstChild.firstChild
    assert.equal(firstNode.type.name, 'mention')
    assert.equal(firstNode.marks.length, 1)
    assert.equal(firstNode.marks[0].type.name, 'spoiler')
})
