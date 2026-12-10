<?php

namespace App\Rules;

use App\Enums\EntityTypeCode;
use App\Facades\CampaignLocalization;
use App\Models\EntityType;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class Location implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        /** @var EntityType $module */
        $module = EntityType::find(EntityTypeCode::Location->id());

        if (is_numeric($value)) {
            if (\App\Models\Location::find($value)) {
                return;
            }
            $fail(__('crud.dynamic.unknown', ['module' => $module->name()]));
        }

        if (empty(mb_trim($value))) {
            return;
        }

        $campaign = CampaignLocalization::getCampaign();
        if (! auth()->user()->can('create', [$module, $campaign])) {
            $fail(__('crud.dynamic.permission', ['module' => $module->name()]));
        }
    }
}
