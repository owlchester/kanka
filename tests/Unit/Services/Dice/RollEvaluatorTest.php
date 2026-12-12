<?php

use App\Models\Attribute;
use App\Models\Character;
use App\Models\User;
use App\Services\Dice\RollEvaluator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function fixedRng(array $values): callable
{
    $index = 0;

    return static function (int $min, int $max) use ($values, &$index): int {
        $val = $values[$index % count($values)];
        $index++;

        return max($min, min($max, $val));
    };
}

it('evaluates basic dice, arithmetic, parentheses, percentage, and fate dice', function () {
    $evaluator = new RollEvaluator;

    $basic = $evaluator->evaluate('/roll 1d20+5 Persuasion', null, null, fixedRng([14]));
    expect($basic['expression'])->toBe('1d20+5')
        ->and($basic['label'])->toBe('Persuasion')
        ->and($basic['total'])->toBe(19)
        ->and($basic['breakdown'])->toBe('[14] + 5')
        ->and($basic['highlight'])->toBeNull();

    $parens = $evaluator->evaluate('(1d6+2)*2 Damage', null, null, fixedRng([4]));
    expect($parens['total'])->toBe(12)
        ->and($parens['label'])->toBe('Damage');

    $pct = $evaluator->evaluate('1d%', null, null, fixedRng([73]));
    expect($pct['total'])->toBe(73);

    $fate = $evaluator->evaluate('4dF', null, null, fixedRng([-1, 0, 1, 1]));
    expect($fate['total'])->toBe(1);
});

it('handles keep highest/lowest modifiers and detects nat 20 crit and nat 1 fumble', function () {
    $evaluator = new RollEvaluator;

    $advCrit = $evaluator->evaluate('2d20kh1+3', null, null, fixedRng([4, 20]));
    expect($advCrit['total'])->toBe(23)
        ->and($advCrit['rolls'][0]['kept'])->toBe([20])
        ->and($advCrit['rolls'][0]['dropped'])->toBe([4])
        ->and($advCrit['highlight'])->toBe('crit');

    $disFumble = $evaluator->evaluate('2d20kl1', null, null, fixedRng([1, 18]));
    expect($disFumble['total'])->toBe(1)
        ->and($disFumble['rolls'][0]['kept'])->toBe([1])
        ->and($disFumble['rolls'][0]['dropped'])->toBe([18])
        ->and($disFumble['highlight'])->toBe('fumble');

    $stats = $evaluator->evaluate('4d6kh3', null, null, fixedRng([2, 6, 4, 5]));
    expect($stats['total'])->toBe(15)
        ->and($stats['rolls'][0]['dropped'])->toBe([2]);
});

it('substitutes visible entity attributes while blocking private attributes for non-admins', function () {
    $this->asUser()->withCampaign();
    $admin = User::firstOrFail();
    $character = Character::factory()->create(['campaign_id' => 1]);
    $entity = $character->entity;

    Attribute::factory()->create(['entity_id' => $entity->id, 'name' => 'Dex', 'value' => '4', 'is_private' => false]);
    Attribute::factory()->create(['entity_id' => $entity->id, 'name' => 'Secret', 'value' => '10', 'is_private' => true]);

    $evaluator = new RollEvaluator;

    $res = $evaluator->evaluate('1d20+{dex} Stealth', $entity, $admin, fixedRng([11]));
    expect($res['total'])->toBe(15)
        ->and($res['resolved'])->toBe('1d20+4');

    $charPrefixed = $evaluator->evaluate('1d20+{character.Secret}', $entity, $admin, fixedRng([5]));
    expect($charPrefixed['total'])->toBe(15);

    $this->asPlayer();
    $player = auth()->user();
    expect(fn () => $evaluator->evaluate('1d20+{Secret}', $entity, $player, fixedRng([5])))
        ->toThrow(InvalidArgumentException::class);
});

it('rejects invalid formulas, division by zero, and excessive dice counts', function (string $formula) {
    $evaluator = new RollEvaluator;

    expect(fn () => $evaluator->evaluate($formula))->toThrow(InvalidArgumentException::class);
})->with([
    'empty' => [''],
    'text only' => ['/roll hello world'],
    'div zero' => ['1d20 / 0'],
    'too many dice' => ['101d6'],
    'too many sides' => ['1d1001'],
    'keep exceeds count' => ['2d20kh3'],
    'missing paren' => ['(1d20+2'],
]);
