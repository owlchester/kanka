<?php

namespace App\Services;

class SpoilerService
{
    /**
     * Void HTML elements that do not have closing tags.
     *
     * @var array<string, true>
     */
    private const array VOID_TAGS = [
        'area' => true,
        'base' => true,
        'br' => true,
        'col' => true,
        'embed' => true,
        'hr' => true,
        'img' => true,
        'input' => true,
        'link' => true,
        'meta' => true,
        'param' => true,
        'source' => true,
        'track' => true,
        'wbr' => true,
    ];

    /**
     * Convert inline ||spoiler|| syntax into <span class="spoiler">...</span>.
     */
    public static function render(string $html): string
    {
        if ($html === '' || ! str_contains($html, '||')) {
            return $html;
        }

        return self::transformPipes($html, strip: false);
    }

    /**
     * Remove <span class="spoiler">...</span> elements and inline ||spoiler|| syntax.
     */
    public static function strip(string $html): string
    {
        if ($html === '') {
            return '';
        }

        if (stripos($html, 'spoiler') !== false) {
            $html = self::stripSpoilerSpans($html);
        }

        if (str_contains($html, '||')) {
            $html = self::transformPipes($html, strip: true);
        }

        return $html;
    }

    /**
     * Remove <span class="...spoiler...">...</span> blocks while respecting nested <span> tags.
     */
    protected static function stripSpoilerSpans(string $html): string
    {
        $pattern = '/<span\b[^>]*\bclass\s*=\s*(["\'])([^"\']*)\1[^>]*>/i';
        $offset = 0;

        while (preg_match($pattern, $html, $match, PREG_OFFSET_CAPTURE, $offset)) {
            $openStart = $match[0][1];
            $openEnd = $openStart + strlen($match[0][0]);
            $classes = preg_split('/\s+/', trim($match[2][0])) ?: [];

            if (! in_array('spoiler', $classes, true)) {
                $offset = $openEnd;

                continue;
            }

            $depth = 1;
            $cursor = $openEnd;
            $closeEnd = null;

            while (preg_match('/<(\/?)span\b[^>]*>/i', $html, $spanMatch, PREG_OFFSET_CAPTURE, $cursor)) {
                $isClosing = $spanMatch[1][0] === '/';
                $cursor = $spanMatch[0][1] + strlen($spanMatch[0][0]);

                if ($isClosing) {
                    $depth--;
                    if ($depth === 0) {
                        $closeEnd = $cursor;
                        break;
                    }
                } else {
                    $depth++;
                }
            }

            if ($closeEnd === null) {
                // Unclosed <span class="spoiler">; stop advancing past it to avoid infinite loop.
                $offset = $openEnd;

                continue;
            }

            $html = substr($html, 0, $openStart) . substr($html, $closeEnd);
            $offset = $openStart;
        }

        return $html;
    }

    /**
     * Render or strip inline ||...|| pairs without crossing block boundaries or touching code/pre/attributes.
     */
    protected static function transformPipes(string $html, bool $strip): string
    {
        $tokens = preg_split(
            '~(<(?:code\b[^>]*>.*?</code|pre\b[^>]*>.*?</pre|script\b[^>]*>.*?</script|style\b[^>]*>.*?</style)\s*>|<[^>]+>)~is',
            $html,
            -1,
            PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY
        );

        if ($tokens === false) {
            return $html;
        }

        $output = '';
        $segment = [];

        foreach ($tokens as $token) {
            if (self::isIgnoredBlock($token) || self::isBlockBoundaryTag($token)) {
                if ($segment !== []) {
                    $output .= self::processInlineSegment($segment, $strip);
                    $segment = [];
                }
                $output .= $token;

                continue;
            }

            $segment[] = $token;
        }

        if ($segment !== []) {
            $output .= self::processInlineSegment($segment, $strip);
        }

        return $output;
    }

    protected static function isIgnoredBlock(string $token): bool
    {
        return (bool) preg_match('/^<(?:code|pre|script|style)\b/i', $token);
    }

