import test from 'node:test'
import assert from 'node:assert/strict'
import { getSchema } from '@tiptap/core'
import StarterKit from '@tiptap/starter-kit'
import Link from '@tiptap/extension-link'
import { DOMParser as PMDOMParser } from '@tiptap/pm/model'
import { EditorState } from '@tiptap/pm/state'
import { Mention } from './Mention.ts'
import { MentionParser } from './MentionParser.ts'

const entity = {
    id: 123,
    name: 'Character',
    image: 'https://example.com/avatar.png',
    image_alt: 'Portrait',
    url: '/characters/123',
}
const schema = getSchema([
    StarterKit,
    Mention.configure({ resolveEntity: id => id === '123' ? entity : null }),
])
const mention = schema.nodes.mention

function roundTrip(attrs, tag = 'a[data-mention]') {
    const node = mention.create(attrs)
    const [element, htmlAttrs] = mention.spec.toDOM(node)
    const rule = mention.spec.parseDOM.find(rule => rule.tag === tag)
    assert.ok(rule, `Missing parse rule for ${tag}`)
    const parsedAttrs = rule.getAttrs({ getAttribute: name => htmlAttrs[name] ?? null })

    return { element, htmlAttrs, node: mention.create(parsedAttrs) }
}

test('mention HTML round trip preserves identity, custom label and config', () => {
    const result = roundTrip({
        id: '123',
        mention: 'character:123',
        name: 'Alias name',
        label: 'Custom label',
        config: 'alias:456|page:inventory',
        entity,
    })

    assert.equal(result.element, 'a')
    assert.equal(result.node.attrs.id, '123')
    assert.equal(result.node.attrs.mention, 'character:123')
    assert.equal(result.node.attrs.name, 'Alias name')
    assert.equal(result.node.attrs.label, 'Custom label')
    assert.equal(result.node.attrs.config, 'alias:456|page:inventory')
    assert.equal(result.node.attrs.entity, entity)
    assert.equal(result.node.attrs.image, entity.image)
    assert.equal(result.node.attrs.imageAlt, entity.image_alt)
    assert.equal(result.node.attrs.url, entity.url)
})

test('legacy span mentions remain supported', () => {
    const { node } = roundTrip({ id: '123', mention: 'character:123' }, 'span[data-mention]')

    assert.equal(node.attrs.mention, 'character:123')
    assert.equal(node.attrs.entity, entity)
})

test('recovers the entity ID from links saved by legacy editors', () => {
    const attrs = { 'data-mention': '[character:123]', 'data-name': 'Character' }
    const rule = mention.spec.parseDOM.find(rule => rule.tag === 'a[data-mention]')
    const node = mention.create(rule.getAttrs({ getAttribute: name => attrs[name] ?? null }))
    const [, output] = mention.spec.toDOM(node)

    assert.equal(node.attrs.id, '123')
    assert.equal(node.attrs.entity, entity)
    assert.equal(output['data-mention'], '[character:123]')
    assert.equal(output['data-id'], '123')
})

test('does not resolve a legacy post as an entity with the same ID', () => {
    const attrs = { 'data-mention': '[post:123]', 'data-name': 'Chapter' }
    const rule = mention.spec.parseDOM.find(rule => rule.tag === 'a[data-mention]')
    const node = mention.create(rule.getAttrs({ getAttribute: name => attrs[name] ?? null }))

    assert.equal(node.attrs.id, '123')
    assert.equal(node.attrs.entity, null)
    assert.equal(node.attrs.name, 'Chapter')
})

test('unknown mentions preserve their identity without trusting clipboard entity data', () => {
    const { node } = roundTrip({ id: '999', mention: 'location:999', name: 'Unknown location' })

    assert.equal(node.attrs.mention, 'location:999')
    assert.equal(node.attrs.name, 'Unknown location')
    assert.equal(node.attrs.entity, null)
})

test('a[data-mention] takes precedence over Link a[href] in ProseMirror DOMParser', () => {
    const schemaWithLink = getSchema([
        StarterKit.configure({ link: false }),
        Link.configure({ openOnClick: false, defaultProtocol: 'https', HTMLAttributes: { class: 'text-link' } }),
        Mention.configure({ resolveEntity: id => id === '123' ? entity : null }),
    ])
    const parser = PMDOMParser.fromSchema(schemaWithLink)
    const mentionRuleIndex = parser.rules.findIndex(rule => rule.tag === 'a[data-mention]' && rule.node === 'mention')
    const linkRuleIndex = parser.rules.findIndex(rule => rule.tag === 'a[href]' && rule.mark === 'link')

    assert.ok(mentionRuleIndex !== -1, 'Missing mention parseDOM rule')
    assert.ok(linkRuleIndex !== -1, 'Missing link parseDOM rule')
    assert.ok(mentionRuleIndex < linkRuleIndex, 'a[data-mention] must match before a[href]')
})

