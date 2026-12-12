@if (!empty($entityData['conversationParticipants']))
## {!! __('conversations.fields.participants') !!}

@foreach ($entityData['conversationParticipants'] as $participant)
* {!! $participant !!}
@endforeach

@endif
@if (!empty($entityData['conversationMessages']))
## {!! __('conversations.fields.messages') !!}

@foreach ($entityData['conversationMessages'] as $msg)
@php
    $dateSuffix = !empty($msg['in_game_date']) ? ' *(' . $msg['in_game_date'] . ')*' : '';
    $whisperTag = !empty($msg['is_whisper'])
        ? ' *(Whisper to ' . (!empty($msg['whisper_recipients']) ? $msg['whisper_recipients'] : 'private') . ')*'
        : '';
@endphp
@if ($msg['kind'] === 'scene')
@php
    $locationSuffix = !empty($msg['location']) ? ' — ' . $msg['location'] : '';
@endphp
### {!! $msg['body'] !!}{!! $locationSuffix !!}{!! $dateSuffix !!}

@elseif ($msg['kind'] === 'narrator')
> {!! !empty($msg['is_whisper']) ? '[Whisper] ' : '' !!}*{!! $msg['body'] !!}*{!! $dateSuffix !!}

@elseif ($msg['kind'] === 'roll')
@php
    $meta = $msg['metadata'] ?? [];
    $rollLabel = !empty($meta['label']) ? ' (' . $meta['label'] . ')' : '';
@endphp
**{!! $msg['speaker'] !!}**{!! $whisperTag !!}{!! $dateSuffix !!} rolled `{!! $meta['expression'] ?? $msg['body'] !!}`{!! $rollLabel !!}: **{!! $meta['total'] ?? '' !!}**

@elseif ($msg['is_action'])
*{!! $msg['speaker'] !!} {!! $msg['body'] !!}*{!! $whisperTag !!}{!! $dateSuffix !!}

@else
**{!! $msg['speaker'] !!}**{!! $whisperTag !!}{!! $dateSuffix !!}: {!! $msg['body'] !!}

@endif
@endforeach
@endif
