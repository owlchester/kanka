<?php

namespace App\Services\Conversation;

use App\Services\MentionsService;
use App\Traits\CampaignAware;
use App\Traits\MentionTrait;
use Illuminate\Support\Str;
use Stevebauman\Purify\Facades\Purify;

class MessageFormatterService
{
    use CampaignAware;
    use MentionTrait;

    public function isAction(string $raw): bool
    {
        return str_starts_with(ltrim($raw), '/me ');
    }

    public function preload(string $text, bool $print = false): void
    {
        app(MentionsService::class)->campaign($this->campaign)->preloadText($text, inlineOnly: $print);
    }

    public function toPrintHtml(string $raw): string
    {
        $html = $this->toHtml($raw, print: true);

        return $html === '' ? '' : Purify::clean($html);
    }

    public function toHtml(string $raw, bool $print = false): string
    {
        $text = $this->isAction($raw)
            ? mb_substr(ltrim($raw), 4)
            : $raw;

        if (trim($text) === '') {
            return '';
        }

        $placeholders = [];
        $protected = (string) preg_replace_callback(
            self::MENTION_PATTERN,
            function (array $matches) use (&$placeholders): string {
                $token = 'KANKAMENTION' . count($placeholders) . 'TOKEN';
                $placeholders[$token] = e($matches[0]);

                return $token;
            },
            $text
        );

        $html = Str::markdown($protected, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'renderer' => [
                'soft_break' => "<br>\n",
            ],
        ]);

        if ($placeholders !== []) {
            $html = strtr($html, $placeholders);
        }

        if (isset($this->campaign)) {
            $mentions = app(MentionsService::class)->campaign($this->campaign);
            $html = $print ? $mentions->mapInlineMentions($html) : $mentions->mapText($html);

            $html = (string) preg_replace_callback(
                '/class="([^"]*\bentity-mention\b[^"]*)"/',
                fn (array $matches): string => str_contains($matches[1], 'text-link')
                    ? $matches[0]
                    : 'class="' . $matches[1] . ' text-link"',
                $html
            );
        }

        return trim($html);
    }
}
