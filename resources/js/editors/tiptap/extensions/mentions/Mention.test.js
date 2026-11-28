import test from 'node:test'
import assert from 'node:assert/strict'
import { getSchema } from '@tiptap/core'
import StarterKit from '@tiptap/starter-kit'
import Link from '@tiptap/extension-link'
import { DOMParser as PMDOMParser } from '@tiptap/pm/model'
import { Mention } from './Mention.ts'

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
