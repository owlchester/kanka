<?php

use App\Enums\EntityTypeCode;
use App\Facades\Datagrid;
use App\Models\Bookmark;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\Entity;
use App\Models\EntityType;
use App\Models\Note;
use App\Models\Relation;
use Illuminate\Support\Facades\Auth;

it('redirects bookmark entity listings to the bookmarks page', function () {
    $this->asUser()->withCampaign();

    $campaign = Campaign::firstOrFail();
    $entityType = EntityType::findOrFail(EntityTypeCode::Bookmark->id());
    $bookmarksUrl = route('bookmarks.index', $campaign);

    $this->get(route('entities.index', [$campaign, $entityType]))
        ->assertRedirect($bookmarksUrl);

    $this->get(route('entities.index-api', [$campaign, $entityType]))
        ->assertRedirect($bookmarksUrl);
});

it('preserves legacy listing and child URLs and delegates legacy updates', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $note = Note::factory()->create(['campaign_id' => 1, 'name' => 'Original']);
    $entity = $note->entity;

    $this->get(route('notes.index', [1, 'page' => 2]))
        ->assertRedirect(route('entities.index', [$campaign, $entity->entityType, 'page' => 2]));
    $this->get(route('notes.show', [1, $note]))
        ->assertRedirect(route('entities.show', [$campaign, $entity]));
    $this->get(route('notes.edit', [1, $note, 'tab' => 'form-entry']))
        ->assertRedirect(route('entities.edit', [$campaign, $entity, 'tab' => 'form-entry']));

    $this->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->patchJson(route('notes.update', [1, $note]), ['name' => 'Preflight'])
        ->assertOk()
        ->assertExactJson(['success' => true]);
    expect($entity->fresh()->name)->toBe('Original');
    $this->flushHeaders();

    $this->put(route('notes.update', [1, $note]), ['name' => 'Updated'])
        ->assertRedirect(route('entities.show', [$campaign, $entity]));
    expect($entity->fresh()->name)->toBe('Updated');

    $this->delete(route('notes.destroy', [1, $note]))->assertNotFound();
    $this->assertModelExists($entity);
});

it('creates a standard entity and its child through the unified form', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $type = EntityType::findOrFail(EntityTypeCode::Note->id());

    $this->get(route('entities.create', [1, $type]))
        ->assertOk()
        ->assertSee(route('entities.store', [$campaign, $type]));
    $this->post(route('entities.store', [1, $type]), ['name' => 'Unified note'])
        ->assertRedirect();

    expect(Note::query()->sole()->entity->name)->toBe('Unified note');
});

it('does not resolve a legacy child ID from a different campaign', function () {
    $this->asUser()->withCampaign()->withCampaigns();
    $note = Note::factory()->create(['campaign_id' => 2, 'name' => 'Other campaign']);

    $this->get(route('notes.show', [1, $note]))->assertNotFound();
    $this->put(route('notes.update', [1, $note]), ['name' => 'Changed'])->assertNotFound();
    expect($note->entity->fresh()->name)->toBe('Other campaign');
});

it('still lists, creates and edits bookmarks outside entity CRUD', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $target = Note::factory()->create(['campaign_id' => 1])->entity;

    $this->get(route('bookmarks.create', $campaign))->assertOk();
    $this->post(route('bookmarks.store', $campaign), [
        'name' => 'My bookmark',
        'entity_id' => $target->id,
        'submit-update' => true,
    ])->assertSessionHasNoErrors();

    $bookmark = Bookmark::where('name', 'My bookmark')->sole();
    $this->get(route('bookmarks.edit', [$campaign, $bookmark]))->assertOk()->assertSee('My bookmark');
    $this->get(route('bookmarks.index', $campaign))->assertOk()->assertSee('My bookmark');

    $this->put(route('bookmarks.update', [$campaign, $bookmark]), [
        'name' => 'Updated bookmark',
        'submit-close' => true,
    ])->assertRedirect(route('bookmarks.index', $campaign));
});

it('still renders the campaign-wide relations table', function () {
    $this->asUser()->withCampaign()->withCharacters()->withRelations(['relation' => 'Visible relation']);

    $characters = Character::query()->orderBy('id')->get();
    Relation::factory()->create([
        'campaign_id' => 1,
        'owner_id' => $characters[2]->entity->id,
        'target_id' => $characters[3]->entity->id,
        'relation' => 'Unarchived relation',
    ]);
    Entity::query()->whereKey($characters[0]->entity->id)->update(['archived_at' => now()]);

    $this->get(route('relations.index', Campaign::findOrFail(1)))
        ->assertOk()
        ->assertSee('Unarchived relation')
        ->assertDontSee('Visible relation');
});

it('redirects relation creation to the edit route when requested', function () {
    $this->asUser()->withCampaign()->withCharacters();
    $campaign = Campaign::findOrFail(1);
    $characters = Character::query()->orderBy('id')->get();

    $response = $this->post(route('relations.store', $campaign), [
        'owner_id' => $characters[0]->entity->id,
        'target_id' => $characters[1]->entity->id,
        'relation' => 'Created relation',
        'submit-update' => true,
    ]);

    $response->assertRedirect();
    $relation = Relation::query()->where('relation', 'Created relation')->sole();
    $response->assertRedirect(route('relations.edit', [$campaign, $relation]));
});

