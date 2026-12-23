<?php /**
 * @var \App\Models\Entity $entity
 */?>

@if ($entity->image)
![avatar]({!! $entity->image->url() !!})
@endif
@if ($entity->header)
![header]({!! $entity->header->getUrl(480, 270) !!})
@endif

# {!! html_entity_decode($entity->name, ENT_QUOTES, 'UTF-8') !!}

- **{!! __('export.source') !!}:** <{!! $entityData['source'] !!}>
@if ($entity->entityType->isCustom() && $entity->status)
- **{{ __('entities.status') }}:** {{ $entity->status->name() }}
@endif
@if ($entity->type)
- **{!! __('crud.fields.type') !!}:** {!! html_entity_decode($entity->type, ENT_QUOTES, 'UTF-8') !!}
@endif
@if (!empty($entityData['parent']))
- **{!! __('crud.fields.parent') !!}:** {!! $entityData['parent'] !!}
@endif
@if ($entity->tags->count() > 0)
- **{!! __('entities.tags') !!}:** {!! implode(', ', $entityData['tags']) !!}
@endif
- **{!! __('crud.fields.visibility') !!}:** {!! $entity->is_private ? __('campaigns/visibilities.titles.private') : __('campaigns/visibilities.titles.public') !!}
@include('entities.markdown._locations')

@if($entity->hasEntry())
---
## {!! __('fields.description.label') !!}
{!! $converter->convert((string) $entityData['entry']) !!}

---

@endif
@if ($entity->is_template || $entity->archived_at)
### {!! __('entities.notes') !!}
@endif
@if ($entity->is_template)
- {!! __('crud.fields.template') !!}: Yes
@endif
@if ($entity->archived_at)
- {!! __('crud.fields.archived') !!}: Yes
@endif

@includeWhen($entity->isCharacter(), 'entities.markdown.characters')
@includeWhen($entity->isQuest(), 'entities.markdown.quests')
@includeWhen($entity->isTimeline(), 'entities.markdown.timelines')
@includeWhen($entity->isOrganisation(), 'entities.markdown.organisations')
@includeWhen($entity->isLocation(), 'entities.markdown.locations')
@includeWhen($entity->isCreature(), 'entities.markdown.creatures')
@includeWhen($entity->isRace(), 'entities.markdown.races')
@includeWhen($entity->isEvent(), 'entities.markdown.events')
@includeWhen($entity->isFamily(), 'entities.markdown.families')
@includeWhen($entity->isItem(), 'entities.markdown.items')
@includeWhen($entity->isTag(), 'entities.markdown.tags')
@includeWhen($entity->isConversation(), 'entities.markdown.conversations')
@includeWhen($entity->aliases->isNotEmpty(), 'entities.markdown.aliases')

@if (!empty($entityData['attributes']))
## {!! __('entries/tabs.properties') !!}

@foreach ($entityData['attributes'] as $attribute)
* **{!! $attribute['name'] !!}**: {!! $converter->convert((string) $attribute['value']) !!}
@endforeach

@endif
@if (!empty($entityData['relations']))
## {!! __('entries/tabs.relations') !!}

{!! $entityData['relations'] !!}

@endif
@includeWhen(!empty($entityData['abilities']), 'entities.markdown._abilities')
@includeWhen(!empty($entityData['inventory']), 'entities.markdown._inventory')
@includeWhen(!empty($entityData['assets']), 'entities.markdown._assets')

@if ($entity->hasPins())
## {!! __('entities/pins.title') !!}

| {!! __('crud.fields.name') !!} | {!! __('export.content') !!} |
|:-|:-|
@if(!$entity->pinnedFiles->isEmpty())
@foreach ($entity->pinnedFiles as $asset)
| {!! $asset->name !!} | {!! $asset->url() !!} |
@endforeach
@endif
@if($entity->hasChild() && method_exists($entity->child, 'pinnedMembers') && !$entity->child->pinnedMembers->isEmpty())
@foreach ($entity->child->pinnedMembers as $member)
@php
    $pinnedEntity = $entity->isCharacter() ? $member->organisation?->entity : $member->character?->entity;
@endphp
@continue(!$pinnedEntity)
| {!! $pinnedEntity->name !!} | {!! $member->role !!} |
@endforeach
@endif
@endif

@foreach ($entity->posts as $post)
@if(isset($entityData['posts'][$post->id]))
## {!! $post->name !!}
{!! $converter->convert($entityData['posts'][$post->id]) !!}
@endif
@endforeach
