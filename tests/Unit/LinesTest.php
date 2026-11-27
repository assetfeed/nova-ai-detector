<?php

namespace AssetFeed\NovaAiDetector\Tests\Unit;

use AssetFeed\NovaAiDetector\Lines;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The same cases as resources/js/__tests__ (core collectBlocks): the server's lines must equal the browser's.
 */
class LinesTest extends TestCase
{
    #[DataProvider('html')]
    public function test_html_gives_one_line_per_block(string $html, array $expected): void
    {
        $this->assertSame($expected, Lines::fromHtml($html));
    }

    public static function html(): array
    {
        return [
            'blocks in order' => ['<h2>Title</h2><p>One two</p>', ['Title', 'One two']],
            'nested list: the item keeps its own text, the inner item is a line' => ['<ul><li>Item <ul><li>Inner</li></ul></li></ul>', ['Item', 'Inner']],
            'text after a nested list is kept' => ['<ul><li>Before<ul><li>Inner</li></ul>After</li></ul>', ['Before After', 'Inner']],
            'br is a space' => ['<p>First<br>Second</p>', ['First Second']],
            'whitespace collapses, nbsp too' => ["<p>  a \n\t b&nbsp;&nbsp;c </p>", ['a b c']],
            'empty blocks are skipped' => ['<p></p><p>  </p><p>x</p>', ['x']],
            'inline markup is part of the line' => ['<p>A <b>bold</b> and <a href="#">link</a>.</p>', ['A bold and link.']],
            'scripts and images are dropped with their content' => ['<p>Hi<script>alert(1)</script><img alt="x"></p><style>p{}</style><div><iframe>no</iframe></div>', ['Hi']],
            'bare text outside blocks is not a line' => ['loose <b>text</b>', []],
            'table cells' => ['<table><tr><th>H</th><td>C</td></tr></table>', ['H', 'C']],
            'markup that is not valid' => ['<p>One<p>Two<div>Three', ['One', 'Two', 'Three']],
            'unicode' => ['<p>Café — naïve “quote”</p>', ['Café — naïve “quote”']],
            'empty' => ['', []],
        ];
    }

    public function test_plain_text_gives_one_line_per_non_empty_line(): void
    {
        $this->assertSame(['a <b>', 'second line'], Lines::fromPlain("a   <b>\r\n\n  second\tline \n"));
        $this->assertSame([], Lines::fromPlain(" \n "));
    }
}
