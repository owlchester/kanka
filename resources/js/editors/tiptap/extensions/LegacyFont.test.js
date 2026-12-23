import test from 'node:test'
import assert from 'node:assert/strict'
import { getSchema } from '@tiptap/core'
import StarterKit from '@tiptap/starter-kit'
import { CustomTextStyle, CustomColor, CustomHighlight } from './LegacyFont.ts'

const schema = getSchema([
    StarterKit.configure({ link: false }),
    CustomTextStyle,
    CustomColor,
    CustomHighlight.configure({ multicolor: true }),
])

function mockElement(tagName, attrs = {}, style = {}) {
    return {
        tagName: tagName.toUpperCase(),
        style,
        children: [],
        getAttribute: name => (Object.hasOwn(attrs, name) ? attrs[name] : null),
        hasAttribute: name => Object.hasOwn(attrs, name) && attrs[name] !== null,
    }
}

function parseMarkFromElement(markType, el) {
    const tag = el.tagName.toLowerCase()
    const rule = markType.spec.parseDOM.find(r => r.tag === tag)
    if (!rule) {
        return null
    }

    const base = typeof rule.getAttrs === 'function' ? rule.getAttrs(el) : {}
    if (base === false) {
        return null
    }

    const parsed = { ...(base || {}) }
    for (const [attrName, attrSpec] of Object.entries(markType.spec.attrs)) {
        if (typeof attrSpec.parseHTML === 'function') {
            parsed[attrName] = attrSpec.parseHTML(el)
        } else if (attrName in (base || {})) {
            parsed[attrName] = base[attrName]
        }
    }

    return markType.create(parsed)
}

test('parses <font color="#ff0000"> into textStyle mark and renders as <span style="color: #ff0000">', () => {
    const el = mockElement('font', { color: '#ff0000' })
    const mark = parseMarkFromElement(schema.marks.textStyle, el)

    assert.ok(mark, 'Expected textStyle mark to be created for <font color="#ff0000">')
    assert.equal(mark.attrs.color, '#ff0000')

    const [tag, htmlAttrs] = schema.marks.textStyle.spec.toDOM(mark)
    assert.equal(tag, 'span')
    assert.equal(htmlAttrs.style, 'color: #ff0000')

    // Should not create a highlight mark when there is no background-color
    assert.equal(parseMarkFromElement(schema.marks.highlight, el), null)
})

test('prefers inline style color over legacy color attribute on <font>', () => {
    const el = mockElement('font', { color: '#ff0000', style: 'color: #00aa00' })
    const mark = parseMarkFromElement(schema.marks.textStyle, el)

    assert.ok(mark)
    assert.equal(mark.attrs.color, '#00aa00')

    const [tag, htmlAttrs] = schema.marks.textStyle.spec.toDOM(mark)
    assert.equal(tag, 'span')
    assert.equal(htmlAttrs.style, 'color: #00aa00')
})

test('parses <font style="background-color: yellow"> into highlight mark without empty textStyle mark', () => {
    const el = mockElement('font', { style: 'background-color: yellow' })

    assert.equal(parseMarkFromElement(schema.marks.textStyle, el), null)

    const highlight = parseMarkFromElement(schema.marks.highlight, el)
    assert.ok(highlight, 'Expected highlight mark to be created for <font style="background-color: yellow">')
    assert.equal(highlight.attrs.color, 'yellow')

    const [tag, htmlAttrs] = schema.marks.highlight.spec.toDOM(highlight)
    assert.equal(tag, 'mark')
    assert.equal(htmlAttrs['data-color'], 'yellow')
    assert.equal(htmlAttrs.style, 'background-color: yellow; color: inherit')
})

test('parses both text color and background color on the same <font> element', () => {
    const el = mockElement('font', { color: '#ff0000', style: 'background-color: #ffff00' })

    const textStyle = parseMarkFromElement(schema.marks.textStyle, el)
    const highlight = parseMarkFromElement(schema.marks.highlight, el)

    assert.ok(textStyle)
    assert.equal(textStyle.attrs.color, '#ff0000')
    assert.ok(highlight)
    assert.equal(highlight.attrs.color, '#ffff00')
})

test('ignores bare or empty <font> tags without creating empty marks', () => {
    for (const el of [
        mockElement('font', {}),
        mockElement('font', { color: '' }),
        mockElement('font', { color: '   ' }),
    ]) {
        assert.equal(parseMarkFromElement(schema.marks.textStyle, el), null)
        assert.equal(parseMarkFromElement(schema.marks.highlight, el), null)
    }
})

test('continues parsing standard <span style="color: ..."> and <mark> elements', () => {
    const span = mockElement('span', { style: 'color: #123456' })
    const textStyle = parseMarkFromElement(schema.marks.textStyle, span)
    assert.ok(textStyle)
    assert.equal(textStyle.attrs.color, '#123456')

    const markEl = mockElement('mark', { 'data-color': '#ffee00', style: 'background-color: #ffee00; color: inherit' })
    const highlight = parseMarkFromElement(schema.marks.highlight, markEl)
    assert.ok(highlight)
    assert.equal(highlight.attrs.color, '#ffee00')
})
