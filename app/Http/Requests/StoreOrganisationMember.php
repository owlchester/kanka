<?php

namespace App\Http\Requests;

use App\Enums\OrganisationMemberPin;
use App\Enums\OrganisationMemberStatus;
use App\Traits\ApiRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreOrganisationMember extends FormRequest
{
    use ApiRequest;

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
        return $this->clean([
            'organisation_id' => 'required|integer|exists:organisations,id',
            'character_id' => 'required|integer|exists:characters,id',
            'role' => 'nullable',
            'is_private' => 'nullable',
            'pin_id' => ['nullable', new Enum(OrganisationMemberPin::class)],
            'status_id' => ['nullable', new Enum(OrganisationMemberStatus::class)],
            'parent_id' => 'nullable|integer|exists:organisation_member,id',
        ]);
    }
}