test('mention HTML round trip supports underscores, hyphens, and digits in type codes', () => {
    for (const typeCode of ['attribute_template', 'my_custom_type', 'my-custom-type', 'tier-1', '2nd-edition']) {
        const mentionCode = `${typeCode}:123`
        const { node, htmlAttrs } = roundTrip({
            id: '123',
            mention: mentionCode,
            name: 'Custom Entity',
            entity,
        })

        assert.equal(node.attrs.id, '123')
        assert.equal(node.attrs.mention, mentionCode)
        assert.equal(htmlAttrs['data-mention'], `[${mentionCode}]`)
    }
})

test('MentionParser converts mentions with underscores, hyphens, and digits while ignoring numeric timestamps', () => {
    const parserSchema = getSchema([
        StarterKit,
        Mention.configure({ resolveEntity: id => id === '123' ? entity : null }),
        MentionParser.configure({ entities: [entity] }),
    ])

    const plugin = MentionParser.config.addProseMirrorPlugins.call({
        options: { entities: [entity] },
    })[0]

    const emptyDoc = parserSchema.node('doc', null, [
        parserSchema.node('paragraph'),
    ])
    let state = EditorState.create({
        doc: emptyDoc,
        schema: parserSchema,
        plugins: [plugin],
    })

    const text = 'Check [attribute_template:123], [my_category:123], [my-category:123|Custom|page:inventory], [tier-1:123] at [12:30].'
    state = state.apply(state.tr.insertText(text, 1))

    const mentions = []
    let plainText = ''
    state.doc.descendants(node => {
        if (node.type.name === 'mention') {
            mentions.push({
                mention: node.attrs.mention,
                id: node.attrs.id,
                label: node.attrs.label,
                config: node.attrs.config,
            })
        } else if (node.isText) {
            plainText += node.text
        }
    })

    assert.deepEqual(mentions, [
        { mention: 'attribute_template:123', id: '123', label: '', config: null },
        { mention: 'my_category:123', id: '123', label: '', config: null },
        { mention: 'my-category:123', id: '123', label: 'Custom', config: 'page:inventory' },
        { mention: 'tier-1:123', id: '123', label: '', config: null },
    ])
    assert.ok(plainText.includes('[12:30]'))
})

test('MentionParser preserves inline marks on mention nodes and surrounding text', () => {
    const parserSchema = getSchema([
        StarterKit,
        Mention.configure({ resolveEntity: id => id === '123' ? entity : null }),
        MentionParser.configure({ entities: [entity] }),
    ])

    const plugin = MentionParser.config.addProseMirrorPlugins.call({
        options: { entities: [entity] },
    })[0]

    const boldMark = parserSchema.marks.bold.create()
    const doc = parserSchema.node('doc', null, [
        parserSchema.node('paragraph', null, [
            parserSchema.text('Before '),
            parserSchema.text('bold [note:123].', [boldMark]),
        ]),
    ])

    let state = EditorState.create({
        doc: parserSchema.node('doc', null, [parserSchema.node('paragraph')]),
        schema: parserSchema,
        plugins: [plugin],
    })

    state = state.apply(state.tr.replaceWith(0, state.doc.content.size, doc.content))

    const paragraph = state.doc.firstChild
    assert.equal(paragraph.childCount, 4)
    assert.equal(paragraph.child(0).text, 'Before ')
    assert.equal(paragraph.child(0).marks.length, 0)
    assert.equal(paragraph.child(1).text, 'bold ')
    assert.deepEqual(paragraph.child(1).marks.map(m => m.type.name), ['bold'])
    assert.equal(paragraph.child(2).type.name, 'mention')
    assert.equal(paragraph.child(2).attrs.mention, 'note:123')
    assert.deepEqual(paragraph.child(2).marks.map(m => m.type.name), ['bold'])
    assert.equal(paragraph.child(3).text, '.')
    assert.deepEqual(paragraph.child(3).marks.map(m => m.type.name), ['bold'])
})

