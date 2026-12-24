<?php

namespace App\Mcp\Tools;

use App\Mcp\Services\CampaignContext;
use App\Mcp\Tools\Concerns\RecordsToolUsage;
use App\Models\Attribute;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Deletes an attribute (property) from an entity.')]
#[IsDestructive(true)]
class DeleteEntityAttributeTool extends Tool
{
    use RecordsToolUsage;

    public function handle(Request $request, CampaignContext $context): ResponseFactory
    {
        $this->recordUsage();

        $arguments = $request->validate([
            'campaign_id' => ['required', 'integer', 'min:1'],
            'entity_id' => ['required', 'integer', 'min:1'],
            'attribute_id' => ['required', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $campaign = $context->campaign($user, (int) $arguments['campaign_id']);

        /** @var Entity $entity */
        $entity = Entity::query()
            ->where('campaign_id', $campaign->id)
            ->findOrFail((int) $arguments['entity_id']);

        Gate::forUser($user)->authorize('update', $entity);
        Gate::forUser($user)->authorize('viewAttributes', [$entity, $campaign]);
        Gate::forUser($user)->authorize('attributes', [$entity, $campaign]);

        /** @var Attribute $attribute */
        $attribute = $entity->attributes()->findOrFail((int) $arguments['attribute_id']);

        if ($attribute->is_private && ! $user->can('admin', $campaign)) {
            abort(404);
        }

        $id = $attribute->id;
        $name = $attribute->name;

        $attribute->delete();
        $entity->touchSilently();

        return Response::structured([
            'deleted' => true,
            'id' => $id,
            'entity_id' => $entity->id,
            'campaign_id' => $campaign->id,
            'name' => $name,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'campaign_id' => $schema->integer()->description('ID returned by list_campaigns.')->required(),
            'entity_id' => $schema->integer()->description('Target entity ID.')->required(),
            'attribute_id' => $schema->integer()->description('ID of the attribute to delete.')->required(),
        ];
    }
}
