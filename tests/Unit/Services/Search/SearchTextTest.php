<?php

use App\Services\Search\SearchText;

it('returns empty string for null or empty input', function () {
    expect(SearchText::truncate(null))->toBe('')
        ->and(SearchText::truncate(''))->toBe('');
});

it('separates block-level HTML tags with spaces', function () {
    expect(SearchText::truncate('<p>hello</p><p>world</p>'))->toBe('hello world')
        ->and(SearchText::truncate('<div>a</div><div>b</div>'))->toBe('a b')
        ->and(SearchText::truncate('line1<br>line2<br/>line3'))->toBe('line1 line2 line3')
        ->and(SearchText::truncate('<ul><li>one</li><li>two</li></ul>'))->toBe('one two');
});

it('preserves inline tags without introducing spaces', function () {
    expect(SearchText::truncate('<p><strong>Un</strong>known <a href="#">word</a>.</p>'))
        ->toBe('Unknown word.');
});

it('decodes HTML entities and normalizes whitespace', function () {
    expect(SearchText::truncate("<p>O&#39;Brien&nbsp;&amp;\t\nCo.</p>"))
        ->toBe("O'Brien & Co.");
});

it('enforces rawLimit before stripping and limit on resulting plain text', function () {
    $raw = '<p>' . str_repeat('a', 20) . '</p><p>' . str_repeat('b', 20) . '</p>';
    expect(SearchText::truncate($raw, limit: 50, rawLimit: 25))->toBe(str_repeat('a', 20));

    $multibyte = str_repeat('é', 10) . str_repeat('à', 10);
    expect(SearchText::truncate($multibyte, limit: 12))->toBe(str_repeat('é', 10) . 'àà');
});
