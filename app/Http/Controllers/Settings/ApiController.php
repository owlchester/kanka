<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreApiToken;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use Laravel\Passport\Client;
use Laravel\Passport\Token;

class ApiController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth', 'identity']);
    }

    /**
     * @return Factory|View
     */
    public function index(Request $request)
    {
        $tokens = $request->user()->tokens()
            ->with('client')
            ->where('revoked', false)
            ->where('expires_at', '>', Date::now())
            ->orderByDesc('created_at')
            ->get();

        // Retrieving all the user's connections to third-party OAuth app clients.
        $mcpConnections = $tokens
            ->filter(fn (Token $token): bool => ! $token->client->revoked && in_array('mcp:use', $token->scopes ?? [], true))
            ->values();

        $applications = $tokens
            ->reject(fn (Token $token): bool => $token->client->revoked || $token->client->firstParty() || in_array('mcp:use', $token->scopes ?? [], true))
            ->values();

        $clients = Client::where('user_id', auth()->user()->id)
            ->where('revoked', false)
            ->orderByDesc('created_at')
            ->paginate(config('limits.pagination'), ['*'], 'clientsPage');

        $tokens = $request->user()->tokens()
            ->with('client')
            ->where('revoked', false)
            ->where('expires_at', '>', Date::now())
            ->whereHas('client', fn ($query) => $query
                ->where('revoked', false)
                ->where('personal_access_client', true)
            )
            ->orderByDesc('created_at')
            ->paginate(config('limits.pagination'), ['*'], 'tokensPage');

        return view('settings.api', compact('tokens', 'clients', 'applications', 'mcpConnections'));
    }

    /**
     * Create a new api token form
     *
     * @return Application|Factory|\Illuminate\Contracts\View\View
     *
     * @throws AuthorizationException
     */
    public function create()
    {
        return view('settings.api.create');
    }

    public function store(StoreApiToken $request)
    {
        if (request()->ajax()) {
            return response()->json(['success' => true]);
        }

        $accessToken = auth()->user()->createToken($request['name'])->accessToken;

        return redirect()->route('settings.api')->with('new_token', $accessToken);
    }

    public function revoke(Request $request, Token $token)
    {
        $this->authorize('update', $token);

        $revokedToken = Token::where('user_id', auth()->user()->id)
            ->where('id', $token->id)
            ->first();

        $revokedToken->revoke();

        return redirect()->route('settings.api')->with('success', 'Token deleted successfully.');
    }
}
