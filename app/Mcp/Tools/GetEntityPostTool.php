<?php

namespace App\Mcp\Tools;

use App\Mcp\Services\CampaignContext;
use App\Mcp\Tools\Concerns\RecordsToolUsage;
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
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Returns a single visible post (article) on an entity with paginated entry text. Use entry_offset and entry_limit to read long posts in full.')]
#[IsReadOnly]
#[IsIdempotent]
class GetEntityPostTool extends Tool
{
    use RecordsToolUsage;

    public function handle(Request $request, CampaignContext $context): ResponseFactory
    {
        $this->recordUsage();

        $arguments = $request->validate([
            'campaign_id' => ['required', 'integer', 'min:1'],
            'entity_id' => ['required', 'integer', 'min:1'],
            'post_id' => ['required', 'integer', 'min:1'],
            'entry_offset' => ['sometimes', 'integer', 'min:0', 'max:10000000'],
            'entry_limit' => ['sometimes', 'integer', 'min:1', 'max:20000'],
        ]);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $campaign = $context->campaign($user, (int) $arguments['campaign_id']);
        $entity = Entity::query()->where('campaign_id', $campaign->id)->findOrFail($arguments['entity_id']);
        Gate::forUser($user)->authorize('view', $entity);

        /** @var Post $post */
        $post = $entity->posts()->findOrFail($arguments['post_id']);

        $entry = (string) ($post->entry ?? '');
        $entryLength = mb_strlen($entry);
        $entryOffset = (int) ($arguments['entry_offset'] ?? 0);
        $entryLimit = (int) ($arguments['entry_limit'] ?? 20000);
        $entryNextOffset = $entryOffset + min($entryLimit, max($entryLength - $entryOffset, 0));
        if ($entryNextOffset >= $entryLength) {
            $entryNextOffset = null;
        }

        return Response::structured([
            'id' => $post->id,
            'entity_id' => $entity->id,
            'campaign_id' => $campaign->id,
            'name' => $post->name,
            'entry' => mb_substr($entry, $entryOffset, $entryLimit),
            'entry_length' => $entryLength,
            'entry_offset' => $entryOffset,
            'entry_next_offset' => $entryNextOffset,
            'updated_at' => $post->updated_at?->toIso8601String(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'campaign_id' => $schema->integer()->description('ID returned by list_campaigns.')->required(),
            'entity_id' => $schema->integer()->description('Kanka entity ID, not the ID of its module-specific child record.')->required(),
            'post_id' => $schema->integer()->description('ID of the post to retrieve.')->required(),
            'entry_offset' => $schema->integer()->description('Character offset to continue reading a long post.'),
            'entry_limit' => $schema->integer()->description('Maximum entry characters to return (at most 20000).'),
        ];
    }
}
