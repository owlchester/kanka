<?php

namespace App\Http\Controllers\Api\v1;

use App\Enums\EntityTypeCode;
use App\Http\Resources\AbilityResource;
use App\Http\Resources\AttributeTemplateResource;
use App\Http\Resources\CalendarResource;
use App\Http\Resources\CharacterResource;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\CreatureResource;
use App\Http\Resources\DiceRollResource;
use App\Http\Resources\EventResource;
use App\Http\Resources\FamilyResource;
use App\Http\Resources\ItemResource;
use App\Http\Resources\JournalResource;
use App\Http\Resources\LocationResource;
use App\Http\Resources\MapResource;
use App\Http\Resources\NoteResource;
use App\Http\Resources\OrganisationResource;
use App\Http\Resources\QuestResource;
use App\Http\Resources\RaceResource;
use App\Http\Resources\TagResource;
use App\Http\Resources\TimelineResource;
use App\Models\Campaign;
use App\Models\MiscModel;
use App\Sanitizers\CalendarSanitizer;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class StandardApiController extends MiscApiController
{
    protected ?EntityTypeCode $currentCode = null;

    public function index(Request $request, Campaign $campaign): AnonymousResourceCollection
    {
        $code = $this->entityTypeCode($request);
        [$relation, $resource] = $this->config($campaign, $code);

        return $this->listModels(
            $campaign,
            $relation,
            $resource,
            loadBeforeFiltering: $code === EntityTypeCode::Character,
        );
    }

    public function show(Request $request, Campaign $campaign): JsonResource
    {
        $code = $this->entityTypeCode($request);
        [$relation, $resource] = $this->config($campaign, $code);
        $model = $this->resolveModel($request, $relation);

        return new $resource($this->viewModel($campaign, $model));
    }

    public function store(Request $request, Campaign $campaign): JsonResource
    {
        $code = $this->entityTypeCode($request);
        $this->currentCode = $code;
        [, $resource] = $this->config($campaign, $code);

        /** @var FormRequest $formRequest */
        $formRequest = app($code->storeRequestClass());

        return new $resource($this->storeModel($formRequest, $campaign, $code->id()));
    }

    public function update(Request $request, Campaign $campaign): JsonResource
    {
        $code = $this->entityTypeCode($request);
        $this->currentCode = $code;
        [$relation, $resource] = $this->config($campaign, $code);
        $model = $this->resolveModel($request, $relation);

        $request->route()?->setParameter($this->entityParam($request), $model);

        /** @var FormRequest $formRequest */
        $formRequest = app($code->storeRequestClass());

        return new $resource($this->updateModel($formRequest, $campaign, $model));
    }

    public function destroy(Request $request, Campaign $campaign): JsonResponse
    {
        $code = $this->entityTypeCode($request);
        [$relation] = $this->config($campaign, $code);
        $model = $this->resolveModel($request, $relation);

        return $this->deleteModel($campaign, $model);
    }

    protected function childData(FormRequest $request, array $validated): array
    {
        if ($this->currentCode === EntityTypeCode::Calendar) {
            return array_replace($validated, app(CalendarSanitizer::class)->request($request)->sanitize());
        }

        return $validated;
    }

    private function entityTypeCode(Request $request): EntityTypeCode
    {
        return EntityTypeCode::from($this->entityParam($request));
    }

    private function entityParam(Request $request): string
    {
        $routeName = (string) $request->route()?->getName();
        $plural = Str::before(Str::after($routeName, 'campaigns.'), '.');

        return Str::singular($plural);
    }

    /**
     * @param  HasMany<covariant MiscModel, Campaign>  $relation
     */
    private function resolveModel(Request $request, HasMany $relation): MiscModel
    {
        $id = $request->route($this->entityParam($request));

        return $relation->findOrFail($id);
    }

    /**
     * @return array{0: HasMany<covariant MiscModel, Campaign>, 1: class-string<JsonResource>}
     */
    private function config(Campaign $campaign, EntityTypeCode $code): array
    {
        return match ($code) {
            EntityTypeCode::Ability => [$campaign->abilities(), AbilityResource::class],
            EntityTypeCode::AttributeTemplate => [$campaign->attributeTemplates(), AttributeTemplateResource::class],
            EntityTypeCode::Calendar => [$campaign->calendars(), CalendarResource::class],
            EntityTypeCode::Character => [$campaign->characters(), CharacterResource::class],
            EntityTypeCode::Conversation => [$campaign->conversations(), ConversationResource::class],
            EntityTypeCode::Creature => [$campaign->creatures(), CreatureResource::class],
            EntityTypeCode::DiceRoll => [$campaign->diceRolls(), DiceRollResource::class],
            EntityTypeCode::Event => [$campaign->events(), EventResource::class],
            EntityTypeCode::Family => [$campaign->families(), FamilyResource::class],
            EntityTypeCode::Item => [$campaign->items(), ItemResource::class],
            EntityTypeCode::Journal => [$campaign->journals(), JournalResource::class],
            EntityTypeCode::Location => [$campaign->locations(), LocationResource::class],
            EntityTypeCode::Map => [$campaign->maps(), MapResource::class],
            EntityTypeCode::Note => [$campaign->notes(), NoteResource::class],
            EntityTypeCode::Organisation => [$campaign->organisations(), OrganisationResource::class],
            EntityTypeCode::Quest => [$campaign->quests(), QuestResource::class],
            EntityTypeCode::Race => [$campaign->races(), RaceResource::class],
            EntityTypeCode::Tag => [$campaign->tags(), TagResource::class],
            EntityTypeCode::Timeline => [$campaign->timelines(), TimelineResource::class],
            default => throw new \InvalidArgumentException("Unsupported standard API entity type: {$code->value}"),
        };
    }
}
