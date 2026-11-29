<?php

use Illuminate\Support\Facades\Date;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Token;

it('lists MCP authorizations separately from personal tokens and ordinary OAuth apps', function () {
    $this->asUser();
    $user = auth()->user();
    $clients = app(ClientRepository::class);

    $mcpClient = $clients->createAuthorizationCodeGrantClient(
        'OpenCode',
        ['http://localhost/callback'],
        false,
    );
    $oauthClient = $clients->createAuthorizationCodeGrantClient(
        'Calendar Assistant',
        ['https://example.test/callback'],
        false,
        $user,
    );

    foreach ([[$mcpClient, ['mcp:use']], [$oauthClient, ['read']]] as [$client, $scopes]) {
        Token::query()->create([
            'id' => (string) str()->uuid(),
            'user_id' => $user->id,
            'client_id' => $client->id,
            'name' => $client->name,
            'scopes' => $scopes,
            'revoked' => false,
            'expires_at' => Date::now()->addDay(),
        ]);
    }

    $this->get(route('settings.api'))
        ->assertOk()
        ->assertSee('MCP Connections')
        ->assertSee('OpenCode')
        ->assertSee('MCP · read only')
        ->assertSee('Calendar Assistant')
        ->assertSee('Authorised Applications');
});

it('only lists personal access tokens in the personal access tokens table', function () {
    $this->asUser();
    $user = auth()->user();
    $clients = app(ClientRepository::class);

    $personalClient = $clients->createPersonalAccessGrantClient('Kanka');
    $mcpClient = $clients->createAuthorizationCodeGrantClient(
        'OpenCode',
        ['http://localhost/callback'],
        false,
    );
    $oauthClient = $clients->createAuthorizationCodeGrantClient(
        'Calendar Assistant',
        ['https://example.test/callback'],
        false,
        $user,
    );

    Token::query()->create([
        'id' => (string) str()->uuid(),
        'user_id' => $user->id,
        'client_id' => $personalClient->id,
        'name' => 'My API Token',
        'scopes' => [],
        'revoked' => false,
        'expires_at' => Date::now()->addDay(),
    ]);

    foreach ([[$mcpClient, ['mcp:use']], [$oauthClient, ['read']]] as [$client, $scopes]) {
        Token::query()->create([
            'id' => (string) str()->uuid(),
            'user_id' => $user->id,
            'client_id' => $client->id,
            'name' => null,
            'scopes' => $scopes,
            'revoked' => false,
            'expires_at' => Date::now()->addDay(),
        ]);
    }

    $this->get(route('settings.api'))
        ->assertOk()
        ->assertViewHas('tokens', fn ($tokens) => $tokens->total() === 1 && $tokens->first()->name === 'My API Token')
        ->assertViewHas('mcpConnections', fn ($connections) => $connections->count() === 1)
        ->assertViewHas('applications', fn ($applications) => $applications->count() === 1)
        ->assertSee('My API Token');
});
