<?php

namespace App\Mcp\Tools;

use App\Mcp\Services\CampaignContext;
use App\Mcp\Tools\Concerns\RecordsToolUsage;
use App\Models\Character;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Stevebauman\Purify\Facades\Purify;

#[Description('Updates an existing entity in a campaign (name, type, description/entry with replace or append mode, privacy for admins, and character profile fields for characters).')]
#[IsDestructive(false)]
class UpdateEntityTool extends Tool
{
    use RecordsToolUsage;

    public function handle(Request $request, CampaignContext $context): ResponseFactory
    {
        $this->recordUsage();

        $arguments = $request->validate([
            'campaign_id' => ['required', 'integer', 'min:1'],
            'entity_id' => ['required', 'integer', 'min:1'],
            'name' => ['sometimes', 'string', 'min:1', 'max:191'],
            'type' => ['sometimes', 'nullable', 'string', 'max:191'],
            'entry' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'entry_mode' => ['sometimes', 'string', 'in:replace,append'],
            'is_private' => ['sometimes', 'boolean'],
            'title' => ['sometimes', 'nullable', 'string', 'max:191'],
            'age' => ['sometimes', 'nullable', 'string', 'max:25'],
            'sex' => ['sometimes', 'nullable', 'string', 'max:45'],
            'pronouns' => ['sometimes', 'nullable', 'string', 'max:45'],
        ]);

        $updatableKeys = ['name', 'type', 'entry', 'is_private', 'title', 'age', 'sex', 'pronouns'];
        $hasUpdates = false;
        foreach ($updatableKeys as $key) {
            if (array_key_exists($key, $arguments)) {
                $hasUpdates = true;
                break;
            }
        }

        if (! $hasUpdates) {
            throw ValidationException::withMessages([
                'entity_id' => ['Provide at least one field to update.'],
            ]);
        }

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $campaign = $context->campaign($user, (int) $arguments['campaign_id']);

        /** @var Entity $entity */
        $entity = Entity::query()
            ->with(['entityType', 'child'])
            ->where('campaign_id', $campaign->id)
            ->findOrFail((int) $arguments['entity_id']);

        Gate::forUser($user)->authorize('update', $entity);

        if (array_key_exists('is_private', $arguments)) {
            Gate::forUser($user)->authorize('privacy', [$entity, $campaign]);
        }

        $characterFields = ['title', 'age', 'sex', 'pronouns'];
        $providedCharacterFields = array_values(array_filter(
            $characterFields,
            fn (string $field): bool => array_key_exists($field, $arguments)
        ));

        $character = $entity->child instanceof Character ? $entity->child : null;
        if ($providedCharacterFields !== [] && ! $character instanceof Character) {
            throw ValidationException::withMessages([
                $providedCharacterFields[0] => ['Character fields (title, age, sex, pronouns) can only be updated on character entities.'],
            ]);
        }

        $entityDirty = false;

        if (array_key_exists('name', $arguments)) {
            $name = trim((string) $arguments['name']);
            if ($name === '') {
                throw ValidationException::withMessages([
                    'name' => ['The name field cannot be empty.'],
                ]);
            }
            $entity->name = $name;
            $entityDirty = true;
        }

        if (array_key_exists('type', $arguments)) {
            $entity->type = filled($arguments['type']) ? trim((string) $arguments['type']) : null;
            $entityDirty = true;
        }

        if (array_key_exists('entry', $arguments)) {
            $entryMode = (string) ($arguments['entry_mode'] ?? 'replace');
            $entryHtml = filled($arguments['entry'])
                ? Purify::clean(Str::markdown((string) $arguments['entry']))
                : null;

            if ($entryMode === 'append') {
                if ($entryHtml !== null) {
                    $existing = (string) ($entity->entry ?? '');
                    $entity->entry = $existing !== '' ? $existing . "\n" . $entryHtml : $entryHtml;
                    $entityDirty = true;
                }
            } else {
                $entity->entry = $entryHtml;
                $entityDirty = true;
            }
        }

        if (array_key_exists('is_private', $arguments)) {
            $entity->is_private = (bool) $arguments['is_private'];
            $entityDirty = true;
        }

        if ($entityDirty) {
            $entity->save();
        }

        if ($character instanceof Character && $providedCharacterFields !== []) {
            foreach ($providedCharacterFields as $field) {
                $value = $arguments[$field];
                $character->{$field} = filled($value) ? trim((string) $value) : null;
            }
            $character->save();
            if (! $entityDirty) {
                $entity->touchSilently();
            }
        }

        $entity->refresh();

        return Response::structured([
            'id' => $entity->id,
            'campaign_id' => $campaign->id,
            'name' => $entity->name,
            'module' => [
                'id' => $entity->entityType->id,
                'code' => $entity->entityType->code,
                'name' => $entity->entityType->name(),
            ],
            'type' => $entity->type,
            'is_private' => (bool) $entity->is_private,
            'character' => $character instanceof Character ? [
                'title' => $character->title,
                'age' => $character->age,
                'sex' => $character->sex,
                'pronouns' => $character->pronouns,
            ] : null,
            'updated_at' => $entity->updated_at?->toIso8601String(),
            'url' => $entity->url(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'campaign_id' => $schema->integer()->description('ID returned by list_campaigns.')->required(),
            'entity_id' => $schema->integer()->description('Kanka entity ID to update.')->required(),
            'name' => $schema->string()->description('New entity name.'),
            'type' => $schema->string()->description('New entity subtype label (pass empty string to clear).'),
            'entry' => $schema->string()->description('Markdown description/entry content (pass empty string with replace mode to clear).'),
            'entry_mode' => $schema->string()->description('How to apply entry: replace (default) or append to existing entry.'),
            'is_private' => $schema->boolean()->description('Whether the entity is private to admins (campaign admins only).'),
            'title' => $schema->string()->description('Character title (characters only).'),
            'age' => $schema->string()->description('Character age, up to 25 characters (characters only).'),
            'sex' => $schema->string()->description('Character sex/gender, up to 45 characters (characters only).'),
            'pronouns' => $schema->string()->description('Character pronouns, up to 45 characters (characters only).'),
        ];
    }
}
