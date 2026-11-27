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

test('hrefs that leave the site are dropped, including backslash and protocol-relative ones', () => {
    for (const href of ['//evil.com', '/\\evil.com', 'javascript:alert(1)', ' data:text/html,x']) {
        assert.doesNotMatch(sanitizeHtml(`<a href="${href}">x</a>`), /href/, href)
    }
    assert.match(sanitizeHtml('<a href="/local/page">x</a>'), /href="\/local\/page"/)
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

// The same cases as tests/Unit/LinesTest.php: the browser's lines must equal the server's.
test('lines of sanitized markup equal the server-built lines', () => {
    const cases = [
        ['<h2>Title</h2><p>One two</p>', ['Title', 'One two']],
        ['<ul><li>Before<ul><li>Inner</li></ul>After</li></ul>', ['Before After', 'Inner']],
        ['<p>First<br>Second</p>', ['First Second']],
        ['<p>  a \n\t b\u00a0\u00a0c </p>', ['a b c']],
        ['<p></p><p>  </p><p>x</p>', ['x']],
        ['<p>Hi<script>alert(1)</script><img alt="x"></p><style>p{}</style><div><iframe>no</iframe></div>', ['Hi']],
        ['<table><tr><th>H</th><td>C</td></tr></table>', ['H', 'C']],
    ]

    for (const [html, expected] of cases) {
        const doc = new DOMParser().parseFromString(`<!DOCTYPE html><html><body><div id="r">${sanitizeHtml(html)}</div></body></html>`, 'text/html')

        assert.deepEqual(collectBlocks(doc.getElementById('r')).map((b) => b.text), expected, html)
    }
})
