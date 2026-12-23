<?php

use App\Services\Entity\MarkdownExport\SpoilerConverter;
use App\Services\Search\SearchText;
use App\Services\SpoilerService;
use League\HTMLToMarkdown\HtmlConverter;

test('render converts inline ||spoiler|| syntax to spoiler spans', function () {
    expect(SpoilerService::render('<p>The butler ||did it||!</p>'))
        ->toBe('<p>The butler <span class="spoiler">did it</span>!</p>');
});

test('render supports multiple spoilers in the same paragraph', function () {
    expect(SpoilerService::render('<p>||First|| and ||second||</p>'))
        ->toBe('<p><span class="spoiler">First</span> and <span class="spoiler">second</span></p>');
});

test('render supports inline formatting and links inside spoilers', function () {
    expect(SpoilerService::render('<p>||<b>Lord</b> <a href="/characters/1">Voldemort</a>||</p>'))
        ->toBe('<p><span class="spoiler"><b>Lord</b> <a href="/characters/1">Voldemort</a></span></p>');
});

test('render skips code blocks, pre blocks, and html attributes', function () {
    expect(SpoilerService::render('<p title="a || b"><code>||not a spoiler||</code> <pre>||also not||</pre></p>'))
        ->toBe('<p title="a || b"><code>||not a spoiler||</code> <pre>||also not||</pre></p>');
});

test('render does not cross block boundaries', function () {
    expect(SpoilerService::render('<p>||open</p><p>close||</p>'))
        ->toBe('<p>||open</p><p>close||</p>');
});

test('render ignores empty or whitespace-only spoilers and unbalanced inline tags', function () {
    expect(SpoilerService::render('<p>||||</p>'))
        ->toBe('<p>||||</p>');

    expect(SpoilerService::render('<p>||   ||</p>'))
        ->toBe('<p>||   ||</p>');

    expect(SpoilerService::render('<p><b>||unbalanced</b>||</p>'))
        ->toBe('<p><b>||unbalanced</b>||</p>');
});

test('strip removes spoiler spans including nested spans and raw pipe spoilers', function () {
    $html = '<p>Public <span class="spoiler">secret <span class="inner">nested</span> text</span> and <span class="foo spoiler bar">also hidden</span> and ||raw secret||</p>';

    expect(SpoilerService::strip($html))
        ->toBe('<p>Public  and  and </p>');
});

test('strip preserves pipes inside code blocks', function () {
    expect(SpoilerService::strip('<p><code>a || b || c</code> ||secret||</p>'))
        ->toBe('<p><code>a || b || c</code> </p>');
});

test('SearchText::truncate excludes both html spoilers and pipe spoilers', function () {
    $html = '<p>Visible lore <span class="spoiler">hidden plot</span> and ||another secret|| end.</p>';

    expect(SearchText::truncate($html))
        ->toBe('Visible lore and end.');
});

test('SpoilerConverter converts spoiler spans to pipe syntax in markdown export', function () {
    $converter = new HtmlConverter;
    $converter->getConfig()->setOption('strip_tags', true);
    $converter->getEnvironment()->addConverter(new SpoilerConverter);

    expect($converter->convert('<p>Public <span class="spoiler">secret</span> and <span class="other">normal</span></p>'))
        ->toBe('Public ||secret|| and normal');
});
