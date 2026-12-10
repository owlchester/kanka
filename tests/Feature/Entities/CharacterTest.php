<?php

use App\Enums\EntityTypeCode;
use App\Models\Campaign;
use App\Models\CampaignPermission;
use App\Models\Character;
use App\Models\Entity;
use App\Models\EntityType;
use App\Services\Entity\StandardEntityCreationService;
use Illuminate\Support\Facades\DB;

it('POSTS an invalid character form')
    ->asUser()
    ->withCampaign()
    ->postJson('/api/1.0/campaigns/1/characters', [])
    ->assertStatus(422);

it('rejects structured character text fields', function (string $field, array $value) {
    $this->asUser()->withCampaign();

    $name = 'Invalid ' . $field;

    $this->postJson('/api/1.0/campaigns/1/characters', [
        'name' => $name,
        $field => $value,
    ])
        ->assertUnprocessable()
        ->assertJsonStructure(['fields' => [$field]]);

    expect(Character::where('name', $name)->exists())->toBeFalse();
})->with([
    'name array' => ['name', ['Character']],
    'name object' => ['name', ['value' => 'Character']],
    'pronouns array' => ['pronouns', ['they', 'them']],
    'pronouns object' => ['pronouns', ['subject' => 'they', 'object' => 'them']],
    'age array' => ['age', ['unknown']],
    'age object' => ['age', ['value' => 'unknown']],
    'sex array' => ['sex', ['nonbinary']],
    'sex object' => ['sex', ['value' => 'nonbinary']],
]);

it('POSTS a new character')
    ->asUser()
    ->withCampaign()
    ->postJson('/api/1.0/campaigns/1/characters', [
        'name' => fake()->name(),
    ])
    ->assertStatus(201)
    ->assertJsonStructure([
        'data' => [
            'id',
            'entity_id',
        ],
    ]);

it('ignores private visibility when a non-admin creates a character', function () {
    $this->asUser()->withCampaign()->asPlayer();
    CampaignPermission::create([
        'campaign_id' => 1,
        'campaign_role_id' => 3,
        'entity_type_id' => EntityTypeCode::Character->id(),
        'action' => CampaignPermission::ACTION_ADD,
        'access' => true,
    ]);

    $this->postJson('/api/1.0/campaigns/1/characters', [
        'name' => 'Public character',
        'is_private' => true,
    ])
        ->assertCreated()
        ->assertJsonFragment(['is_private' => false]);
});

it('links a newly created character to its entity', function () {
    $this->asUser()->withCampaign();

    $response = $this->postJson('/api/1.0/campaigns/1/characters', [
        'name' => 'Entity First',
    ]);
    $response->assertCreated();

    $data = $response->json('data');
    $character = Character::findOrFail($data['id']);

    expect($character->entity->id)->toBe($data['entity_id']);
    expect($character->entity->entity_id)->toBe($character->id);
    expect($character->entity->created_by)->toBe(auth()->id());
});

it('ignores entity ids when creating a character', function () {
    $this->asUser()->withCampaign();

    $response = $this->postJson('/api/1.0/campaigns/1/characters', [
        'name' => 'Injected Entity Link',
        'entity_id' => ['Value' => 0],
    ]);
    $response->assertCreated();

    $character = Character::whereHas('entity', fn ($query) => $query->where('name', 'Injected Entity Link'))->firstOrFail();

    expect($character->entity->entity_id)->toBe($character->id);
});

it('ignores entity ids passed directly to the standard creation service', function () {
    $this->asUser()->withCampaign();

    $character = app(StandardEntityCreationService::class)
        ->campaign(Campaign::findOrFail(1))
        ->entityType(EntityType::findOrFail(EntityTypeCode::Character->id()))
        ->create([
            'name' => 'Service Entity Link',
            'entity_id' => ['Value' => 0],
        ]);

    expect($character->entity->entity_id)->toBe($character->id);
});

it('creates an inline character mention only once when creating a character', function () {
    $this->asUser()->withCampaign();

    $response = $this->postJson('/api/1.0/campaigns/1/characters', [
        'name' => 'Parent Character',
        'entry' => '[new:character|aaaa]',
    ]);
    $response->assertCreated();

    $inlineCharacter = Character::whereHas('entity', fn ($query) => $query->where('name', 'aaaa'))->firstOrFail();

    expect(Character::whereHas('entity', fn ($query) => $query->where('name', 'aaaa'))->count())->toBe(1)
        ->and($response->json('data.entry_parsed'))->toContain((string) $inlineCharacter->entity_id);
});

