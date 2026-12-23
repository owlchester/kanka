<?php

namespace App\Http\Requests\Campaigns;

use App\Facades\Domain;
use App\Models\Campaign;
use App\Models\CampaignDomain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreCustomDomain extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'domain' => ['required', 'string', 'max:191'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $raw = $this->input('domain');
                if (! is_string($raw) || trim($raw) === '') {
                    return;
                }

                if (preg_match('/\s|[:\/?#]/', trim($raw)) === 1) {
                    $validator->errors()->add('domain', __('campaigns/custom-domain.validation.format'));

                    return;
                }

                $normalized = CampaignDomain::normalize($raw);

                if (filter_var($normalized, FILTER_VALIDATE_IP) !== false) {
                    $validator->errors()->add('domain', __('campaigns/custom-domain.validation.format'));

                    return;
                }

                if (preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $normalized) !== 1) {
                    $validator->errors()->add('domain', __('campaigns/custom-domain.validation.format'));

                    return;
                }

                $reservedRoots = array_filter(array_unique(array_map(
                    fn (?string $host): string => $host ? CampaignDomain::normalize($host) : '',
                    [
                        Domain::appUrlHost(),
                        Domain::app(),
                        Domain::api(),
                        Domain::front(),
                        'localhost',
                        'local',
                        'internal',
                        'invalid',
                        'arpa',
                    ]
                )));

                foreach ($reservedRoots as $root) {
                    if ($normalized === $root || str_ends_with($normalized, '.' . $root)) {
                        $validator->errors()->add('domain', __('campaigns/custom-domain.validation.reserved'));

                        return;
                    }
                }

                /** @var ?Campaign $campaign */
                $campaign = $this->route('campaign');
                if ($campaign !== null && CampaignDomain::forDomain($normalized)->where('campaign_id', '!=', $campaign->id)->exists()) {
                    $validator->errors()->add('domain', __('campaigns/custom-domain.validation.taken'));
                }
            },
        ];
    }
}
