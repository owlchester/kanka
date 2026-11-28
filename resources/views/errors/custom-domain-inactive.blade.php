<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5">
    <meta name="robots" content="noindex, nofollow" />
    <title>{{ __('campaigns/custom-domain.inactive.title') }}</title>
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-base-200 text-base-content antialiased flex items-center justify-center p-6">
    <main class="w-full max-w-md rounded-xl bg-base-100 p-8 shadow-sm text-center flex flex-col gap-4">
        <h1 class="text-2xl font-semibold">{{ __('campaigns/custom-domain.inactive.title') }}</h1>
        <p class="text-sm text-base-content/80">
            {{ __('campaigns/custom-domain.inactive.body', ['domain' => $domain]) }}
        </p>
        <div class="pt-2">
            <a href="{{ \App\Facades\Domain::appBaseUrl() }}" class="btn2 btn-primary">
                {{ __('campaigns/custom-domain.inactive.back_to_app', ['app' => config('app.name')]) }}
            </a>
        </div>
    </main>
</body>
</html>
