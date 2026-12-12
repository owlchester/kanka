<?php
/**
 * @var \App\Models\Entity $entity
 * @var \App\Models\Conversation $conversation
 * @var \App\Models\ConversationMessage $message
 */
$conversation = $entity->child;
$formatter = app(\App\Services\Conversation\MessageFormatterService::class)->campaign($campaign);
$messages = $conversation->messages()
    ->with(['participant' => fn ($morph) => $morph->morphWith([\App\Models\Entity::class => ['image', 'entityType']])])
    ->latest('id')
    ->limit(10)
    ->get()
    ->reverse();
?>
<x-box padding="0" class="widget-conversation {{ $widget->customClass() }}">
    <x-widgets.previews.head :widget="$widget" :campaign="$campaign" :entity="$entity">
        <span data-toggle="tooltip" data-title="{{ __('conversations.tabs.participants') }}">
            <x-badge>
                <x-icon class="fa-regular fa-users" />
                {{ $conversation->participants_count }}
            </x-badge>
        </span>
    </x-widgets.previews.head>

    <div class="widget-body p-4">
        <div class="flex flex-col gap-3">
            @forelse ($messages as $message)
                @if (empty($message->participant))
                    @continue
                @endif
                <div class="flex items-start gap-2.5 {{ $message->isMine() ? 'flex-row-reverse text-right' : '' }}">
                    @if ($message->participant instanceof \App\Models\User)
                        @if ($message->participant->hasAvatar())
                            <x-users.avatar :user="$message->participant" class="w-7 h-7 shrink-0" />
                        @else
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-base-300 text-xs font-semibold">
                                {{ mb_strtoupper(mb_substr($message->participant->name, 0, 1)) }}
                            </span>
                        @endif
                    @elseif ($message->participant instanceof \App\Models\Entity)
                        <img
                            class="h-7 w-7 shrink-0 rounded-full object-cover"
                            src="{{ Avatar::for($message->participant)->fallback()->size(40)->thumbnail() }}"
                            alt="{{ $message->participant->name }}"
                        >
                    @endif

                    <div class="min-w-0 flex-1 rounded-lg bg-base-200 px-3 py-2">
                        <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 text-xs {{ $message->isMine() ? 'justify-end' : '' }}">
                            <strong class="text-sm">
                                @if ($message->participant instanceof \App\Models\User)
                                    {{ $message->participant->name }}
                                @elseif ($message->participant instanceof \App\Models\Entity)
                                    <a href="{{ route('entities.show', [$campaign, $message->participant]) }}" class="text-link">{{ $message->participant->name }}</a>
                                @endif
                            </strong>
                            <span class="text-base-content/75">{{ $message->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="conversation-markdown mt-0.5 wrap-anywhere text-sm [&_p]:my-1 [&_p:first-child]:mt-0 [&_p:last-child]:mb-0 [&_a]:text-link {{ $formatter->isAction((string) $message->message) ? 'italic text-base-content/90' : '' }}">
                            {!! $formatter->toHtml((string) $message->message) !!}
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-center text-sm text-base-content/75">{{ __('conversations.messages.empty') }}</p>
            @endforelse
        </div>
    </div>
</x-box>