test('Mention suggestion command preserves active marks at the start boundary and omits marks when unformatted', () => {
    const command = Mention.config.addOptions.call({ name: 'mention' }).suggestion.command
    const boldMark = schema.marks.bold.create()

    const createMockEditor = (doc) => {
        let inserted = null
        const state = EditorState.create({ doc, schema })
        const chain = () => ({
            focus: () => chain(),
            insertContentAt: (range, content) => {
                inserted = { range, content }
                return chain()
            },
            run: () => true,
        })
        return {
            state,
            view: { state },
            chain: () => chain(),
            getInserted: () => inserted,
        }
    }

    // Start boundary of a bold run: doc.resolve(range.from).marks() is empty,
    // while doc.nodeAt(range.from).marks has bold.
    const boldDoc = schema.node('doc', null, [
        schema.node('paragraph', null, [
            schema.text('hello '),
            schema.text('@foo', [boldMark]),
        ]),
    ])
    const boldEditor = createMockEditor(boldDoc)
    command({
        editor: boldEditor,
        range: { from: 7, to: 11 },
        props: { section: 'entities', mention: '[character:123]' },
    })

    assert.deepEqual(boldEditor.getInserted(), {
        range: { from: 7, to: 11 },
        content: [
            { type: 'text', text: '[character:123]', marks: [{ type: 'bold' }] },
            { type: 'text', text: ' ', marks: [{ type: 'bold' }] },
        ],
    })

    // Unformatted text: no marks property should be added.
    const plainDoc = schema.node('doc', null, [
        schema.node('paragraph', null, [
            schema.text('hello @foo'),
        ]),
    ])
    const plainEditor = createMockEditor(plainDoc)
    command({
        editor: plainEditor,
        range: { from: 7, to: 11 },
        props: { section: 'posts', inject: '[post:456]' },
    })

    assert.deepEqual(plainEditor.getInserted(), {
        range: { from: 7, to: 11 },
        content: [
            { type: 'text', text: '[post:456]' },
            { type: 'text', text: ' ' },
        ],
    })
})

test('MentionParser converts [post:123] into a mention node with post title without colliding with an entity of the same ID', () => {
    const post = { id: 123, type: 'post', name: 'Backstory', url: '/characters/1#post-123' }
    const parserSchema = getSchema([
        StarterKit,
        Mention.configure({
            resolveEntity: id => id === '123' ? entity : null,
            resolvePost: id => id === '123' ? post : null,
        }),
        MentionParser.configure({ entities: [entity, post] }),
    ])

    const plugin = MentionParser.config.addProseMirrorPlugins.call({
        options: { entities: [entity, post] },
    })[0]

    const doc = parserSchema.node('doc', null, [
        parserSchema.node('paragraph', null, [
            parserSchema.text('See [post:123] and [character:123].'),
        ]),
    ])

    let state = EditorState.create({
        doc: parserSchema.node('doc', null, [parserSchema.node('paragraph')]),
        schema: parserSchema,
        plugins: [plugin],
    })

    state = state.apply(state.tr.replaceWith(0, state.doc.content.size, doc.content))

    const mentions = []
    state.doc.descendants(node => {
        if (node.type.name === 'mention') {
            mentions.push(node)
        }
    })

    assert.equal(mentions.length, 2)
    assert.equal(mentions[0].attrs.mention, 'post:123')
    assert.equal(mentions[0].attrs.name, 'Backstory')
    assert.equal(mentions[0].attrs.entity, post)
    assert.equal(mentions[0].attrs.image, null)
    assert.equal(mentions[1].attrs.mention, 'character:123')
    assert.equal(mentions[1].attrs.name, 'Character')
    assert.equal(mentions[1].attrs.entity, entity)
})

test('Mention HTML round trip with resolvePost resolves posts without colliding with resolveEntity and renders newspaper icon', () => {
    const post = { id: 123, type: 'post', name: 'Chapter One', url: '/characters/1#post-123' }
    const postSchema = getSchema([
        StarterKit,
        Mention.configure({
            resolveEntity: id => id === '123' ? entity : null,
            resolvePost: id => id === '123' ? post : null,
        }),
    ])
    const postMention = postSchema.nodes.mention
    const node = postMention.create({
        id: '123',
        mention: 'post:123',
        name: 'Chapter One',
        entity: post,
        url: post.url,
    })

    const [element, htmlAttrs, spanContent] = postMention.spec.toDOM(node)
    assert.equal(element, 'a')
    assert.equal(htmlAttrs['data-mention'], '[post:123]')
    assert.equal(spanContent[2][0], 'i')
    assert.ok(spanContent[2][1].class.includes('fa-newspaper'))
    assert.equal(spanContent[3], 'Chapter One')

    const rule = postMention.spec.parseDOM.find(r => r.tag === 'a[data-mention]')
    const parsedAttrs = rule.getAttrs({ getAttribute: name => htmlAttrs[name] ?? null })
    const reparsed = postMention.create(parsedAttrs)
    assert.equal(reparsed.attrs.entity, post)
    assert.equal(reparsed.attrs.url, post.url)
    assert.equal(reparsed.attrs.image, null)
})
