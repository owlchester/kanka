<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogRejectedMcpRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('post') && $request->is('oauth/register') && $response->getStatusCode() === 400 && $response instanceof JsonResponse) {
            $data = $response->getData(true);

            if (is_array($data) && ($data['error'] ?? null) === 'invalid_redirect_uri') {
                $redirectUris = $request->input('redirect_uris');

                Log::warning('MCP OAuth client registration rejected: invalid redirect URI', [
                    'client_name' => $request->input('client_name') ?? $request->input('name'),
                    'redirect_uris' => is_array($redirectUris) ? array_values($redirectUris) : $redirectUris,
                    'error_description' => $data['error_description'] ?? null,
                ]);
            }
        }

        return $response;
    }
}
