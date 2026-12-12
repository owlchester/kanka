<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>{{ $entity->name }} — {{ __('conversations.export.transcript') }}</title>
    @include('conversations.transcript-styles')
</head>
<body>
    <nav class="toolbar">
        <a href="{{ route('entities.show', [$campaign, $entity]) }}">{{ $entity->name }}</a>
        <button type="button" onclick="window.print()">{{ __('crud.actions.print') }}</button>
    </nav>

    <main class="sheet sheet--{{ $style->value }}">
        <header class="masthead">
            <p class="eyebrow">{{ $campaign->name }}</p>
            <h1>{{ $entity->name }}</h1>
            <p class="edition">{{ __('conversations.export.transcript') }} · {{ $style->label() }}</p>
        </header>

        @forelse ($messages as $message)
            @php
                $kind = $message['kind'];
                $scene = $kind === \App\Enums\ConversationMessageKind::Scene;
                $roll = $kind === \App\Enums\ConversationMessageKind::Roll;
                $narrator = $kind === \App\Enums\ConversationMessageKind::Narrator;
            @endphp
            <article @class(['message', 'message--' . $kind->value, 'message--action' => $message['action'], 'message--whisper' => $message['whisper']])>
                <header class="message-heading">
                    @if ($scene)
                        <div class="message-copy scene-title">{!! $message['body'] !!}</div>
                        @if ($message['location'])
                            <a class="scene-location" href="{{ $message['location']->url() }}">{{ $message['location']->name }}</a>
                        @endif
                    @else
                        <span class="speaker">
                            @if ($narrator)
                                {{ __('conversations.messages.narrator') }}
                            @elseif ($message['speaker_url'])
                                <a href="{{ $message['speaker_url'] }}">{{ $message['speaker'] }}</a>
                            @else
                                {{ $message['speaker'] }}
                            @endif
                        </span>
                    @endif
                    <time class="message-time" datetime="{{ $message['created_at']->toISOString() }}">{{ $message['created_at']->isoFormat('ll · LT') }}</time>
                    @if (filled($message['in_game_date']))
                        <span class="game-date">{{ $message['in_game_date'] }}</span>
                    @endif
                    @if ($message['whisper'])
                        @php
                            $whisperLabel = $roll ? 'whisper_secret_roll' : 'whisper_to_names';
                        @endphp
                        <span class="whisper">{{ $message['recipients'] !== '' ? __('conversations.messages.' . $whisperLabel, ['names' => $message['recipients']]) : __('conversations.messages.whisper_toggle') }}</span>
                    @endif
                </header>

                @if ($scene && $message['artwork'])
                    <img class="scene-art" src="{{ $message['artwork'] }}" alt="">
                @elseif ($roll)
                    <p class="roll-result">
                        @if (!empty($message['metadata']['label']))
                            <span>{{ $message['metadata']['label'] }}</span>
                        @endif
                        <code>{{ $message['metadata']['expression'] ?? $message['text'] }}</code>
                        @if (isset($message['metadata']['total']))
                            <strong>= {{ $message['metadata']['total'] }}</strong>
                        @endif
                    </p>
                @elseif (!$scene)
                    <div class="message-copy">{!! $message['body'] !!}</div>
                @endif
            </article>
        @empty
            <p class="empty">{{ __('conversations.messages.empty') }}</p>
        @endforelse
    </main>
</body>
</html>
