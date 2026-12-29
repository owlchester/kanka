<?php

namespace App\Mcp\Tools;

use App\Enums\Kinship;
use App\Enums\KinshipSubtype;
use App\Enums\Visibility;
use App\Mcp\Services\CampaignContext;
use App\Mcp\Tools\Concerns\RecordsToolUsage;
use App\Models\Entity;
use App\Models\Relation;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Stevebauman\Purify\Facades\Purify;

#[Description('Creates a relationship link between two visible entities in a campaign. Defaults to admin-only visibility for campaign admins.')]
#[IsDestructive(false)]
class CreateRelationTool extends Tool
{
    use RecordsToolUsage;

    public function handle(Request $request, CampaignContext $context): ResponseFactory
    {
        $this->recordUsage();

        $arguments = $request->validate([
            'campaign_id' => ['required', 'integer', 'min:1'],
            'owner_entity_id' => ['required', 'integer', 'min:1'],
            'target_entity_id' => ['required', 'integer', 'min:1'],
            'relation' => ['required_without:kinship', 'nullable', 'string', 'min:1', 'max:191'],
            'kinship' => ['sometimes', 'nullable', Rule::enum(Kinship::class)],
            'kinship_subtype' => ['sometimes', 'nullable', Rule::enum(KinshipSubtype::class)],
            'two_way' => ['sometimes', 'boolean'],
            'attitude' => ['sometimes', 'integer', 'min:-100', 'max:100'],
            'visibility' => ['sometimes', 'string', 'in:admin,all,self'],
        ]);

        $kinship = ! empty($arguments['kinship']) ? Kinship::from((string) $arguments['kinship']) : null;
        $subtype = ! empty($arguments['kinship_subtype']) ? KinshipSubtype::from((string) $arguments['kinship_subtype']) : null;

        if ($subtype !== null && $kinship === null) {
            throw ValidationException::withMessages([
                'kinship_subtype' => ['kinship_subtype requires kinship to be set.'],
            ]);
        }

        if ($kinship !== null && $subtype !== null && ! $subtype->isValidFor($kinship)) {
            throw ValidationException::withMessages([
                'kinship_subtype' => ['kinship_subtype is not valid for the given kinship.'],
            ]);
        }

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        if ((int) $arguments['owner_entity_id'] === (int) $arguments['target_entity_id']) {
            throw ValidationException::withMessages([
                'target_entity_id' => ['Target entity must be different from owner entity.'],
            ]);
        }

        $campaign = $context->campaign($user, (int) $arguments['campaign_id']);

        $owner = Entity::query()
            ->where('campaign_id', $campaign->id)
            ->findOrFail((int) $arguments['owner_entity_id']);
        $target = Entity::query()
            ->where('campaign_id', $campaign->id)
            ->findOrFail((int) $arguments['target_entity_id']);

        Gate::forUser($user)->authorize('update', $owner);
        Gate::forUser($user)->authorize('view', $target);

        $isAdmin = $user->can('admin', $campaign);
        $requestedVisibility = (string) ($arguments['visibility'] ?? ($isAdmin ? 'admin' : 'all'));

        $visibility = match ($requestedVisibility) {
            'self' => Visibility::Self,
            'admin' => $isAdmin ? Visibility::Admin : Visibility::All,
            default => Visibility::All,
        };

        $relationText = ! empty($arguments['relation'])
            ? trim(strip_tags(Purify::clean((string) $arguments['relation'])))
            : $kinship?->defaultLabel();

        $relation = Relation::create([
            'campaign_id' => $campaign->id,
            'owner_id' => $owner->id,
            'target_id' => $target->id,
            'relation' => $relationText,
            'kinship' => $kinship,
            'kinship_subtype' => $subtype,
            'attitude' => (int) ($arguments['attitude'] ?? 0),
            'visibility_id' => $visibility,
        ]);

        $shouldMirror = array_key_exists('two_way', $arguments)
            ? (bool) $arguments['two_way']
            : $kinship !== null;

        if ($shouldMirror) {
            $relation->createMirror();
            $relation->refresh();
        }

        return Response::structured([
            'id' => $relation->id,
            'owner_entity_id' => $owner->id,
            'target_entity_id' => $target->id,
            'relation' => $relation->relation,
            'kinship' => $relation->kinship?->value,
            'kinship_subtype' => $relation->kinship_subtype?->value,
            'mirror_id' => $relation->mirror_id,
            'attitude' => $relation->attitude,
            'visibility' => $visibility->value,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'campaign_id' => $schema->integer()->description('ID returned by list_campaigns.')->required(),
            'owner_entity_id' => $schema->integer()->description('Source entity ID.')->required(),
            'target_entity_id' => $schema->integer()->description('Target entity ID.')->required(),
            'relation' => $schema->string()->description('Relationship label (e.g. "owes gold to", "ally of"). Optional when kinship is set.'),
            'kinship' => $schema->string()->description('Optional family-tree kinship primitive: parent, child, partner, or sibling.'),
            'kinship_subtype' => $schema->string()->description('Optional kinship subtype: biological, adopted, foster, step, bastard (for parent/child); full, half, adopted, step, foster (for sibling); married, betrothed, partner, divorced, widowed, affair (for partner).'),
            'two_way' => $schema->boolean()->description('Create a mirrored inverse relation on the target entity. Defaults to true when kinship is set.'),
            'attitude' => $schema->integer()->description('Optional attitude score from -100 to 100 (default 0).'),
            'visibility' => $schema->string()->description('Visibility: admin (default for admins), all, or self.'),
        ];
    }
}
