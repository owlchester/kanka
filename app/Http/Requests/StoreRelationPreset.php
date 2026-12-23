<?php

namespace App\Http\Requests;

use App\Enums\Kinship;
use App\Enums\KinshipSubtype;
use App\Traits\ApiRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRelationPreset extends FormRequest
{
    use ApiRequest;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->clean([
            'name' => 'required|string|max:191',
            'relation' => 'nullable|string|max:191',
            'kinship' => ['nullable', Rule::enum(Kinship::class)],
            'kinship_subtype' => ['nullable', Rule::enum(KinshipSubtype::class)],
            'two_way' => 'boolean',
            'target_relation' => 'nullable|string|max:191',
            'attitude' => 'nullable|integer|min:-100|max:100',
            'colour' => 'nullable|string|max:7',
            'visibility_id' => 'nullable|integer|exists:visibilities,id',
            'is_pinned' => 'boolean',
        ]);
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $kinshipValue = $this->input('kinship');
                $subtypeValue = $this->input('kinship_subtype');

                if (empty($subtypeValue)) {
                    return;
                }

                if (empty($kinshipValue)) {
                    $validator->errors()->add('kinship_subtype', __('validation.required_with', [
                        'attribute' => 'kinship_subtype',
                        'values' => 'kinship',
                    ]));

                    return;
                }

                $kinship = Kinship::tryFrom((string) $kinshipValue);
                $subtype = KinshipSubtype::tryFrom((string) $subtypeValue);

                if ($kinship !== null && $subtype !== null && ! $subtype->isValidFor($kinship)) {
                    $validator->errors()->add('kinship_subtype', __('entities/relations.form.invalid_subtype', [
                        'kinship' => $kinship->defaultLabel(),
                    ]));
                }
            },
        ];
    }
}
