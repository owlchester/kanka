<?php

namespace App\Services\QuickCreator;

use App\Enums\EntityTypeCode;
use App\Http\Requests\StoreCharacter;
use App\Http\Requests\StoreCustomEntity;
use App\Http\Requests\StorePost;
use App\Models\Entity;
use App\Models\EntityType;
use App\Models\Family;
use App\Models\Location;
use App\Models\Post;
use App\Models\Race;
use App\Models\Tag;
use App\Services\Entity\CopyService;
use App\Services\Entity\CreatorPermissionService;
use App\Services\Entity\EntitySaveService;
use App\Services\Entity\Relations\EntityRelationsServiceFactory;
use App\Services\Entity\RemindableService;
use App\Services\Entity\StandardEntityCreationService;
use App\Services\Entity\TagFormSyncService;
use App\Traits\CampaignAware;
use App\Traits\CreatesEntityFromName;
use App\Traits\EntityTypeAware;
use App\Traits\RequestAware;
use App\Traits\UserAware;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProcessService
{
    use CampaignAware;
    use CreatesEntityFromName;
    use EntityTypeAware;
    use RequestAware;
    use UserAware;

    /** @var Entity[]|Post[] */
    protected array $new = [];

    /** Fields as processed after creating dynamic elements */
    protected array $inputFields;

    protected Entity $template;

    protected Entity $entity;

    public function __construct(
        protected CopyService $copyService,
        protected EntitySaveService $entitySaveService,
        protected EntityRelationsServiceFactory $relationsFactory,
        protected StandardEntityCreationService $entityCreationService,
        protected TagFormSyncService $tagFormSyncService,
        protected RemindableService $remindableService,
    ) {}

    public function entity()
    {
        $names = explode(PHP_EOL, str_replace("\r", '', $this->request->get('name')));
        $values = $this->request->all();

        // Prepare the data
        unset($values['names'], $values['_multi'], $values['_target']);

        // Remove target as we need that for something else
        if (! empty($values['entry'])) {
            $values['entry'] = nl2br($values['entry']);
        } elseif ($this->entityType->id == EntityTypeCode::Note->id()) {
            $values['entry'] = '';
        }

        // Prepare the validator
        $requestValidator = '\App\Http\Requests\Store' . ucfirst(Str::camel($this->entityType->code));
        if ($this->entityType->isCustom()) {
            $requestValidator = StoreCustomEntity::class;
        }

        /** @var StoreCharacter $validator */
        $validator = $requestValidator::createFrom($this->request);

        // Handle dynamic elements
        $this->inputFields = $values;

        $this->dynamicTags()
            ->dynamicParent($this->entityType)
            ->dynamicLocations()
            ->dynamicLocation();
        if ($this->entityType->isCharacter()) {
            $this->dynamicFamilies()
                ->dynamicRaces();
        }

        $this->loadTemplate();
        $this->entitySaveService->campaign($this->campaign)->skipPermissions();

        $values = $this->inputFields;
        $rules = $validator->quickCreatorRules();

        foreach ($names as $name) {
            if ($name == '') {
                continue;
            }

            $values['name'] = $name;
            $values = $this->validateEntity($values, $rules);

            $model = null;
            if ($this->entityType->isCustom()) {
                $this->entity = new Entity(Arr::only($values, Entity::CREATION_FIELDS));
                $this->entity->campaign_id = $this->campaign->id;
                $this->entity->type_id = $this->entityType->id;
                $this->entity->save();
                app(CreatorPermissionService::class)
                    ->entity($this->entity)
                    ->user(auth()->user())
                    ->grant();
            } else {
                $model = $this->entityCreationService
                    ->campaign($this->campaign)
                    ->entityType($this->entityType)
                    ->create($values);
                $this->entity = $model->entity;
            }

            $this->entitySaveService->entity($this->entity)->save(Arr::except($values, ['entry_dates']), $this->request);
            if ($model !== null) {
                $this->relationsFactory->for($this->entity)?->save($model, $values);
            }
            $this->new[] = $this->entity;
            $this->copyTemplateRelations();
            $this->entitySaveService->saveEntryDates($values['entry_dates'] ?? []);
        }

        // If no entity was created, we throw the standard error
        if (empty($this->new)) {
            $this->validateEntity($values, $rules);
        }
    }

    public function post(): self
    {
        $names = explode(PHP_EOL, str_replace("\r", '', $this->request->get('name')));
        $values = $this->request->all();

        // Prepare the data
        unset($values['names'], $values['_multi'], $values['_target']);

        // Remove target as we need that for something else

        if (! empty($values['entry'])) {
            $values['entry'] = nl2br($values['entry']);
        }

        // Prepare the validator
        $validator = new StorePost;
        $rules = $validator->rules();
        $rules['entity_id'] = 'required|integer|exists:entities,id';

        // Handle dynamic elements
        $this->inputFields = $values;
        $values = $this->inputFields;

        foreach ($names as $name) {
            if (empty($name)) {
                continue;
            }

            $values['name'] = $name;
            // If position = 0 the post's position is last, else the post's position is first.
            $values = $this->validateEntity($values, $rules);
            if (($values['position'] ?? 0) == 0) {
                $new = Post::create($values);
            } else {
                $entity = Entity::find($values['entity_id']);
                $entity->posts()->increment('position');
                $values['position'] = 1;
                $new = Post::create($values);
            }
            $this->tagFormSyncService->sync($new, $this->request);
            $this->remindableService->save($new, $this->request);
            $this->new[] = $new;
        }

        // If no entity was created, we throw the standard error
        if (empty($this->new)) {
            $this->validateEntity($values, $rules);
        }

        return $this;
    }

    public function first(): Post|Entity
    {
        return Arr::first($this->new);
    }

    public function count(): int
    {
        return count($this->new);
    }

    public function links(): array
    {
        $links = [];
        foreach ($this->new as $new) {
            if ($new instanceof Post) {
                $links[] = '<a href="' . $new->entity->url() . '" class="text-link">' . $new->name . '</a>';
            } else {
                $links[] = '<a href="' . $new->url() . '" class="text-link">' . $new->name . '</a>';
            }
        }

        return $links;
    }

    /**
     * Validate an entity's request to make sure data doesn't contain erroneous info
     */
    protected function validateEntity(array $data, array $rules)
    {
        return Validator::make(
            $data,
            $rules,
        )->validate();
    }

    protected function dynamicLocation(): self
    {
        if (! $this->request->has('location_id')) {
            return $this;
        }

        $resolved = $this->resolveNewModels(
            [$this->request->get('location_id')],
            Location::class,
            EntityTypeCode::Location->id(),
        );

        $this->inputFields['location_id'] = Arr::first($resolved);

        return $this;
    }

    protected function dynamicTags(): self
    {
        if (! $this->request->has('tags') && ! $this->request->has('save-tags')) {
            return $this;
        }

        $this->inputFields['tags'] = $this->resolveNewModels(
            $this->request->get('tags', []),
            Tag::class,
            EntityTypeCode::Tag->id(),
        );

        return $this;
    }

    protected function dynamicLocations(): self
    {
        if (! $this->request->has('locations') && ! $this->request->has('save_locations')) {
            return $this;
        }

        $this->inputFields['locations'] = $this->resolveNewModels(
            $this->request->get('locations', []),
            Location::class,
            EntityTypeCode::Location->id(),
        );

        return $this;
    }

    protected function dynamicRaces(): self
    {
        if (! $this->request->has('races') && ! $this->request->has('save_races')) {
            return $this;
        }

        $this->inputFields['races'] = $this->resolveNewModels(
            $this->request->get('races', []),
            Race::class,
            EntityTypeCode::Race->id(),
        );

        return $this;
    }

    protected function dynamicFamilies(): self
    {
        if (! $this->request->has('families') && ! $this->request->has('save_families')) {
            return $this;
        }

        $this->inputFields['families'] = $this->resolveNewModels(
            $this->request->get('families', []),
            Family::class,
            EntityTypeCode::Family->id(),
        );

        return $this;
    }

    protected function dynamicParent(EntityType $entityType): self
    {
        if (! $this->request->has($entityType->code . '_id')) {
            return $this;
        }

        $value = $this->request->get($entityType->code . '_id', null);
        if ($value === null || is_numeric($value)) {
            return $this;
        }

        // @phpstan-ignore-next-line
        $id = $this->createModelFromName($value, get_class($entityType->getClass()), $entityType, $this->campaign);
        if ($id !== null) {
            $this->inputFields[$entityType->code . '_id'] = $id;
        }

        return $this;
    }

    protected function loadTemplate(): self
    {
        if (! $this->request->has('template_id')) {
            return $this;
        }
        unset($this->inputFields['template_id']);

        /** @var Entity $template */
        $template = Entity::template()->find($this->request->get('template_id'));
        if (empty($template)) {
            return $this;
        }

        if ($template->type_id !== $this->entityType->id) {
            return $this;
        }
        if ($this->entityType->isStandard() && $template->isMissingChild()) {
            return $this;
        }

        $this->template = $template;

        $entityFields = [
            'type', 'parent_id', 'entry', 'image_uuid', 'header_uuid', 'focus_x', 'focus_y', 'tooltip',
        ];
        foreach ($entityFields as $field) {
            if (empty($template->{$field})) {
                continue;
            }
            if (! empty($this->inputFields[$field])) {
                continue;
            }
            $this->inputFields[$field] = $template->{$field};
        }

        if ($this->entityType->isStandard()) {
            $this->loadTemplateChild();
        }

        return $this;
    }

    protected function loadTemplateChild(): self
    {
        // Do we do a if/else per entity type? Or try and play it by fillable?
        $fillable = $this->template->child->getFillable();
        foreach ($fillable as $field) {
            if (empty($this->template->child->{$field}) || ! empty($this->inputFields[$field])) {
                continue;
            }
            $this->inputFields[$field] = $this->template->child->{$field};
        }

        return $this;
    }

    protected function copyTemplateRelations(): self
    {
        if (! isset($this->template)) {
            return $this;
        }

        $this->copyService
            ->source($this->template)
            ->entity($this->entity)
            ->request($this->request)
            ->force()
            ->copy();

        $this->copyService
            ->attributes();
        if ($this->template->isCharacter()) {
            $this->copyService->character();
        }
        $this->copyService->event();

        return $this;
    }
}
