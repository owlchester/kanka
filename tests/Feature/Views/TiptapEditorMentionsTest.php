<?php

use App\Models\Character;
use App\Models\Note;

beforeEach(function () {
    $this->withoutVite();
});

it('passes raw bracket mentions to the tiptap editor when editing an entry', function () {
    $this->asUser()->withCampaign();
    auth()->user()->saveSettings(['editor' => 'tiptap'])->save();

    $target = Character::factory()->create(['campaign_id' => 1, 'name' => 'Aeloria']);
    $note = Note::factory()->create(['campaign_id' => 1]);
    $rawEntry = '<p>Met [character:' . $target->entity->id . '] and [character:' . $target->entity->id . '|The Archmage] with {attribute:42}.</p>';
    $note->entity->entry = $rawEntry;
    $note->entity->saveQuietly();

    $response = $this->get(route('entities.edit', [1, $note->entity]))
        ->assertSuccessful();

    preg_match('/class="tiptap-editor entity-content" data-content="([^"]*)"/', $response->getContent(), $matches);
    expect($matches)->toHaveCount(2);

    $dataContent = html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8');

    expect($dataContent)->toBe($rawEntry)
        ->not->toContain('class="mention"')
        ->not->toContain('advanced-mention-name');
});

it('passes raw bracket mentions to the tiptap editor when copying an entry', function () {
    $this->asUser()->withCampaign();
    auth()->user()->saveSettings(['editor' => 'tiptap'])->save();

    $target = Character::factory()->create(['campaign_id' => 1, 'name' => 'Aeloria']);
    $source = Note::factory()->create(['campaign_id' => 1]);
    $rawEntry = '<p>Copied [character:' . $target->entity->id . ']</p>';
    $source->entity->entry = $rawEntry;
    $source->entity->saveQuietly();

    $response = $this->get(route('notes.create', [1, 'copy' => $source->entity->id, 'template' => true]))
        ->assertSuccessful();

    preg_match('/class="tiptap-editor entity-content" data-content="([^"]*)"/', $response->getContent(), $matches);
    expect($matches)->toHaveCount(2);

    $dataContent = html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8');

    expect($dataContent)->toBe($rawEntry)
        ->not->toContain('class="mention"');
});

it('restores old input in the tiptap editor after validation errors', function () {
    $this->asUser()->withCampaign();
    auth()->user()->saveSettings(['editor' => 'tiptap'])->save();

    $note = Note::factory()->create(['campaign_id' => 1]);
    $note->entity->entry = '<p>Original</p>';
    $note->entity->saveQuietly();

    $submitted = '<p>Unsaved draft [character:99]</p>';

    $response = $this->withSession(['_old_input' => ['entry' => $submitted]])
        ->get(route('entities.edit', [1, $note->entity]))
        ->assertSuccessful();

    preg_match('/class="tiptap-editor entity-content" data-content="([^"]*)"/', $response->getContent(), $matches);
    expect($matches)->toHaveCount(2);

    $dataContent = html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8');

    expect($dataContent)->toBe($submitted);
});

it('still renders legacy mention anchors for non-tiptap editors', function () {
    $this->asUser()->withCampaign();
    auth()->user()->saveSettings(['editor' => 'legacy'])->save();

    $target = Character::factory()->create(['campaign_id' => 1, 'name' => 'Aeloria']);
    $note = Note::factory()->create(['campaign_id' => 1]);
    $note->entity->entry = '<p>Met [character:' . $target->entity->id . ']</p>';
    $note->entity->saveQuietly();

    $this->get(route('entities.edit', [1, $note->entity]))
        ->assertSuccessful()
        ->assertSee('data-mention="[character:' . $target->entity->id . ']"', false);
});
