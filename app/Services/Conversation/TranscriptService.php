<?php

namespace App\Services\Conversation;

use App\Enums\ConversationMessageKind;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Entity;
use App\Models\User;
use App\Services\Images\Avatar;
use App\Traits\CampaignAware;
use Illuminate\Support\LazyCollection;

class TranscriptService
{
    use CampaignAware;

    private const BATCH_SIZE = 200;

    public function __construct(private MessageFormatterService $formatter) {}

    public function messages(Conversation $conversation, ?User $viewer): LazyCollection
    {
        $formatter = $this->formatter->campaign($this->campaign);

        return $conversation->messages()
            ->visibleTo($viewer)
            ->withThreadDetails()
            ->lazyById(self::BATCH_SIZE)
            ->chunk(self::BATCH_SIZE)
            ->flatMap(function (LazyCollection $messages) use ($formatter, $viewer) {
                $formatter->preload($messages->pluck('message')->implode("\n"), print: true);

                return $messages->map(function (ConversationMessage $message) use ($formatter, $viewer): array {
                    $participant = $message->visibleParticipant($this->campaign, $viewer);
                    $location = $message->visibleLocation($this->campaign, $viewer);
                    $kind = $message->kind ?? ConversationMessageKind::Message;
                    $text = (string) $message->message;

                    return [
                        'kind' => $kind,
                        'speaker' => $participant !== null ? $participant->name : __('crud.users.unknown'),
                        'speaker_url' => $participant instanceof Entity ? $participant->url() : null,
                        'body' => $kind === ConversationMessageKind::Roll ? '' : $formatter->toPrintHtml($text),
                        'action' => $kind === ConversationMessageKind::Message && $formatter->isAction($text),
                        'location' => $location,
                        'artwork' => $location ? Avatar::sceneArtwork($location) : null,
                        'metadata' => $message->metadata,
                        'text' => $text,
                        'whisper' => $message->is_whisper,
                        'recipients' => $message->is_whisper ? $message->recipients->pluck('name')->implode(', ') : '',
                        'in_game_date' => $message->in_game_date,
                        'created_at' => $message->created_at,
                    ];
                })->all();
            });
    }
}
