<?php

namespace App\Services\Dice;

use App\Models\Attribute;
use App\Models\Entity;
use App\Models\User;
use InvalidArgumentException;

class RollEvaluator
{
    private const MAX_EXPRESSION_LENGTH = 120;

    private const MAX_DICE_PER_TERM = 100;

    private const MAX_TOTAL_DICE = 200;

    private const MAX_SIDES = 1000;

    /**
     * Evaluate a dice expression with optional trailing label and attribute placeholders.
     *
     * @param  null|callable(int, int): int  $rng
     * @return array{
     *     expression: string,
     *     resolved: string,
     *     label: ?string,
     *     total: int|float,
     *     breakdown: string,
     *     rolls: list<array{notation: string, sides: int|string, kept: list<int>, dropped: list<int>}>,
     *     highlight: ?string
     * }
     */
    public function evaluate(string $input, ?Entity $speaker = null, ?User $viewer = null, ?callable $rng = null): array
    {
        $trimmed = trim($input);
        $trimmed = (string) preg_replace('/^\/(?:wroll|roll|r)\b\s*/i', '', $trimmed);

        if ($trimmed === '') {
            throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
        }

        [$rawExpression, $label] = $this->splitExpressionAndLabel($trimmed);

        if ($rawExpression === '' || mb_strlen($rawExpression) > self::MAX_EXPRESSION_LENGTH) {
            throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
        }

        $resolvedExpression = $this->substituteAttributes($rawExpression, $speaker, $viewer);
        if (mb_strlen($resolvedExpression) > self::MAX_EXPRESSION_LENGTH * 2) {
            throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
        }

        $tokens = $this->tokenize($resolvedExpression);
        if ($tokens === []) {
            throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
        }

        $rng ??= static fn (int $min, int $max): int => random_int($min, $max);
        $rolls = [];
        $totalDice = 0;

        $pos = 0;
        $eval = $this->parseExpression($tokens, $pos, $rng, $rolls, $totalDice);

        if ($pos !== count($tokens)) {
            throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
        }

        $total = $this->normalizeNumber($eval['value']);
        $highlight = $this->detectHighlight($rolls);

        return [
            'expression' => $rawExpression,
            'resolved' => $resolvedExpression,
            'label' => $label,
            'total' => $total,
            'breakdown' => $eval['breakdown'],
            'rolls' => $rolls,
            'highlight' => $highlight,
        ];
    }

    /**
     * Split a leading dice/math formula from an optional trailing text label.
     *
     * @return array{0: string, 1: ?string}
     */
    private function splitExpressionAndLabel(string $input): array
    {
        $len = strlen($input);
        $offset = 0;
        $tokenPattern = '/\G(?:'
            . '\s+'
            . '|(?:\d*)d(?:\d+|%|f)(?:(?:kh|kl|h|l)\d+)?'
            . '|\d+(?:\.\d+)?'
            . '|\{[^{}]{1,64}\}'
            . '|[+\-*\/()]'
            . ')/i';

        while ($offset < $len) {
            if (preg_match($tokenPattern, $input, $match, 0, $offset) !== 1) {
                break;
            }
            // If we matched whitespace followed by a non-formula character, stop before whitespace
            if (trim($match[0]) === '' && preg_match($tokenPattern, $input, $next, 0, $offset + strlen($match[0])) !== 1) {
                break;
            }
            $offset += strlen($match[0]);
        }

        $expression = trim(substr($input, 0, $offset));
        $rest = trim(substr($input, $offset));

        return [$expression, $rest !== '' ? $rest : null];
    }

    private function substituteAttributes(string $expression, ?Entity $speaker, ?User $viewer): string
    {
        if (! str_contains($expression, '{')) {
            return $expression;
        }

        $lookup = [];
        if ($speaker !== null) {
            $speaker->loadMissing(['attributes', 'campaign']);
            $isAdmin = $viewer !== null && $speaker->campaign !== null && $viewer->can('admin', $speaker->campaign);

            /** @var Attribute $attr */
            foreach ($speaker->attributes as $attr) {
                if ($attr->is_private && ! $isAdmin) {
                    continue;
                }
                $key = mb_strtolower(trim($attr->name));
                $lookup[$key] = trim((string) $attr->value);
                $lookup['character.' . $key] = trim((string) $attr->value);
            }
        }

        return (string) preg_replace_callback('/\{([^{}]{1,64})\}/', function (array $matches) use ($lookup): string {
            $key = mb_strtolower(trim($matches[1]));
            if (! array_key_exists($key, $lookup)) {
                throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
            }

            $value = $lookup[$key];
            if ($value === '' || ! is_numeric($value)) {
                throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
            }

            return str_starts_with($value, '-') ? '(' . $value . ')' : $value;
        }, $expression);
    }

