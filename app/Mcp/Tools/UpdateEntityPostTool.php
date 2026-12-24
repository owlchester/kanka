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
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Stevebauman\Purify\Facades\Purify;

#[Description('Updates an existing article (post) on an entity (title, content with replace or append mode, visibility, or position).')]
#[IsDestructive(false)]
class UpdateEntityPostTool extends Tool
{
    use RecordsToolUsage;

    public function handle(Request $request, CampaignContext $context): ResponseFactory
    {
        $this->recordUsage();

        $arguments = $request->validate([
            'campaign_id' => ['required', 'integer', 'min:1'],
            'entity_id' => ['required', 'integer', 'min:1'],
            'post_id' => ['required', 'integer', 'min:1'],
            'name' => ['sometimes', 'string', 'min:1', 'max:191'],
            'entry' => ['sometimes', 'string', 'min:1', 'max:20000'],
            'entry_mode' => ['sometimes', 'string', 'in:replace,append'],
            'visibility' => ['sometimes', 'string', 'in:admin,all,self'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ]);

        $updatableKeys = ['name', 'entry', 'visibility', 'position'];
        $hasUpdates = false;
        foreach ($updatableKeys as $key) {
            if (array_key_exists($key, $arguments)) {
                $hasUpdates = true;
                break;
            }
        }

        if (! $hasUpdates) {
            throw ValidationException::withMessages([
                'post_id' => ['Provide at least one field to update.'],
            ]);
        }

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

        Gate::forUser($user)->authorize('post', [$entity, 'edit', $post]);

        if (array_key_exists('name', $arguments)) {
            $name = trim((string) $arguments['name']);
            if ($name === '') {
                throw ValidationException::withMessages([
                    'name' => ['The name field cannot be empty.'],
                ]);
            }
            $post->name = $name;
        }

        if (array_key_exists('entry', $arguments)) {
            $entryMode = (string) ($arguments['entry_mode'] ?? 'replace');
            $entryHtml = Purify::clean(Str::markdown((string) $arguments['entry']));

            if ($entryMode === 'append') {
                $existing = (string) ($post->entry ?? '');
                $post->entry = $existing !== '' ? $existing . "\n" . $entryHtml : $entryHtml;
            } else {
                $post->entry = $entryHtml;
            }
        }

        if (array_key_exists('visibility', $arguments)) {
            Gate::forUser($user)->authorize('visibility', [$post, $campaign]);

            $isAdmin = $user->can('admin', $campaign);
            $requestedVisibility = (string) $arguments['visibility'];

            if ($requestedVisibility === 'admin' && ! $isAdmin) {
                abort(403);
            }

            $post->visibility_id = match ($requestedVisibility) {
                'self' => Visibility::Self,
                'admin' => Visibility::Admin,
                default => Visibility::All,
            };
        }

        if (array_key_exists('position', $arguments)) {
            $post->position = (int) $arguments['position'];
        }

        $post->save();
        $post->refresh();

        return Response::structured([
            'id' => $post->id,
            'entity_id' => $entity->id,
            'campaign_id' => $campaign->id,
            'name' => $post->name,
            'visibility' => $post->visibility_id?->value,
            'position' => $post->position,
            'updated_at' => $post->updated_at?->toIso8601String(),
            'entity_url' => $entity->url(),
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
            'post_id' => $schema->integer()->description('ID of the post to update.')->required(),
            'name' => $schema->string()->description('New article title.'),
            'entry' => $schema->string()->description('Markdown article content.'),
            'entry_mode' => $schema->string()->description('How to apply entry: replace (default) or append to existing post content.'),
            'visibility' => $schema->string()->description('Visibility: admin (admins only), all, or self.'),
            'position' => $schema->integer()->description('Optional sort position of the post on the entity.'),
        ];
    }
}
