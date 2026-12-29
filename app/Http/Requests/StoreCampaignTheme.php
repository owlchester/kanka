<?php

namespace App\Http\Requests;

use App\Enums\UiFont;
use App\Enums\UiTheme;
use App\Traits\ApiRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCampaignTheme extends FormRequest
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
            'theme' => ['nullable', 'string', Rule::in(UiTheme::values())],
            'font' => ['nullable', 'string', Rule::in(UiFont::nonDefaultValues())],
        ]);
    }
}
