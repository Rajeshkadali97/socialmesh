<?php

declare(strict_types=1);

use App\Enums\Platform;
use App\Enums\WorkspaceRole;
use App\Models\ConnectedAccount;
use App\Models\ConnectedAccountSecret;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use App\Services\Metrics\Connectors\InstagramMetricsConnector;
use App\Services\Publishing\TokenManager;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Http;

test('instagram connect redirects directly to instagram.com/oauth/authorize when configured', function () {
    config()->set('services.instagram.client_id', 'ig-app-123');
    config()->set('services.instagram.client_secret', 'ig-secret-456');
    config()->set('services.instagram.redirect', 'https://socialmesh.ebintech.in/accounts/callback/instagram');

    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user, 'owner')->create();
    WorkspaceMembership::create([
        'workspace_id' => $workspace->id,
        'user_id' => $user->id,
        'role' => WorkspaceRole::Owner,
    ]);
    $user->forceFill(['current_workspace_id' => $workspace->id])->save();

    $response = $this->actingAs($user)->get('/accounts/connect/instagram');

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toStartWith('https://www.instagram.com/oauth/authorize?');
    expect($response->headers->get('Location'))->toContain('client_id=ig-app-123');
});

test('instagram direct callback exchanges token and connects instagram account', function () {
    config()->set('services.instagram.client_id', 'ig-app-123');
    config()->set('services.instagram.client_secret', 'ig-secret-456');
    config()->set('services.instagram.redirect', 'https://socialmesh.ebintech.in/accounts/callback/instagram');

    Http::fake([
        'https://api.instagram.com/oauth/access_token' => Http::response([
            'access_token' => 'short-lived-token',
            'user_id' => '17841400001',
        ]),
        'https://graph.instagram.com/access_token*' => Http::response([
            'access_token' => 'long-lived-ig-token',
            'expires_in' => 5184000,
        ]),
        'https://graph.instagram.com/v25.0/me*' => Http::response([
            'user_id' => '17841400001',
            'username' => 'ebintech_ig',
            'name' => 'Ebin Tech IG',
        ]),
    ]);

    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user, 'owner')->create();
    WorkspaceMembership::create([
        'workspace_id' => $workspace->id,
        'user_id' => $user->id,
        'role' => WorkspaceRole::Owner,
    ]);
    $user->forceFill(['current_workspace_id' => $workspace->id])->save();

    $response = $this->actingAs($user)
        ->withSession(['accounts.instagram.oauth_state' => 'valid-state-123'])
        ->get('/accounts/callback/instagram?code=test-code&state=valid-state-123');

    $response->assertRedirect('/accounts');

    $account = ConnectedAccount::query()
        ->where('workspace_id', $workspace->id)
        ->where('platform', Platform::Instagram)
        ->first();

    expect($account)->not->toBeNull();
    expect($account->handle)->toBe('ebintech_ig');
    expect($account->auth_method)->toBe('instagram_oauth');
});

test('TokenManager refreshes near-expiry instagram_oauth token via graph.instagram.com', function () {
    Http::fake([
        'https://graph.instagram.com/refresh_access_token*' => Http::response([
            'access_token' => 'refreshed-ig-token',
            'token_type' => 'bearer',
            'expires_in' => 5184000,
        ]),
    ]);

    $account = ConnectedAccount::factory()->create([
        'platform' => Platform::Instagram,
        'auth_method' => 'instagram_oauth',
        'remote_account_id' => '17841400001',
        'token_expires_at' => Date::now()->addDays(2),
    ]);

    ConnectedAccountSecret::create([
        'connected_account_id' => $account->id,
        'access_token' => 'expiring-ig-token',
    ]);

    $credentials = app(TokenManager::class)->fresh($account, force: true);

    expect($credentials['access_token'])->toBe('refreshed-ig-token');
    expect($account->secret()->firstOrFail()->access_token)->toBe('refreshed-ig-token');

    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://graph.instagram.com/refresh_access_token')
        && $request['grant_type'] === 'ig_refresh_token'
        && $request['access_token'] === 'expiring-ig-token');
});

test('InstagramMetricsConnector uses graph.instagram.com for instagram_oauth accounts', function () {
    Http::fake([
        'https://graph.instagram.com/*' => Http::response([
            'followers_count' => 1234,
        ]),
    ]);

    $account = ConnectedAccount::factory()->create([
        'platform' => Platform::Instagram,
        'auth_method' => 'instagram_oauth',
        'remote_account_id' => '17841400001',
    ]);

    $snapshot = app(InstagramMetricsConnector::class)->fetchAccount($account, [
        'access_token' => 'direct-ig-token',
    ]);

    expect($snapshot->followers)->toBe(1234);

    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://graph.instagram.com/')
        && ! str_contains($request->url(), 'graph.facebook.com'));
});

test('Platform::Instagram reports configured when only direct instagram credentials exist', function () {
    config()->set('services.facebook.client_id', null);
    config()->set('services.facebook.client_secret', null);
    config()->set('services.instagram.client_id', 'ig-only-id');
    config()->set('services.instagram.client_secret', 'ig-only-secret');

    expect(Platform::Instagram->isConfigured())->toBeTrue();
    expect(Platform::Facebook->isConfigured())->toBeFalse();
});
