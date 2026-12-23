<?php

use App\Livewire\Admin\AiAccess;
use App\Models\McpActivity;
use App\Models\Profile;
use App\Support\McpTokens;
use App\Support\Snapshot;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\ClientRepository;
use Livewire\Livewire;

beforeEach(function () {
    if (! file_exists(storage_path('oauth/oauth-private.key'))) {
        Artisan::call('passport:keys');
    }

    $this->admin = adminUser();
    $this->actingAs($this->admin);
});

test('the admin can create a personal MCP token and revoke it', function () {
    Livewire::test(AiAccess::class)
        ->assertSee(route('mcp'))
        ->set('tokenName', 'Claude Code — PC')
        ->call('createToken')
        ->assertHasNoErrors()
        ->assertSet('newToken', fn (?string $token) => str_starts_with((string) $token, 'eyJ'))
        ->assertSee('Claude Code — PC');

    $token = $this->admin->tokens()->firstOrFail();
    expect($token->scopes)->toBe(['mcp:use']);

    Livewire::test(AiAccess::class)->call('revoke', (string) $token->id);

    expect($token->fresh()->revoked)->toBeTrue();
});

test('a personal token gives access to the MCP server until it is revoked', function () {
    $token = McpTokens::create($this->admin, 'Test');
    $headers = ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json, text/event-stream'];
    $payload = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'];

    $this->app['auth']->forgetGuards();
    $this->postJson('/mcp', $payload, $headers)->assertOk()->assertJsonCount(19, 'result.tools');

    $this->admin->tokens()->update(['revoked' => true]);
    $this->app['auth']->forgetGuards();
    $this->postJson('/mcp', $payload, $headers)->assertUnauthorized();
});

test('the journal lists AI actions and lets the admin undo them', function () {
    $profile = Profile::current();
    $profile->update(['city' => 'Douala']);
    $before = Snapshot::take($profile);
    $profile->update(['city' => 'Yaoundé']);

    $activity = McpActivity::query()->create([
        'tool' => 'update-profile',
        'summary' => 'Profil modifié : city',
        'subject_type' => $profile::class,
        'subject_id' => $profile->id,
        'before' => $before,
        'after' => Snapshot::take($profile),
    ]);

    Livewire::test(AiAccess::class)
        ->assertSee('Profil modifié : city')
        ->call('undo', $activity->id);

    expect(Profile::current()->city)->toBe('Douala')
        ->and($activity->fresh()->undone_at)->not->toBeNull();
});

test('the OAuth consent screen asks the admin to authorize the AI client', function () {
    $this->get(authorizationUrl())->assertOk()->assertSee('Autoriser « Claude » ?', false);
});

test('guests are sent to the admin login before authorizing a client', function () {
    auth()->logout();

    $this->get(authorizationUrl())->assertRedirect(route('admin.login'));
});

function authorizationUrl(): string
{
    $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient('Claude', ['https://claude.ai/api/mcp/auth_callback'], confidential: false);

    return '/oauth/authorize?'.http_build_query([
        'client_id' => $client->getKey(),
        'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback',
        'response_type' => 'code',
        'scope' => 'mcp:use',
        'state' => 'abc',
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', str_repeat('v', 64), true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
    ]);
}
