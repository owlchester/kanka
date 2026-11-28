<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5">
    <meta name="robots" content="noindex, nofollow" />
    <title>{{ __('campaigns/custom-domain.inactive.title') }}</title>
    @vite(['resources/css/app.css', 'resources/css/themes/light.css'])
</head>
<body class="min-h-screen bg-base-200 text-base-content antialiased flex items-center justify-center p-6" data-theme="light">
    <main class="w-full max-w-md rounded-xl bg-base-100 p-8 shadow-sm text-center flex flex-col gap-5">
        <h1 class="text-2xl font-semibold">{{ __('campaigns/custom-domain.inactive.title') }}</h1>
        <p class="text-sm text-base-content/80">
            {{ __('campaigns/custom-domain.inactive.body', ['domain' => $domain]) }}
        </p>

        <ul class="rounded-lg bg-base-200 p-4 text-left text-sm flex flex-col gap-3">
            <li class="flex items-start gap-3">
                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-success text-success-content">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 010 1.414l-7.25 7.25a1 1 0 01-1.414 0l-3.25-3.25a1 1 0 111.414-1.414L8.75 11.836l6.54-6.546a1 1 0 011.414 0z" clip-rule="evenodd" />
                    </svg>
                </span>
                <span>{{ __('campaigns/custom-domain.inactive.dns_ok', ['app' => config('app.name')]) }}</span>
            </li>
            <li class="flex items-start gap-3">
                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-error text-error-content">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </span>
                <span>
                    {{ $isPending
                        ? __('campaigns/custom-domain.inactive.pending_activation', ['app' => config('app.name')])
                        : __('campaigns/custom-domain.inactive.not_active', ['app' => config('app.name')]) }}
                </span>
            </li>
        </ul>

        <div class="pt-1">
            <a href="{{ \App\Facades\Domain::appBaseUrl() }}" class="btn2 btn-primary">
                {{ __('campaigns/custom-domain.inactive.back_to_app', ['app' => config('app.name')]) }}
            </a>
        </div>
    </main>
</body>
</html>
