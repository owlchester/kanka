<?php

namespace App\Http\Requests;

use App\Enums\Kinship;
use App\Enums\KinshipSubtype;
use App\Models\Relation;
use App\Traits\ApiRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateRelation extends FormRequest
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
            'target_id' => 'integer|exists:entities,id',
            'relation' => 'string|max:255',
            'kinship' => ['nullable', Rule::enum(Kinship::class)],
            'kinship_subtype' => ['nullable', Rule::enum(KinshipSubtype::class)],
            'visibility_id' => 'integer|exists:visibilities,id',
            'attitude' => 'min:-100|max:100',
            'colour' => 'nullable|string|max:7',
            'is_pinned' => 'boolean',
            'unmirror' => 'sometimes|boolean',
        ]);
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $subtypeValue = $this->input('kinship_subtype');
                if (empty($subtypeValue)) {
                    return;
                }

                /** @var ?Relation $routeRelation */
                $routeRelation = $this->route('relation');
                $kinshipValue = $this->exists('kinship')
                    ? $this->input('kinship')
                    : $routeRelation?->kinship?->value;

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
                    $validator->errors()->add('kinship_subtype', __('validation.in', [
                        'attribute' => 'kinship_subtype',
                    ]));
                }
            },
        ];
    }
}
