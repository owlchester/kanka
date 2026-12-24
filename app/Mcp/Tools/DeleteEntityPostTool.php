<?php

namespace App\Mcp\Tools;

use App\Enums\Visibility;
use App\Mcp\Services\CampaignContext;
use App\Mcp\Tools\Concerns\RecordsToolUsage;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Soft-deletes an article (post) from an entity if the user has permission.')]
#[IsDestructive(true)]
class DeleteEntityPostTool extends Tool
{
    use RecordsToolUsage;

    public function handle(Request $request, CampaignContext $context): ResponseFactory
    {
        $this->recordUsage();

        $arguments = $request->validate([
            'campaign_id' => ['required', 'integer', 'min:1'],
            'entity_id' => ['required', 'integer', 'min:1'],
            'post_id' => ['required', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $campaign = $context->campaign($user, (int) $arguments['campaign_id']);

        /** @var Entity $entity */
        $entity = Entity::query()
            ->where('campaign_id', $campaign->id)
            ->findOrFail((int) $arguments['entity_id']);

        /** @var Post $post */
        $post = $entity->posts()->findOrFail((int) $arguments['post_id']);

        abort_unless($this->canSeePost($user, $campaign, $post), 404);

        Gate::forUser($user)->authorize('post', [$entity, 'delete']);

        $id = $post->id;
        $name = $post->name;

        $post->delete();

        return Response::structured([
            'deleted' => true,
            'id' => $id,
            'entity_id' => $entity->id,
            'campaign_id' => $campaign->id,
            'name' => $name,
        ]);
    }

    protected function canSeePost(User $user, Campaign $campaign, Post $post): bool
    {
        return match ($post->visibility_id) {
            Visibility::All, Visibility::Member => true,
            Visibility::Admin => $user->can('admin', $campaign),
            Visibility::AdminSelf => $user->can('admin', $campaign) || (int) $post->created_by === (int) $user->id,
            Visibility::Self => (int) $post->created_by === (int) $user->id,
        };
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'campaign_id' => $schema->integer()->description('ID returned by list_campaigns.')->required(),
            'entity_id' => $schema->integer()->description('Target entity ID.')->required(),
            'post_id' => $schema->integer()->description('ID of the post to delete.')->required(),
        ];
    }
}
