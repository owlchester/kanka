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
$whisperTargets = [];
if ($canManage && ! $conversation->is_closed) {
    foreach ($conversation->postingParticipants($viewer) as $speaker) {
        $speakers[] = [
            'id' => $speaker->id,
            'name' => $speaker->name,
            'avatar' => \App\Services\Images\Avatar::for($speaker)->fallback()->size(40)->thumbnail(),
        ];
    }

    $adminIds = array_flip(array_keys($campaign->admins()));
    foreach ($campaign->members()->with('user')->get() as $member) {
        $memberUser = $member->user;
        if (! $memberUser || $memberUser->id === $viewer->id) {
            continue;
        }
        if (! $memberUser->can('view', $entity)) {
            continue;
        }
        $whisperTargets[] = [
            'id' => $memberUser->id,
            'name' => $memberUser->name,
            'avatar' => $memberUser->hasAvatar() ? $memberUser->getAvatarUrl(40) : null,
            'is_admin' => isset($adminIds[$memberUser->id]),
        ];
    }
}
$participantUrl = route('conversations.conversation_participants.index', [$campaign, $conversation]);
$participantsStoreUrl = $canManage ? route('conversations.conversation_participants.store', [$campaign, $conversation]) : '';
$mentionUrl = $canManage ? route('search.mention', $campaign) : '';
$locationSearchUrl = $canManage && $campaign->enabled('locations')
    ? route('search-list', [$campaign, \App\Enums\EntityTypeCode::Location->id()])
    : '';
$reverbKey = config('broadcasting.connections.reverb.key');
$realtime = ! empty($reverbKey) && $viewer && $viewer->can('member', $campaign) && $viewer->can('view', $entity)
    ? [
        'key' => $reverbKey,
        'host' => config('broadcasting.connections.reverb.options.host'),
        'port' => config('broadcasting.connections.reverb.options.port'),
        'scheme' => config('broadcasting.connections.reverb.options.scheme'),
        'channel' => 'conversation.' . $conversation->id,
        'user' => [
            'id' => $viewer->id,
            'name' => $viewer->name,
            'avatar' => $viewer->hasAvatar() ? $viewer->getAvatarUrl(40) : null,
        ],
    ]
    : null;
$translations = json_encode([
 ...array_replace(__('conversations.workspace', [], 'en'), __('conversations.workspace')),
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
 'close' => __('crud.actions.close'),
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
 'keyboard_hint_letter' => __('conversations.messages.keyboard_hint_letter'),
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
 'toolbar_strike' => __('conversations.messages.toolbar.strike'),
 'toolbar_heading' => __('conversations.messages.toolbar.heading'),
 'toolbar_bullet_list' => __('conversations.messages.toolbar.bullet_list'),
 'toolbar_ordered_list' => __('conversations.messages.toolbar.ordered_list'),
 'toolbar_code' => __('conversations.messages.toolbar.code'),
 'toolbar_link' => __('conversations.messages.toolbar.link'),
 'toolbar_quote' => __('conversations.messages.toolbar.quote'),
 'toolbar_action' => __('conversations.messages.toolbar.action'),
 'toolbar_mention' => __('conversations.messages.toolbar.mention'),
 'narrator' => __('conversations.messages.narrator'),
 'scene_break' => __('conversations.messages.scene_break'),
 'scene_title' => __('conversations.messages.placeholders.scene_title'),
 'in_game_date' => __('conversations.messages.placeholders.in_game_date'),
 'date_toggle' => __('conversations.messages.date_toggle'),
 'location_placeholder' => __('conversations.messages.location_placeholder'),
 'clear_location' => __('conversations.messages.clear_location'),
 'char_limit_warning' => __('conversations.messages.char_limit_warning'),
 'refresh' => __('conversations.messages.refresh'),
 'new_messages' => __('conversations.messages.new_messages'),
 'filter_placeholder' => __('conversations.messages.filter_placeholder'),
 'filter_empty' => __('conversations.messages.filter_empty'),
 'online_now' => __('conversations.messages.online_now'),
 'realtime_unavailable' => __('conversations.messages.realtime_unavailable'),
 'typing_one' => __('conversations.messages.typing_one'),
 'typing_many' => __('conversations.messages.typing_many'),
 'style_chat' => __('conversations.styles.chat'),
 'style_letter' => __('conversations.styles.letter'),
 'style_script' => __('conversations.styles.script'),
 'roll_toggle' => __('conversations.messages.roll_toggle'),
 'roll_formula_placeholder' => __('conversations.messages.roll_formula_placeholder'),
 'roll_label_placeholder' => __('conversations.messages.roll_label_placeholder'),
 'roll_submit' => __('conversations.messages.roll_submit'),
 'roll_crit' => __('conversations.messages.roll_crit'),
 'roll_fumble' => __('conversations.messages.roll_fumble'),
 'whisper_toggle' => __('conversations.messages.whisper_toggle'),
 'whisper_to' => __('conversations.messages.whisper_to'),
 'whisper_to_names' => __('conversations.messages.whisper_to_names'),
 'whisper_secret_roll' => __('conversations.messages.whisper_secret_roll'),
 'whisper_gm_preset' => __('conversations.messages.whisper_gm_preset'),
 'whisper_clear' => __('conversations.messages.whisper_clear'),
]);
@endphp

@section('entity-header-actions-override')
    <div class="header-buttons flex flex-wrap gap-2 items-center justify-end">
        @if ($canManage)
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
                data-title="{{ $entity->name }}"
                data-export-url="{{ route('entities.html-export', [$campaign, $entity]) }}"
                data-storage-key="kanka:conversation:{{ $viewer?->id ?? 'guest' }}:{{ $conversation->id }}"
                data-api="{{ route('conversations.conversation_messages.index', [$campaign, $conversation]) }}"
                data-target="{{ $conversation->forEntities() ? 'entity' : 'user' }}"
                data-style="{{ $conversation->style()->value }}"
                data-speakers="{{ json_encode($speakers) }}"
                data-whisper-targets="{{ json_encode($whisperTargets) }}"
                data-closed="{{ $conversation->is_closed ? '1' : '0' }}"
                data-can-manage="{{ $canManage ? '1' : '0' }}"
                data-participants="{{ $participantUrl }}"
                data-participants-store="{{ $participantsStoreUrl }}"
                data-mention-url="{{ $mentionUrl }}"
                data-location-search-url="{{ $locationSearchUrl }}"
                data-realtime="{{ json_encode($realtime) }}"
                data-max-length="{{ $campaign->conversationMessageLimit() }}"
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
