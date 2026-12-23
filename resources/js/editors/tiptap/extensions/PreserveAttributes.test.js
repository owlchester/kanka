import test from 'node:test'
import assert from 'node:assert/strict'
import { getSchema } from '@tiptap/core'
import StarterKit from '@tiptap/starter-kit'
import { Div } from './Div.ts'
import { PreserveClass } from './PreserveClass.ts'
import { PreserveId } from './PreserveId.ts'
import { CustomLink } from './CustomLink.ts'

const schema = getSchema([
    StarterKit.configure({ link: false }),
    PreserveClass,
    PreserveId,
    Div,
    CustomLink.configure({
        openOnClick: false,
        defaultProtocol: 'https',
    }),
])

function mockElement(attrs) {
    return {
        getAttribute: name => (Object.hasOwn(attrs, name) ? attrs[name] : null),
        hasAttribute: name => Object.hasOwn(attrs, name) && attrs[name] !== null,
    }
}

function parseMarkAttrs(markType, attrs, tag = 'a[href]') {
    const rule = markType.spec.parseDOM.find(r => r.tag === tag)
    assert.ok(rule, `Missing parseDOM rule for ${tag}`)
    const el = mockElement(attrs)
    const base = typeof rule.getAttrs === 'function' ? rule.getAttrs(el) : {}
    assert.notEqual(base, false, 'Element was rejected by parseDOM')
    const parsed = { ...(base || {}) }
    for (const [attrName, attrSpec] of Object.entries(markType.spec.attrs)) {
        if (typeof attrSpec.parseHTML === 'function') {
            parsed[attrName] = attrSpec.parseHTML(el)
        } else if (attrName in (base || {})) {
            parsed[attrName] = base[attrName]
        }
    }
    return parsed
}

function parseNodeAttrs(nodeType, attrs, tag) {
    const rule = nodeType.spec.parseDOM.find(r => r.tag === tag)
    assert.ok(rule, `Missing parseDOM rule for ${tag}`)
    const el = mockElement(attrs)
    const base = typeof rule.getAttrs === 'function' ? rule.getAttrs(el) : {}
    assert.notEqual(base, false, 'Element was rejected by parseDOM')
    const parsed = { ...(base || {}) }
    for (const [attrName, attrSpec] of Object.entries(nodeType.spec.attrs)) {
        if (typeof attrSpec.parseHTML === 'function') {
            parsed[attrName] = attrSpec.parseHTML(el)
        }
    }
    return parsed
}

test('CustomLink preserves custom class and omits target, rel, and text-link', () => {
    const linkType = schema.marks.link
    const parsed = parseMarkAttrs(linkType, {
        href: '#unique-id1',
        class: 'easytabs-tab',
    })
    const mark = linkType.create(parsed)
    const [tag, htmlAttrs] = linkType.spec.toDOM(mark)

    assert.equal(tag, 'a')
    assert.equal(htmlAttrs.href, '#unique-id1')
    assert.equal(htmlAttrs.class, 'easytabs-tab')
    assert.equal(htmlAttrs.target, null)
    assert.equal(htmlAttrs.rel, null)
})

test('CustomLink defaults class to text-link when absent and omits target and rel', () => {
    const linkType = schema.marks.link
    const parsed = parseMarkAttrs(linkType, {
        href: 'https://example.com',
    })
    const mark = linkType.create(parsed)
    const [, htmlAttrs] = linkType.spec.toDOM(mark)

    assert.equal(htmlAttrs.href, 'https://example.com')
    assert.equal(htmlAttrs.class, 'text-link')
    assert.equal(htmlAttrs.target, null)
    assert.equal(htmlAttrs.rel, null)
})

test('CustomLink preserves explicit target and rel attributes', () => {
    const linkType = schema.marks.link
    const parsed = parseMarkAttrs(linkType, {
        href: 'https://example.com',
        target: '_blank',
        rel: 'noopener noreferrer',
    })
    const mark = linkType.create(parsed)
    const [, htmlAttrs] = linkType.spec.toDOM(mark)

    assert.equal(htmlAttrs.href, 'https://example.com')
    assert.equal(htmlAttrs.target, '_blank')
    assert.equal(htmlAttrs.rel, 'noopener noreferrer')
    assert.equal(htmlAttrs.class, 'text-link')
})

test('CustomLink mark created with only href renders class="text-link" without target or rel', () => {
    const linkType = schema.marks.link
    const mark = linkType.create({ href: 'https://example.com' })
    const [, htmlAttrs] = linkType.spec.toDOM(mark)

    assert.equal(htmlAttrs.href, 'https://example.com')
    assert.equal(htmlAttrs.class, 'text-link')
    assert.equal(htmlAttrs.target, null)
    assert.equal(htmlAttrs.rel, null)
})

test('PreserveId preserves id on div, heading, paragraph, and link and omits when absent', () => {
    const divAttrs = parseNodeAttrs(schema.nodes.div, { id: 'unique-id1', class: 'easytabs-content' }, 'div')
    const divNode = schema.nodes.div.create(divAttrs, schema.nodes.paragraph.create())
    const [, divHtml] = schema.nodes.div.spec.toDOM(divNode)
    assert.equal(divHtml.id, 'unique-id1')
    assert.equal(divHtml.class, 'easytabs-content')

    const divWithoutId = schema.nodes.div.create({}, schema.nodes.paragraph.create())
    const [, divNoIdHtml] = schema.nodes.div.spec.toDOM(divWithoutId)
    assert.equal(divNoIdHtml.id, undefined)

    const headingAttrs = parseNodeAttrs(schema.nodes.heading, { id: 'section-1' }, 'h1')
    const headingNode = schema.nodes.heading.create(headingAttrs)
    const [, headingHtml] = schema.nodes.heading.spec.toDOM(headingNode)
    assert.equal(headingHtml.id, 'section-1')

    const paraAttrs = parseNodeAttrs(schema.nodes.paragraph, { id: 'intro' }, 'p')
    const paraNode = schema.nodes.paragraph.create(paraAttrs)
    const [, paraHtml] = schema.nodes.paragraph.spec.toDOM(paraNode)
    assert.equal(paraHtml.id, 'intro')

    const linkAttrs = parseMarkAttrs(schema.marks.link, { href: '#unique-id1', id: 'tab-link-1' })
    const linkMark = schema.marks.link.create(linkAttrs)
    const [, linkHtml] = schema.marks.link.spec.toDOM(linkMark)
    assert.equal(linkHtml.id, 'tab-link-1')
})
