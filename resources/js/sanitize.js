/**
 * The field's value is the host app's HTML, shown inside the admin: only the text structure is kept. Scripts, styles, frames,
 * images and every attribute go, except an http(s), mailto or relative href on a link. Unknown tags are unwrapped, their text stays.
 */

const KEEP = new Set(['P', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'UL', 'OL', 'LI', 'BLOCKQUOTE', 'PRE', 'CODE', 'EM', 'I', 'STRONG', 'B', 'U', 'S', 'DEL', 'INS', 'SUB', 'SUP', 'MARK', 'SMALL', 'BR', 'HR', 'A', 'DIV', 'SPAN', 'TABLE', 'THEAD', 'TBODY', 'TFOOT', 'TR', 'TH', 'TD', 'CAPTION', 'DL', 'DT', 'DD', 'FIGURE', 'FIGCAPTION', 'ADDRESS'])
const DROP = new Set(['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'TEMPLATE', 'NOSCRIPT', 'SVG', 'MATH', 'FORM', 'INPUT', 'BUTTON', 'TEXTAREA', 'SELECT', 'LINK', 'META', 'BASE', 'IMG', 'VIDEO', 'AUDIO', 'CANVAS', 'PICTURE', 'SOURCE'])
const SAFE_HREF = /^(https?:|mailto:|\/(?![\/\\])|#)/i

function clean(parent) {
    for (const node of Array.from(parent.childNodes)) {
        if (node.nodeType === 3) {
            continue
        }

        if (node.nodeType !== 1 || DROP.has(node.tagName.toUpperCase())) {
            node.remove()
            continue
        }

        clean(node)

        if (!KEEP.has(node.tagName.toUpperCase())) {
            node.replaceWith(...Array.from(node.childNodes))
            continue
        }

        const href = node.tagName === 'A' ? node.getAttribute('href') : null

        for (const name of node.getAttributeNames()) {
            node.removeAttribute(name)
        }

        if (href && SAFE_HREF.test(href.trim())) {
            node.setAttribute('href', href.trim())
            node.setAttribute('target', '_blank')
            node.setAttribute('rel', 'noopener noreferrer')
        }
    }
}

/** The HTML with only the text structure left. */
export function sanitizeHtml(html) {
    const doc = new DOMParser().parseFromString(`<!DOCTYPE html><html><body>${html}</body></html>`, 'text/html')

    clean(doc.body)

    return doc.body.innerHTML
}

const escape = (s) => s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c])

/** Plain text as paragraphs: one per non-empty line. */
export function plainTextToHtml(text) {
    return String(text ?? '').split(/\r?\n/).map((line) => line.trim()).filter(Boolean).map((line) => `<p>${escape(line)}</p>`).join('')
}