    /**
     * @return list<array{type: string, value: string}>
     */
    private function tokenize(string $expression): array
    {
        $tokens = [];
        $offset = 0;
        $len = strlen($expression);

        while ($offset < $len) {
            $char = $expression[$offset];
            if (ctype_space($char)) {
                $offset++;

                continue;
            }

            if (preg_match('/\G(?P<count>\d*)d(?P<sides>\d+|%|f)(?:(?P<keep>kh|kl|h|l)(?P<keepCount>\d+))?/i', $expression, $m, 0, $offset) === 1) {
                $tokens[] = ['type' => 'dice', 'value' => strtolower($m[0])];
                $offset += strlen($m[0]);

                continue;
            }

            if (preg_match('/\G\d+(?:\.\d+)?/', $expression, $m, 0, $offset) === 1) {
                $tokens[] = ['type' => 'number', 'value' => $m[0]];
                $offset += strlen($m[0]);

                continue;
            }

            if (in_array($char, ['+', '-', '*', '/', '(', ')'], true)) {
                $tokens[] = ['type' => $char === '(' || $char === ')' ? 'paren' : 'op', 'value' => $char];
                $offset++;

                continue;
            }

            throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
        }

        return $tokens;
    }

    /**
     * @param  list<array{type: string, value: string}>  $tokens
     * @param  callable(int, int): int  $rng
     * @param  list<array{notation: string, sides: int|string, kept: list<int>, dropped: list<int>}>  $rolls
     * @return array{value: float, breakdown: string}
     */
    private function parseExpression(array $tokens, int &$pos, callable $rng, array &$rolls, int &$totalDice): array
    {
        $left = $this->parseTerm($tokens, $pos, $rng, $rolls, $totalDice);

        while ($pos < count($tokens) && $tokens[$pos]['type'] === 'op' && in_array($tokens[$pos]['value'], ['+', '-'], true)) {
            $op = $tokens[$pos]['value'];
            $pos++;
            $right = $this->parseTerm($tokens, $pos, $rng, $rolls, $totalDice);
            $value = $op === '+' ? $left['value'] + $right['value'] : $left['value'] - $right['value'];
            $left = [
                'value' => $value,
                'breakdown' => "{$left['breakdown']} {$op} {$right['breakdown']}",
            ];
        }

        return $left;
    }

    /**
     * @param  list<array{type: string, value: string}>  $tokens
     * @param  callable(int, int): int  $rng
     * @param  list<array{notation: string, sides: int|string, kept: list<int>, dropped: list<int>}>  $rolls
     * @return array{value: float, breakdown: string}
     */
    private function parseTerm(array $tokens, int &$pos, callable $rng, array &$rolls, int &$totalDice): array
    {
        $left = $this->parseUnary($tokens, $pos, $rng, $rolls, $totalDice);

        while ($pos < count($tokens) && $tokens[$pos]['type'] === 'op' && in_array($tokens[$pos]['value'], ['*', '/'], true)) {
            $op = $tokens[$pos]['value'];
            $pos++;
            $right = $this->parseUnary($tokens, $pos, $rng, $rolls, $totalDice);
            if ($op === '/' && abs($right['value']) < 1e-9) {
                throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
            }
            $value = $op === '*' ? $left['value'] * $right['value'] : $left['value'] / $right['value'];
            $left = [
                'value' => $value,
                'breakdown' => "{$left['breakdown']} {$op} {$right['breakdown']}",
            ];
        }

        return $left;
    }

    /**
     * @param  list<array{type: string, value: string}>  $tokens
     * @param  callable(int, int): int  $rng
     * @param  list<array{notation: string, sides: int|string, kept: list<int>, dropped: list<int>}>  $rolls
     * @return array{value: float, breakdown: string}
     */
    private function parseUnary(array $tokens, int &$pos, callable $rng, array &$rolls, int &$totalDice): array
    {
        if ($pos < count($tokens) && $tokens[$pos]['type'] === 'op' && in_array($tokens[$pos]['value'], ['+', '-'], true)) {
            $op = $tokens[$pos]['value'];
            $pos++;
            $inner = $this->parseUnary($tokens, $pos, $rng, $rolls, $totalDice);

            return [
                'value' => $op === '-' ? -$inner['value'] : $inner['value'],
                'breakdown' => $op === '-' ? "-{$inner['breakdown']}" : $inner['breakdown'],
            ];
        }

        return $this->parsePrimary($tokens, $pos, $rng, $rolls, $totalDice);
    }

