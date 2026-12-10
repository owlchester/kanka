<?php /** @var \App\Models\Conversation $model */ ?>
@php
$conversation = $entity->child;
$conversation->loadMissing([
    'participants.participant' => fn (\Illuminate\Database\Eloquent\Relations\MorphTo $morph) => $morph->morphWith([
        \App\Models\Entity::class => ['image', 'entityType'],
    ]),
]);
$viewer = auth()->user();
$canManage = $viewer?->can('update', $entity) ?? false;
$speakers = [];
if ($canManage && ! $conversation->is_closed) {
    foreach ($conversation->postingParticipants($viewer) as $speaker) {
        $speakers[] = [
            'id' => $speaker->id,
            'name' => $speaker->name,
            'avatar' => \App\Services\Images\Avatar::for($speaker)->fallback()->size(40)->thumbnail(),
        ];
    }
}
$participantUrl = route('conversations.conversation_participants.index', [$campaign, $conversation]);
$participantsStoreUrl = $canManage ? route('conversations.conversation_participants.store', [$campaign, $conversation]) : '';
$mentionUrl = $canManage ? route('search.mention', $campaign) : '';
$translations = json_encode([
 'edit' => __('crud.edit'),
 'copy' => __('crud.actions.copy'),
 'copied' => __('conversations.messages.copied'),
 'copy_failed' => __('conversations.messages.copy_failed'),
 'remove' => __('crud.remove'),
 'save' => __('crud.save'),
 'is_updated' => __('conversations.messages.is_updated'),
 'is_closed' => __('conversations.show.is_closed'),
 'load_previous' => __('conversations.messages.load_previous'),
'user_unknown' => __('crud.users.unknown'),
'cancel' => __('crud.cancel'),
 'confirm_delete' => __('conversations.messages.confirm_delete'),
 'request_failed' => __('conversations.messages.request_failed'),
 'messages' => __('conversations.fields.messages'),
 'participants' => __('conversations.fields.participants'),
 'empty' => __('conversations.messages.empty'),
 'first_message' => __('conversations.messages.first_message'),
 'loading' => __('conversations.messages.loading'),
 'retry' => __('conversations.messages.retry'),
 'refresh_failed' => __('conversations.messages.refresh_failed'),
 'no_speaker' => __('conversations.messages.no_speaker'),
 'speaking_as' => __('conversations.messages.speaking_as'),
 'message' => __('conversations.messages.placeholders.message'),
 'keyboard_hint' => __('conversations.messages.keyboard_hint'),
 'send' => __('conversations.messages.send'),
 'sending' => __('conversations.messages.sending'),
 'saving' => __('conversations.messages.saving'),
 'editing' => __('conversations.messages.editing'),
 'actions' => __('conversations.messages.actions'),
 'add_participant' => __('conversations.participants.add'),
 'search_entity' => __('conversations.participants.search_placeholder'),
 'no_results' => __('conversations.participants.no_results'),
 'no_participants' => __('conversations.hints.empty'),
 'toolbar_bold' => __('conversations.messages.toolbar.bold'),
 'toolbar_italic' => __('conversations.messages.toolbar.italic'),
 'toolbar_quote' => __('conversations.messages.toolbar.quote'),
 'toolbar_action' => __('conversations.messages.toolbar.action'),
 'toolbar_mention' => __('conversations.messages.toolbar.mention'),
 'narrator' => __('conversations.messages.narrator'),
 'scene_break' => __('conversations.messages.scene_break'),
 'scene_title' => __('conversations.messages.placeholders.scene_title'),
 'in_game_date' => __('conversations.messages.placeholders.in_game_date'),
 'refresh' => __('conversations.messages.refresh'),
 'new_messages' => __('conversations.messages.new_messages'),
 'filter_placeholder' => __('conversations.messages.filter_placeholder'),
 'filter_empty' => __('conversations.messages.filter_empty'),
 'export_markdown' => __('conversations.messages.export_markdown'),
]);
@endphp

@section('entity-header-actions-override')
    <div class="header-buttons flex flex-wrap gap-2 items-center justify-end">
        @if ($canManage)
            <button
                type="button"
                class="btn2 btn-sm"
                data-toggle="dialog"
                data-url="{{ $participantUrl }}">
                <x-icon class="fa-solid fa-users" />
                {{ __('conversations.fields.participants') }} {{ $conversation->participants->count() }}
            </button>
            @include('entities.headers.toggle')
            @include('entities.headers.actions')
        @endif
    </div>
@endsection


<div class="entity-grid flex flex-col gap-5">

    @include('entities.components.header', [
        'entityHeaderActions' => 'entity-header-actions-override',
    ])

    <div class="entity-body flex flex-col md:flex-row gap-5">
        @include('entities.components.menu_v2', ['active' => 'story'])

        <div class="entity-main-block grow flex flex-col gap-5 min-w-0">
            <div
                class="box-conversation"
                id="conversation"
                data-api="{{ route('conversations.conversation_messages.index', [$campaign, $conversation]) }}"
                data-target="{{ $conversation->forEntities() ? 'entity' : 'user' }}"
                data-speakers="{{ json_encode($speakers) }}"
                data-closed="{{ $conversation->is_closed ? '1' : '0' }}"
                data-can-manage="{{ $canManage ? '1' : '0' }}"
                data-participants="{{ $participantUrl }}"
                data-participants-store="{{ $participantsStoreUrl }}"
                data-mention-url="{{ $mentionUrl }}"
                data-title="{{ $entity->name }}"
                data-send="{{ $canManage && ! $conversation->is_closed ? route('conversations.conversation_messages.store', [$campaign, $conversation]) : '' }}"
                data-trans="{{ $translations }}"
            >
                <p class="rounded-xl bg-base-100 p-6 text-sm" role="status">{{ __('conversations.messages.loading') }}</p>
            </div>

            @include('entities.components.posts')
        </div>

        @include('entities.components.pins')
    </div>
</div>

@section('scripts')
@parent
@vite('resources/js/conversation.js')
@endsection
