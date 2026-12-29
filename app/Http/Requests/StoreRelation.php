<?php

namespace App\Http\Requests;

use App\Enums\Kinship;
use App\Enums\KinshipSubtype;
use App\Traits\ApiRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRelation extends FormRequest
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
            'owner_id' => 'required|integer|exists:entities,id',
            'targets' => 'required_without:target_id',
            'targets.*' => 'integer|exists:entities,id',
            'target_id' => 'required_without:targets|integer|exists:entities,id|different:owner_id',
            'relation' => ['required_without:kinship', 'nullable', 'string', 'max:255'],
            'kinship' => ['nullable', Rule::enum(Kinship::class)],
            'kinship_subtype' => ['nullable', Rule::enum(KinshipSubtype::class)],
            'visibility_id' => 'nullable|integer|exists:visibilities,id',
            'attitude' => 'nullable|integer|min:-100|max:100',
            'colour' => 'nullable|string|max:7',
            'is_pinned' => 'boolean',
            'target_relation' => 'nullable|string|max:255',
            'two_way' => 'boolean',
            'unmirror' => 'boolean',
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
