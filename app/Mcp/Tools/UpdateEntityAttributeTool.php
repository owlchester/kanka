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

#[Description('Updates an existing attribute (property) on an entity.')]
#[IsDestructive(false)]
class UpdateEntityAttributeTool extends Tool
{
    use RecordsToolUsage;

    public function handle(Request $request, CampaignContext $context): ResponseFactory
    {
        $this->recordUsage();

        $arguments = $request->validate([
            'campaign_id' => ['required', 'integer', 'min:1'],
            'entity_id' => ['required', 'integer', 'min:1'],
            'attribute_id' => ['required', 'integer', 'min:1'],
            'name' => ['sometimes', 'string', 'min:1', 'max:191'],
            'value' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'type' => ['sometimes', 'string', 'in:standard,block,checkbox,section,number,list'],
            'is_private' => ['sometimes', 'boolean'],
            'is_pinned' => ['sometimes', 'boolean'],
            'is_hidden' => ['sometimes', 'boolean'],
            'default_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $updatableKeys = ['name', 'value', 'type', 'is_private', 'is_pinned', 'is_hidden', 'default_order'];
        $hasUpdates = false;
        foreach ($updatableKeys as $key) {
            if (array_key_exists($key, $arguments)) {
                $hasUpdates = true;
                break;
            }
        }

        if (! $hasUpdates) {
            throw ValidationException::withMessages([
                'attribute_id' => ['Provide at least one field to update.'],
            ]);
        }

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

        $isAdmin = $user->can('admin', $campaign);
        if ($attribute->is_private && ! $isAdmin) {
            abort(404);
        }

        if (array_key_exists('is_private', $arguments) && ! $isAdmin) {
            abort(403);
        }

        if (array_key_exists('name', $arguments)) {
            $name = trim(Purify::clean((string) $arguments['name']));
            if ($name === '') {
                throw ValidationException::withMessages([
                    'name' => ['The name field cannot be empty.'],
                ]);
            }
            $attribute->name = $name;
        }

        if (array_key_exists('type', $arguments)) {
            $attribute->type_id = $this->resolveType((string) $arguments['type']);
        }

        if (array_key_exists('value', $arguments)) {
            $effectiveType = $attribute->type_id ?? AttributeType::Standard;
            $attribute->setValue($this->normalizeValue($effectiveType, $arguments['value']));
        } elseif (array_key_exists('type', $arguments) && $attribute->type_id === AttributeType::Section) {
            $attribute->value = null;
        }

        if (array_key_exists('is_private', $arguments)) {
            $attribute->is_private = (bool) $arguments['is_private'];
        }

        if (array_key_exists('is_pinned', $arguments)) {
            $attribute->is_pinned = (bool) $arguments['is_pinned'];
        }

        if (array_key_exists('is_hidden', $arguments)) {
            $attribute->is_hidden = (bool) $arguments['is_hidden'];
        }

        if (array_key_exists('default_order', $arguments)) {
            $attribute->default_order = (int) $arguments['default_order'];
        }

        $attribute->save();
        $entity->touchSilently();

        $type = $attribute->type_id ?? AttributeType::Standard;

        return Response::structured([
            'id' => $attribute->id,
            'entity_id' => $entity->id,
            'campaign_id' => $campaign->id,
            'name' => $attribute->name,
            'type' => strtolower($type->name),
            'type_id' => $type->value,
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
            'attribute_id' => $schema->integer()->description('ID of the attribute to update.')->required(),
            'name' => $schema->string()->description('New attribute name.'),
            'value' => $schema->string()->description('New attribute value (pass empty string to clear). For checkbox attributes, use "1"/"true" or "0"/"false".'),
            'type' => $schema->string()->description('Attribute type: standard, block, checkbox, section, number, or list.'),
            'is_private' => $schema->boolean()->description('Whether the attribute is private to campaign admins (admins only).'),
            'is_pinned' => $schema->boolean()->description('Whether to pin this attribute on the entity overview.'),
            'is_hidden' => $schema->boolean()->description('Whether this attribute is hidden from the main attribute list.'),
            'default_order' => $schema->integer()->description('Sort order for the attribute.'),
        ];
    }
}