    protected static function isBlockBoundaryTag(string $token): bool
    {
        return (bool) preg_match(
            '/^<\/?(?:p|div|li|ul|ol|h[1-6]|td|th|tr|table|thead|tbody|tfoot|blockquote|pre|br|hr|section|article|details|summary|dt|dd)\b/i',
            $token
        );
    }

    protected static function isHtmlTag(string $token): bool
    {
        return str_starts_with($token, '<') && str_ends_with($token, '>');
    }

    /**
     * @param  array<int, string>  $tokens
     */
    protected static function processInlineSegment(array $tokens, bool $strip): string
    {
        $segmentHtml = implode('', $tokens);
        if (! str_contains($segmentHtml, '||')) {
            return $segmentHtml;
        }

        // Flatten into pieces: each piece is ['type' => 'tag'|'text', 'value' => string]
        // Split text tokens on '||' so every delimiter is its own piece.
        $pieces = [];
        foreach ($tokens as $token) {
            if (self::isHtmlTag($token)) {
                $pieces[] = ['type' => 'tag', 'value' => $token];

                continue;
            }

            $parts = explode('||', $token);
            $lastIndex = count($parts) - 1;
            foreach ($parts as $idx => $part) {
                if ($part !== '') {
                    $pieces[] = ['type' => 'text', 'value' => $part];
                }
                if ($idx < $lastIndex) {
                    $pieces[] = ['type' => 'pipe', 'value' => '||'];
                }
            }
        }

        $result = '';
        $count = count($pieces);
        $i = 0;

        while ($i < $count) {
            $piece = $pieces[$i];

            if ($piece['type'] !== 'pipe') {
                $result .= $piece['value'];
                $i++;

                continue;
            }

            $matchEnd = self::findMatchingClosePipe($pieces, $i + 1, $count);
            if ($matchEnd === null) {
                $result .= '||';
                $i++;

                continue;
            }

            if ($strip) {
                $i = $matchEnd + 1;

                continue;
            }

            $inner = '';
            for ($j = $i + 1; $j < $matchEnd; $j++) {
                $inner .= $pieces[$j]['value'];
            }

            $result .= '<span class="spoiler">' . $inner . '</span>';
            $i = $matchEnd + 1;
        }

        return $result;
    }

    /**
     * Find the matching closing '||' index, ensuring balanced inline tags and non-empty content.
     *
     * @param  array<int, array{type: string, value: string}>  $pieces
     */
    protected static function findMatchingClosePipe(array $pieces, int $startIndex, int $count): ?int
    {
        $tagStack = [];
        $hasContent = false;

        for ($j = $startIndex; $j < $count; $j++) {
            $piece = $pieces[$j];

            if ($piece['type'] === 'pipe') {
                if ($tagStack === [] && $hasContent) {
                    return $j;
                }

                // Empty |||| or unclosed inline tags at a candidate pipe: cannot close here.
                if ($tagStack === [] && ! $hasContent) {
                    return null;
                }

                continue;
            }

            if ($piece['type'] === 'text') {
                if (trim($piece['value']) !== '') {
                    $hasContent = true;
                }

                continue;
            }

            // HTML tag: check balance
            $tag = $piece['value'];
            if (str_starts_with($tag, '<!--')) {
                continue;
            }

            if (preg_match('/^<\/([a-z0-9:-]+)\s*>$/i', $tag, $closeMatch)) {
                $tagName = strtolower($closeMatch[1]);
                if ($tagStack === [] || end($tagStack) !== $tagName) {
                    return null;
                }
                array_pop($tagStack);

                continue;
            }

            if (preg_match('/^<([a-z0-9:-]+)\b([^>]*)>$/i', $tag, $openMatch)) {
                $tagName = strtolower($openMatch[1]);
                $isSelfClosing = str_ends_with(rtrim($openMatch[2]), '/');

                if (! $isSelfClosing && ! isset(self::VOID_TAGS[$tagName])) {
                    $tagStack[] = $tagName;
                } else {
                    $hasContent = true;
                }
            }
        }

        return null;
    }
}
