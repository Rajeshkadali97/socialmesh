<?php

declare(strict_types=1);

namespace App\Http\Controllers\ConnectedAccounts;

use App\Dto\ConnectedAccount\ConnectedAccountData;
use App\Enums\Platform;
use App\Http\Controllers\Controller;
use App\Models\ConnectedAccount;
use App\Services\ConnectedAccounts\AccountConnectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Direct Instagram API with Instagram Login OAuth flow
 * (`instagram.com/oauth/authorize` -> `api.instagram.com/oauth/access_token`
 * -> `graph.instagram.com/access_token` long-lived token exchange).
 *
 * Allows connecting Instagram Professional (Business/Creator) accounts directly
 * with Instagram credentials without going through Facebook Login.
 */
class InstagramOAuthController extends Controller
{
    private const string STATE_SESSION_KEY = 'accounts.instagram.oauth_state';

    private const array SCOPES = [
        'instagram_business_basic',
        'instagram_business_content_publish',
        'instagram_business_manage_comments',
        'instagram_business_manage_insights',
    ];

    public function __construct(
        private readonly AccountConnectionService $connections,
    ) {}

    public function redirect(Request $request): RedirectResponse
    {
        $request->user()->can('create', ConnectedAccount::class) ?: abort(403);

        $clientId = (string) config('services.instagram.client_id', '');
        $clientSecret = (string) config('services.instagram.client_secret', '');

        if ($clientId === '' || $clientSecret === '') {
            // Fall back to Meta Facebook Login if direct Instagram Login app is not configured.
            if (Platform::Facebook->isConfigured()) {
                return redirect()->route('accounts.meta.redirect');
            }

            abort(404);
        }

        $state = Str::random(40);
        $request->session()->put(self::STATE_SESSION_KEY, $state);
        $request->session()->save();

        $redirectUri = (string) (config('services.instagram.redirect') ?: route('accounts.instagram.callback'));

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => implode(',', self::SCOPES),
            'state' => $state,
        ]);

        return redirect()->away("https://www.instagram.com/oauth/authorize?{$query}");
    }

    public function callback(Request $request): RedirectResponse
    {
        $request->user()->can('create', ConnectedAccount::class) ?: abort(403);

        if ($request->filled('error')) {
            return redirect()->route('accounts.index')
                ->with('error', 'Instagram login was cancelled or declined.');
        }

        $expectedState = (string) $request->session()->pull(self::STATE_SESSION_KEY, '');
        $receivedState = (string) $request->query('state', '');

        if ($expectedState === '' || ! hash_equals($expectedState, $receivedState)) {
            return redirect()->route('accounts.index')
                ->with('error', 'Invalid Instagram OAuth state. Please try again.');
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()->route('accounts.index')
                ->with('error', 'Missing authorization code from Instagram.');
        }

        $clientId = (string) config('services.instagram.client_id', '');
        $clientSecret = (string) config('services.instagram.client_secret', '');
        $redirectUri = (string) (config('services.instagram.redirect') ?: route('accounts.instagram.callback'));

        try {
            $tokenResponse = Http::asForm()
                ->timeout(20)
                ->post('https://api.instagram.com/oauth/access_token', [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'grant_type' => 'authorization_code',
                    'redirect_uri' => $redirectUri,
                    'code' => $code,
                ])
                ->throw()
                ->json();

            $shortLivedToken = (string) ($tokenResponse['access_token'] ?? '');
            if ($shortLivedToken === '') {
                return redirect()->route('accounts.index')
                    ->with('error', 'Instagram did not return an access token.');
            }

            $longLivedResponse = Http::timeout(20)
                ->get('https://graph.instagram.com/access_token', [
                    'grant_type' => 'ig_exchange_token',
                    'client_secret' => $clientSecret,
                    'access_token' => $shortLivedToken,
                ])
                ->throw()
                ->json();

            $accessToken = (string) ($longLivedResponse['access_token'] ?? $shortLivedToken);
            $expiresIn = (int) ($longLivedResponse['expires_in'] ?? 5_184_000);

            $profile = Http::timeout(20)
                ->get('https://graph.instagram.com/v25.0/me', [
                    'fields' => 'user_id,username,name,profile_picture_url',
                    'access_token' => $accessToken,
                ])
                ->throw()
                ->json();

            $externalId = (string) ($profile['user_id'] ?? $profile['id'] ?? $tokenResponse['user_id'] ?? '');
            $username = (string) ($profile['username'] ?? $externalId);
            $displayName = (string) ($profile['name'] ?? $username);
            $avatarUrl = isset($profile['profile_picture_url']) ? (string) $profile['profile_picture_url'] : null;

            $data = new ConnectedAccountData(
                platform: Platform::Instagram,
                remoteAccountId: $externalId,
                handle: $username,
                displayName: $displayName,
                avatarUrl: $avatarUrl,
                authMethod: 'instagram_oauth',
                accessToken: $accessToken,
                refreshToken: null,
                tokenExpiresAt: Date::now()->addSeconds($expiresIn)->toImmutable(),
            );

            $this->connections->store($data, $request->user());

            return redirect()->route('accounts.index')
                ->with('success', "Connected Instagram account @{$username}.");
        } catch (Throwable $e) {
            Log::warning('Instagram direct OAuth callback failed.', [
                'message' => $e->getMessage(),
            ]);

            return redirect()->route('accounts.index')
                ->with('error', 'Could not complete Instagram login. Please try again.');
        }
    }
}
