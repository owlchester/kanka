@extends('layouts.error', [
    'error' => 403,
    'noindex' => true,
])

@section('content')
    <h2>{{ __('errors.private-campaign.title') }}</h2>
    @guest
        <p class="lg:max-w-2xl mx-auto text-center">
            {{ __('errors.private-campaign.guest.helper') }}
        </p>
        <p class="lg:max-w-2xl mx-auto text-center">
            @if (Domain::isCustom() && !app(\App\Services\Auth\SsoClientService::class)->isEnabled())
                <a href="{{ Domain::currentAppUrl(Domain::customCampaign()) }}" rel="nofollow" class="btn-round rounded-full">{{ __('campaigns/custom-domain.ui.open_in_app', ['app' => config('app.name')]) }}</a>
            @else
                <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('login', ['return_to' => request()->getRequestUri()]) }}" rel="nofollow" class="btn-round rounded-full">{{ __('errors.private-campaign.guest.login') }}</a>
            @endif
        </p>
    @else
        <p class="lg:max-w-2xl mx-auto text-center">
            {{ __('errors.private-campaign.auth.helper') }}
        </p>
    @endguest

@endsection