it('rolls back an entity when its child cannot be created', function () {
    $this->asUser()->withCampaign();

    $entityType = Mockery::mock(EntityType::class)->makePartial();
    $entityType->id = EntityTypeCode::Character->id();
    $entityType->code = 'character';
    $entityType->shouldReceive('isStandard')->andReturnTrue();
    $entityType->shouldReceive('hasEntity')->once()->andReturnTrue();
    $entityType->shouldReceive('getMiscClass')
        ->once()
        ->andThrow(new RuntimeException('Child creation failed'));

    expect(fn () => app(StandardEntityCreationService::class)
        ->campaign(Campaign::findOrFail(1))
        ->entityType($entityType)
        ->create(['name' => 'Rolled Back']))
        ->toThrow(RuntimeException::class);

    expect(Entity::where('name', 'Rolled Back')->exists())->toBeFalse();
});

it('POSTS a public character when privacy is null')
    ->asUser()
    ->withCampaign()
    ->postJson('/api/1.0/campaigns/1/characters', [
        'name' => fake()->name(),
        'is_private' => null,
    ])
    ->assertStatus(201)
    ->assertJsonFragment(['is_private' => false]);

it('GETS all characters')
    ->asUser()
    ->withCampaign()
    ->withCharacters()
    ->get('/api/1.0/campaigns/1/characters')
    ->assertStatus(200)
    ->assertJsonStructure([
        'data' => [
            [
                'id',
                'entity_id',
                'name',
                'is_private',
            ],
        ],
    ]);

it('paginates characters in ID order', function () {
    $this->asUser()->withCampaign();
    auth()->user()->update(['settings' => ['pagination' => 45]]);
    Character::factory()->count(46)->create(['campaign_id' => 1]);

    $queries = [];
    DB::listen(function ($query) use (&$queries) {
        $queries[] = $query->sql;
    });

    $firstPage = $this->getJson('/api/1.0/campaigns/1/characters?page=1')->assertSuccessful();
    $secondPage = $this->getJson('/api/1.0/campaigns/1/characters?page=2')->assertSuccessful();

    $expectedIds = Character::where('campaign_id', 1)->orderBy('id')->pluck('id')->all();
    $firstPageIds = collect($firstPage->json('data'))->pluck('id')->all();
    $secondPageIds = collect($secondPage->json('data'))->pluck('id')->all();
    $characterQuery = collect($queries)->first(fn (string $sql) => str_contains($sql, 'from "characters"') && str_contains($sql, 'limit 45'));

    expect($firstPageIds)->toBe(array_slice($expectedIds, 0, 45))
        ->and($secondPageIds)->toBe(array_slice($expectedIds, 45))
        ->and([...$firstPageIds, ...$secondPageIds])->toBe($expectedIds)
        ->and($characterQuery)->toMatch('/order by "characters"\."id" asc/i');
});

it('GETS a specific character')
    ->asUser()
    ->withCampaign()
    ->withCharacters()
    ->get('/api/1.0/campaigns/1/characters/1')
    ->assertStatus(200)
    ->assertJsonStructure([
        'data' => [
            'id',
            'name',
            'is_private',
        ],
    ]);

it('UPDATES a valid character')
    ->asUser()
    ->withCampaign()
    ->withCharacters()
    ->putJson('/api/1.0/campaigns/1/characters/1', ['name' => 'Bob'])
    ->assertStatus(200)
    ->assertJsonFragment(['name' => 'Bob']);

it('accepts the read-only entity id when updating a character', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $entityId = Character::findOrFail(1)->entity_id;

    $this->putJson('/api/1.0/campaigns/1/characters/1', [
        'name' => 'Round Trip Character',
        'entity_id' => $entityId,
    ])
        ->assertSuccessful()
        ->assertJsonFragment(['name' => 'Round Trip Character']);

    expect(Character::findOrFail(1)->entity_id)->toBe($entityId);
});

it('UPDATES a valid character without a name')
    ->asUser()
    ->withCampaign()
    ->withCharacters()
    ->putJson('/api/1.0/campaigns/1/characters/1', ['type' => 'character'])
    ->assertStatus(200)
    ->assertJsonFragment(['type' => 'character']);

it('DELETES a character')
    ->asUser()
    ->withCampaign()
    ->withCharacters()
    ->delete('/api/1.0/campaigns/1/characters/1')
    ->assertStatus(204);

it('DELETES an invalid character')
    ->asUser()
    ->withCampaign()
    ->withCharacters()
    ->delete('/api/1.0/campaigns/1/characters/100')
    ->assertStatus(404);

it('can GET a character as a player')
    ->asUser()
    ->withCampaign()
    ->withCharacters()
    ->asPlayer()
    ->get('/api/1.0/campaigns/1/characters/1')
    ->assertStatus(200);

/**
 * This example showcases building a custom function in the test to avoid polluting the TestCase file with lots of
 * on-off function calls.
 */
it('can\'t GET a private character as a player', function () {
    $this->asUser()
        ->withCampaign();

    Character::factory()
        ->count(5)
        ->create(['campaign_id' => 1, 'is_private' => true]);

    $this->asPlayer();

    $response = $this->get('/api/1.0/campaigns/1/characters/1');
    expect($response->status())
        ->toBe(403);
});
