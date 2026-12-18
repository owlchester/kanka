<?php

namespace App\Services\Search;

use App\Services\SpoilerService;

class SearchText
{
    public static function truncate(?string $html, int $limit = 50000, int $rawLimit = 500000): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        $text = mb_substr($html, 0, $rawLimit);
        $text = SpoilerService::strip($text);

        // Replace block-level tags with spaces so </p><p> doesn't concatenate words,
        // without splitting inline formatting like <b>Un</b>known or <a>foo</a>.
        $text = preg_replace(
            '#</?(?:p|div|li|h[1-6]|td|th|tr|blockquote|pre|br|hr|section|article|dt|dd)\b[^>]*>#i',
            ' ',
            $text
        ) ?? $text;

        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);

        return mb_substr($text, 0, $limit);
    }
}
