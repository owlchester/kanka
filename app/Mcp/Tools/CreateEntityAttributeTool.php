<?php

namespace App\Mcp\Tools;

use App\Enums\AttributeType;
use App\Mcp\Services\CampaignContext;
use App\Mcp\Tools\Concerns\RecordsToolUsage;
use App\Models\Attribute;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Stevebauman\Purify\Facades\Purify;

#[Description('Creates a new attribute (property) on an entity.')]
#[IsDestructive(false)]
class CreateEntityAttributeTool extends Tool
{
    use RecordsToolUsage;

    public function handle(Request $request, CampaignContext $context): ResponseFactory
    {
        $this->recordUsage();

        $arguments = $request->validate([
            'campaign_id' => ['required', 'integer', 'min:1'],
            'entity_id' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'min:1', 'max:191'],
            'value' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'type' => ['sometimes', 'string', 'in:standard,block,checkbox,section,number,list'],
            'is_private' => ['sometimes', 'boolean'],
            'is_pinned' => ['sometimes', 'boolean'],
            'is_hidden' => ['sometimes', 'boolean'],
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

        $isAdmin = $user->can('admin', $campaign);
        if (array_key_exists('is_private', $arguments) && (bool) $arguments['is_private'] && ! $isAdmin) {
            abort(403);
        }

        $name = trim(Purify::clean((string) $arguments['name']));
        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => ['The name field cannot be empty.'],
            ]);
        }

        $type = $this->resolveType((string) ($arguments['type'] ?? 'standard'));
        $value = $this->normalizeValue($type, $arguments['value'] ?? null);

        $attribute = new Attribute;
        $attribute->entity_id = $entity->id;
        $attribute->name = $name;
        $attribute->type_id = $type;
        $attribute->setValue($value);
        $attribute->is_private = $isAdmin ? (bool) ($arguments['is_private'] ?? false) : false;
        $attribute->is_pinned = (bool) ($arguments['is_pinned'] ?? false);
        $attribute->is_hidden = (bool) ($arguments['is_hidden'] ?? false);
        $attribute->default_order = ((int) $entity->attributes()->max('default_order')) + 1;
        $attribute->save();

        $entity->touchSilently();

        return Response::structured([
            'id' => $attribute->id,
            'entity_id' => $entity->id,
            'campaign_id' => $campaign->id,
            'name' => $attribute->name,
            'type' => strtolower($type->name),
            'type_id' => $attribute->type_id->value,
            'value' => $attribute->isCheckbox() ? (bool) $attribute->value : $attribute->value,
            'is_private' => (bool) $attribute->is_private,
            'is_pinned' => (bool) $attribute->is_pinned,
            'is_hidden' => (bool) $attribute->is_hidden,
            'default_order' => $attribute->default_order,
        ]);
    }

    protected function resolveType(string $type): AttributeType
    {
        return match ($type) {
            'block' => AttributeType::Block,
            'checkbox' => AttributeType::Checkbox,
            'section' => AttributeType::Section,
            'number' => AttributeType::Number,
            'list' => AttributeType::List,
            default => AttributeType::Standard,
        };
    }

    protected function normalizeValue(AttributeType $type, ?string $rawValue): ?string
    {
        if ($type === AttributeType::Section) {
            return null;
        }

        if ($type === AttributeType::Checkbox) {
            $normalized = strtolower(trim((string) ($rawValue ?? '')));

            return in_array($normalized, ['1', 'true', 'yes', 'on'], true) ? '1' : '0';
        }

        if ($rawValue === null || $rawValue === '') {
            return null;
        }

        $cleaned = Purify::clean($rawValue);

        return $cleaned === '' ? null : $cleaned;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'campaign_id' => $schema->integer()->description('ID returned by list_campaigns.')->required(),
            'entity_id' => $schema->integer()->description('Target entity ID.')->required(),
            'name' => $schema->string()->description('Attribute name (e.g. "Class", "Armor Class", "Level").')->required(),
            'value' => $schema->string()->description('Attribute value. For checkbox attributes, use "1"/"true" or "0"/"false".'),
            'type' => $schema->string()->description('Attribute type: standard (default), block, checkbox, section, number, or list.'),
            'is_private' => $schema->boolean()->description('Whether the attribute is private to campaign admins (admins only, defaults to false).'),
            'is_pinned' => $schema->boolean()->description('Whether to pin this attribute on the entity overview (defaults to false).'),
            'is_hidden' => $schema->boolean()->description('Whether this attribute is hidden from the main attribute list (defaults to false).'),
        ];
    }
}
