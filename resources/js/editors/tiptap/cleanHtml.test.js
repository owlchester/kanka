import test from 'node:test'
import assert from 'node:assert/strict'
import { stripEmptyHeadings } from './cleanHtml.ts'

test('strips empty headings with whitespace and inline styles while keeping populated headings', () => {
    const input = [
        '<hr>',
        '<div>',
        '    <h5 style="background-color: unset;">',
        '    </h5>',
        '    <h5>',
        '    </h5>',
        '    <h5>',
        '    </h5>',
        '    <h5>',
        '    </h5>',
        '    <h3><span style="color: rgb(57, 132, 198);"><strong>Level 3: Safe Poison Use</strong></span>',
        '</h3>',
        '</div>',
    ].join('\n')

    const output = stripEmptyHeadings(input)

    assert.ok(!output.includes('<h5'), 'Expected all empty <h5> tags to be removed')
    assert.ok(output.includes('<hr>'))
    assert.ok(output.includes('<h3><span style="color: rgb(57, 132, 198);"><strong>Level 3: Safe Poison Use</strong></span>\n</h3>'))
})

test('strips headings that only contain empty inline formatting wrappers', () => {
    const input = '<h2><b><font color="#ff0000">  </font></b></h2><p>Body</p>'
    assert.equal(stripEmptyHeadings(input), '<p>Body</p>')
})

test('preserves headings with id or class attributes', () => {
    const input = '<h5 id="anchor"></h5><h4 class="divider"> </h4><h5></h5>'
    assert.equal(stripEmptyHeadings(input), '<h5 id="anchor"></h5><h4 class="divider"> </h4>')
})

test('preserves headings containing icons, images, or explicit line breaks', () => {
    const input = [
        '<h5><i class="fa-regular fa-star"></i></h5>',
        '<h3><img src="banner.png"></h3>',
        '<h4><br></h4>',
    ].join('')

    assert.equal(stripEmptyHeadings(input), input)
})

test('preserves empty paragraphs and empty divs', () => {
    const input = '<p></p><div></div><p><br></p>'
    assert.equal(stripEmptyHeadings(input), input)
})

test('does not touch empty headings inside code or pre blocks', () => {
    const input = '<pre><code><h5></h5></code></pre><h5></h5>'
    assert.equal(stripEmptyHeadings(input), '<pre><code><h5></h5></code></pre>')
})
