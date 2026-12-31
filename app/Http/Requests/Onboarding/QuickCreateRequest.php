<?php

namespace App\Http\Requests\Onboarding;

use App\Facades\Limit;
use App\Rules\GallerySize;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuickCreateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'intent' => ['sometimes', 'required', 'in:campaign,worldbuilding,story'],
            'type' => ['required', 'string', Rule::in(match ($this->input('intent')) {
                'campaign', 'story' => ['character'],
                'worldbuilding' => ['location'],
                default => ['character', 'location', 'organisation'],
            })],
            'name' => 'required|string|min:1|max:191',
            'entry' => ['nullable', 'string', 'max:10000'],
            // Campaign saves also inspect the request for campaign artwork.
            'image' => ['prohibited'],
            'entry_image' => [
                'bail', 'nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp',
                'max:' . Limit::campaign($this->route('campaign'))->user($this->user())->upload(),
                new GallerySize,
            ],
        ];
    }
}