it('renders bookmarks with DatagridRenderer without search, supports AJAX k/o sorting, and deletes a bookmark', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $target = Note::factory()->create(['campaign_id' => 1])->entity;

    $first = Bookmark::create([
        'campaign_id' => $campaign->id,
        'name' => 'Alpha bookmark',
        'entity_id' => $target->id,
        'position' => 2,
        'is_active' => true,
        'is_private' => false,
    ]);
    $second = Bookmark::create([
        'campaign_id' => $campaign->id,
        'name' => 'Beta bookmark',
        'entity_id' => $target->id,
        'position' => 1,
        'is_active' => false,
        'is_private' => true,
    ]);

    $this->get(route('bookmarks.index', $campaign))
        ->assertOk()
        ->assertSee('data-render="datagrid2"', false)
        ->assertDontSee('name="search"', false)
        ->assertSee(route('bookmarks.edit', [$campaign, $first]))
        ->assertSee(route('bookmarks.destroy', [$campaign, $first]));

    foreach (['name', 'position', 'is_active', 'is_private'] as $sortField) {
        $this->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('bookmarks.index', [$campaign, 'k' => $sortField, 'o' => 'desc']))
            ->assertOk()
            ->assertJsonStructure(['success', 'html'])
            ->assertJsonPath('success', true);
        $this->flushHeaders();
    }

    $this->delete(route('bookmarks.destroy', [$campaign, $second]))
        ->assertRedirect(route('bookmarks.index', $campaign));
    $this->assertModelMissing($second);
});

it('renders campaign relations with DatagridRenderer, preserves filters on k/o sort, escapes plain-key columns, and deletes relations with mirror handling', function () {
    $this->asUser()->withCampaign()->withCharacters();
    $campaign = Campaign::findOrFail(1);
    $characters = Character::query()->orderBy('id')->get();

    $relA = Relation::factory()->create([
        'campaign_id' => $campaign->id,
        'owner_id' => $characters[0]->entity->id,
        'target_id' => $characters[1]->entity->id,
        'relation' => 'Ally',
        'attitude' => 10,
        'is_pinned' => true,
    ]);
    $relB = Relation::factory()->create([
        'campaign_id' => $campaign->id,
        'owner_id' => $characters[2]->entity->id,
        'target_id' => $characters[3]->entity->id,
        'relation' => 'Sworn Enemy',
        'attitude' => -5,
        'is_pinned' => false,
    ]);

    $this->get(route('relations.index', $campaign))
        ->assertOk()
        ->assertSee('data-render="datagrid2"', false)
        ->assertSee(route('relations.edit', [$campaign, $relA]))
        ->assertSee(route('relations.destroy', [$campaign, $relA]));

    // Plain-key column escaping & guest header/body column parity
    Datagrid::campaign($campaign)->layout(App\Renderers\Layouts\Campaign\Bookmark::class);
    $xssBookmark = Bookmark::create([
        'campaign_id' => $campaign->id,
        'name' => 'Escaped check',
        'position' => 1,
    ]);
    $xssBookmark->setAttribute('position', '<script>alert(1)</script>');
    $renderedCols = collect(Datagrid::columns($xssBookmark))->map(fn ($col) => (string) $col)->implode('');
    expect($renderedCols)->not->toContain('<script>alert(1)</script>')
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;');

    $user = auth()->user();
    Auth::forgetGuards();
    Datagrid::campaign($campaign)->layout(App\Renderers\Layouts\Campaign\Relation::class);
    expect(count(Datagrid::headers()))->toBe(count(Datagrid::columns($relA)));
    $this->actingAs($user);

    // Apply owner_id filter, then sort with k/o via AJAX and verify the filter is preserved
    $this->get(route('relations.index', [$campaign, 'owner_id' => $characters[0]->entity->id]))
        ->assertOk()
        ->assertSee('Ally')
        ->assertDontSee('Sworn Enemy');

    foreach (['owner.name', 'target.name', 'relation', 'attitude', 'is_pinned', 'mirror_id', 'visibility_id'] as $sortField) {
        $this->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('relations.index', [$campaign, 'k' => $sortField, 'o' => 'asc']))
            ->assertOk()
            ->assertJsonStructure(['success', 'html'])
            ->assertJsonPath('success', true)
            ->assertSee('Ally')
            ->assertDontSee('Sworn Enemy');
        $this->flushHeaders();
    }

    // Test mirrored deletion
    $mirror = Relation::factory()->create([
        'campaign_id' => $campaign->id,
        'owner_id' => $characters[1]->entity->id,
        'target_id' => $characters[0]->entity->id,
        'relation' => 'Ally back',
        'mirror_id' => $relA->id,
    ]);
    $relA->update(['mirror_id' => $mirror->id]);

    $this->delete(route('relations.destroy', [$campaign, $relA]), ['remove_mirrored' => '1'])
        ->assertRedirect(route('relations.index', $campaign));
    $this->assertModelMissing($relA);
    $this->assertModelMissing($mirror);
});
