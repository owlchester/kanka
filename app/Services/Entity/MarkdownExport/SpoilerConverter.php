<?php

namespace App\Services\Entity\MarkdownExport;

use League\HTMLToMarkdown\Converter\ConverterInterface;
use League\HTMLToMarkdown\ElementInterface;

class SpoilerConverter implements ConverterInterface
{
    public function convert(ElementInterface $element): string
    {
        $classes = preg_split('/\s+/', trim((string) $element->getAttribute('class'))) ?: [];

        if (in_array('spoiler', $classes, true)) {
            return '||' . $element->getValue() . '||';
        }

        return $element->getValue();
    }

    /**
     * @return string[]
     */
    public function getSupportedTags(): array
    {
        return ['span'];
    }
}
