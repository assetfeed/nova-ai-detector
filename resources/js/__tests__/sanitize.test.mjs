import test from 'node:test'
import assert from 'node:assert/strict'
import { DOMParser } from 'linkedom'

globalThis.DOMParser = DOMParser

const { sanitizeHtml, plainTextToHtml } = await import('../sanitize.js')
const { collectBlocks, marksFor } = await import('../core/marks.js')

test('scripts, handlers, images and unsafe links are removed, text structure stays', () => {
    const out = sanitizeHtml('<p onclick="x()">Hi <b>there</b><script>alert(1)</script><img src=x onerror=y></p><a href="javascript:alert(1)">bad</a><a href="https://example.com/a">ok</a><custom-tag>kept</custom-tag>')

    assert.equal(out.replace(/<a [^>]*>ok<\/a>/, '<a OK>ok</a>'), '<p>Hi <b>there</b></p><a>bad</a><a OK>ok</a>kept')
    assert.match(out, /<a [^>]*href="https:\/\/example.com\/a"[^>]*>ok<\/a>/)
    assert.match(out, /rel="noopener noreferrer"/)
})

test('plain text becomes escaped paragraphs', () => {
    assert.equal(plainTextToHtml('a <b>\n\n second '), '<p>a &lt;b&gt;</p><p>second</p>')
})

test('lines and marks line up on the sanitized markup', () => {
    const doc = new DOMParser().parseFromString('<body><div id="r"><h2>Title</h2><p>One two three four five six seven eight nine ten eleven twelve</p><ul><li>Item <ul><li>Inner</li></ul></li></ul></div></body>', 'text/html')
    const blocks = collectBlocks(doc.getElementById('r'))

    assert.deepEqual(blocks.map((b) => b.text), ['Title', 'One two three four five six seven eight nine ten eleven twelve', 'Item', 'Inner'])

    const marks = marksFor(blocks, { status: 'ok', windows: [{ paragraphs: [1], verdict: 'AI', score: 0.9, words: 12 }] })

    assert.equal(marks.length, 1)
    assert.equal(marks[0].kind, 'ai')
})
