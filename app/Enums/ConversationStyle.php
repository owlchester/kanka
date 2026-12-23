<?php

namespace App\Enums;

enum ConversationStyle: string
{
    case Chat = 'chat';
    case Letter = 'letter';
    case Script = 'script';

    public function label(): string
    {
        return __("conversations.styles.{$this->value}");
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
