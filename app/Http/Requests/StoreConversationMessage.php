<?php

namespace App\Http\Requests;

use App\Enums\ConversationMessageKind;
use App\Models\Campaign;
use App\Models\Conversation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConversationMessage extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $conversation = $this->route('conversation');
        $entityConversation = $conversation instanceof Conversation && $conversation->forEntities();
        $creating = $this->isMethod('POST');
        $kind = $this->input('kind', ConversationMessageKind::Message->value);
        $isStandardMessage = $kind === ConversationMessageKind::Message->value || $kind === null;
        $isRollInput = $kind === ConversationMessageKind::Roll->value
            || ($isStandardMessage && preg_match('/^\s*\/(?:wroll|roll|r)\b/i', (string) $this->input('message', '')) === 1);

        $entityRules = ['nullable', 'integer', 'exists:entities,id'];
        $userRules = ['nullable', 'integer', 'exists:users,id'];
        if ($creating && $entityConversation && $isStandardMessage && ! $isRollInput) {
            $entityRules[] = 'required';
            $userRules[] = 'prohibited';
        } elseif ($creating && $this->is('api/*') && $isStandardMessage && ! $isRollInput) {
            $entityRules[] = 'prohibited';
            $userRules[] = 'required';
        }

        $campaign = $this->route('campaign') instanceof Campaign
            ? $this->route('campaign')
            : ($conversation instanceof Conversation ? $conversation->campaign : null);
        $maxLength = $campaign instanceof Campaign
            ? $campaign->conversationMessageLimit()
            : (int) config('limits.campaigns.conversations.message_length.standard', 4000);

        $rules = [
            'message' => $this->routeIs('conversations.conversation_messages.*')
                ? ['required', 'string', 'max:' . $maxLength]
                : ['required', 'string'],
            'kind' => ['nullable', Rule::enum(ConversationMessageKind::class)],
            'in_game_date' => ['nullable', 'string', 'max:191'],
            'location_entity_id' => ['nullable', 'integer', 'exists:entities,id'],
            'whisper_user_ids' => ['nullable', 'array', 'max:50'],
            'whisper_user_ids.*' => ['integer', 'exists:users,id'],
            'entity_id' => $entityRules,
            'user_id' => $userRules,
        ];

        return $rules;
    }
}