    /**
     * @param  list<array{type: string, value: string}>  $tokens
     * @param  callable(int, int): int  $rng
     * @param  list<array{notation: string, sides: int|string, kept: list<int>, dropped: list<int>}>  $rolls
     * @return array{value: float, breakdown: string}
     */
    private function parsePrimary(array $tokens, int &$pos, callable $rng, array &$rolls, int &$totalDice): array
    {
        if ($pos >= count($tokens)) {
            throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
        }

        $token = $tokens[$pos];

        if ($token['type'] === 'paren' && $token['value'] === '(') {
            $pos++;
            $inner = $this->parseExpression($tokens, $pos, $rng, $rolls, $totalDice);
            if ($pos >= count($tokens) || $tokens[$pos]['type'] !== 'paren' || $tokens[$pos]['value'] !== ')') {
                throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
            }
            $pos++;

            return [
                'value' => $inner['value'],
                'breakdown' => "({$inner['breakdown']})",
            ];
        }

        if ($token['type'] === 'number') {
            $pos++;

            return [
                'value' => (float) $token['value'],
                'breakdown' => $token['value'],
            ];
        }

        if ($token['type'] === 'dice') {
            $pos++;

            return $this->rollDiceTerm($token['value'], $rng, $rolls, $totalDice);
        }

        throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
    }

    /**
     * @param  callable(int, int): int  $rng
     * @param  list<array{notation: string, sides: int|string, kept: list<int>, dropped: list<int>}>  $rolls
     * @return array{value: float, breakdown: string}
     */
    private function rollDiceTerm(string $notation, callable $rng, array &$rolls, int &$totalDice): array
    {
        if (preg_match('/^(?P<count>\d*)d(?P<sides>\d+|%|f)(?:(?P<keep>kh|kl|h|l)(?P<keepCount>\d+))?$/i', $notation, $m) !== 1) {
            throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
        }

        $count = $m['count'] === '' ? 1 : (int) $m['count'];
        if ($count < 1 || $count > self::MAX_DICE_PER_TERM) {
            throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
        }

        $totalDice += $count;
        if ($totalDice > self::MAX_TOTAL_DICE) {
            throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
        }

        $sidesRaw = strtolower($m['sides']);
        if ($sidesRaw === '%') {
            $sides = 100;
        } elseif ($sidesRaw === 'f') {
            $sides = 'f';
        } else {
            $sides = (int) $sidesRaw;
            if ($sides < 2 || $sides > self::MAX_SIDES) {
                throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
            }
        }

        $values = [];
        for ($i = 0; $i < $count; $i++) {
            $values[] = $sides === 'f' ? $rng(-1, 1) : $rng(1, (int) $sides);
        }

        $keptIndices = array_keys($values);
        if (! empty($m['keep'])) {
            $keepType = strtolower($m['keep']);
            $keepCount = (int) $m['keepCount'];
            if ($keepCount < 1 || $keepCount > $count) {
                throw new InvalidArgumentException(__('conversations.messages.invalid_roll'));
            }

            $indexed = $values;
            if ($keepType === 'kl' || $keepType === 'l') {
                asort($indexed);
            } else {
                arsort($indexed);
            }
            $keptIndices = array_slice(array_keys($indexed), 0, $keepCount);
        }

        $keptSet = array_flip($keptIndices);
        $kept = [];
        $dropped = [];
        $parts = [];
        foreach ($values as $idx => $val) {
            if (isset($keptSet[$idx])) {
                $kept[] = $val;
                $parts[] = (string) $val;
            } else {
                $dropped[] = $val;
                $parts[] = '~~' . $val . '~~';
            }
        }

        $rolls[] = [
            'notation' => $notation,
            'sides' => $sides,
            'kept' => $kept,
            'dropped' => $dropped,
        ];

        return [
            'value' => (float) array_sum($kept),
            'breakdown' => '[' . implode(', ', $parts) . ']',
        ];
    }

    /**
     * @param  list<array{notation: string, sides: int|string, kept: list<int>, dropped: list<int>}>  $rolls
     */
    private function detectHighlight(array $rolls): ?string
    {
        if (count($rolls) !== 1) {
            return null;
        }

        $term = $rolls[0];
        if ($term['sides'] !== 20 || count($term['kept']) !== 1) {
            return null;
        }

        return match ($term['kept'][0]) {
            20 => 'crit',
            1 => 'fumble',
            default => null,
        };
    }

    private function normalizeNumber(float $value): int|float
    {
        $rounded = round($value, 2);
        if (abs($rounded - round($rounded)) < 1e-9) {
            return (int) round($rounded);
        }

        return $rounded;
    }
}
