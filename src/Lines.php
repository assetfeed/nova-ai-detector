<?php

namespace AssetFeed\NovaAiDetector;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * The lines the detector gets: one per block of the text, the same ones the browser builds from the shown markup
 * (resources/js/core/marks.js collectBlocks). The detector's windows number these lines, so both sides must agree.
 */
final class Lines
{
    private const BLOCKS = ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'li', 'blockquote', 'td', 'th', 'div', 'pre', 'dt', 'dd', 'figcaption', 'caption', 'address'];

    // What the browser's sanitizer removes with its content (resources/js/sanitize.js).
    private const DROPPED = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base', 'img', 'video', 'audio', 'canvas', 'picture', 'source'];

    /**
     * @return list<string>
     */
    public static function fromHtml(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }

        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);

        try {
            $document->loadHTML('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $body = $document->getElementsByTagName('body')->item(0);
        $lines = [];

        if ($body !== null) {
            self::walk($body, $lines);
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    public static function fromPlain(string $text): array
    {
        $lines = array_map(self::collapse(...), preg_split('/\R/u', $text) ?: []);

        return array_values(array_filter($lines, static fn (string $line) => $line !== ''));
    }

    /**
     * @param  list<string>  $lines
     */
    private static function walk(DOMNode $parent, array &$lines): void
    {
        foreach ($parent->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROPPED, true)) {
                continue;
            }

            if (in_array($tag, self::BLOCKS, true)) {
                $text = self::collapse(self::ownText($child));

                if ($text !== '') {
                    $lines[] = $text;
                }
            }

            self::walk($child, $lines);
        }
    }

    /**
     * The block's own text: everything in it except the blocks nested in it, which are lines of their own. A <br> and a
     * nested block leave a space.
     */
    private static function ownText(DOMNode $node): string
    {
        $out = '';

        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $out .= $child->data;
            } elseif ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (in_array($tag, self::DROPPED, true)) {
                    continue;
                }

                $out .= $tag === 'br' || in_array($tag, self::BLOCKS, true) ? ' ' : self::ownText($child);
            }
        }

        return $out;
    }

    private static function collapse(string $text): string
    {
        return trim(preg_replace('/[\s\x{00A0}\x{FEFF}]+/u', ' ', $text) ?? '');
    }
}
