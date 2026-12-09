<?php

use App\Http\Controllers\AgencyController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientOverviewController;
use App\Http\Controllers\CommandSearchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Gifs\GifBrowserController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Posts\PostMediaContentController;
use App\Http\Controllers\PublicShareController;
use App\Http\Controllers\PublicShareDecisionController;
use App\Http\Controllers\WorkspaceMentionController;
use App\Http\Middleware\NoIndex;
use App\Services\Gifs\KlipyClient;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'))->name('home');

Route::get('/share/{token}', [PublicShareController::class, 'show'])
    ->middleware([NoIndex::class, 'throttle:30,1'])
    ->name('share.show')
    ->where('token', '[A-Za-z0-9\-]+');

Route::get('/media/{mediaId}/signed', [PostMediaContentController::class, 'showSigned'])
    ->middleware([NoIndex::class, 'throttle:120,1'])
    ->name('media.signed');

Route::post('/share/{token}/decision', [PublicShareDecisionController::class, 'store'])
    ->middleware([NoIndex::class, 'throttle:20,1'])
    ->name('share.decision')
    ->where('token', '[A-Za-z0-9\-]+');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('agency/overview', [AgencyController::class, 'overview'])->name('agency.overview');
    Route::get('agency/calendar', [AgencyController::class, 'calendar'])->name('agency.calendar');
    Route::get('agency/analytics', [AgencyController::class, 'analytics'])->name('agency.analytics');

    Route::get('campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::post('campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::get('campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
    Route::put('campaigns/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
    Route::post('campaigns/{campaign}/archive', [CampaignController::class, 'archive'])->name('campaigns.archive');

    Route::get('clients', [ClientOverviewController::class, 'index'])->name('clients.index');
    Route::get('clients/create', [ClientController::class, 'create'])->name('clients.create');
    Route::post('clients', [ClientController::class, 'store'])->name('clients.store');
    Route::get('clients/{workspace}', [ClientController::class, 'show'])->name('clients.show');
    Route::get('clients/{workspace}/edit', [ClientController::class, 'edit'])->name('clients.edit');
    Route::put('clients/{workspace}', [ClientController::class, 'update'])->name('clients.update');
    Route::post('clients/{workspace}/accounts/assign', [ClientController::class, 'assignAccount'])->name('clients.accounts.assign');
    Route::post('clients/{workspace}/archive', [ClientController::class, 'archive'])->name('clients.archive');
    Route::post('workspace-mentions', [WorkspaceMentionController::class, 'store'])->name('workspace-mentions.store');
    Route::delete('workspace-mentions/{workspaceMention}', [WorkspaceMentionController::class, 'destroy'])->name('workspace-mentions.destroy');

    // Browsing is a proxied third-party read; throttle it like the media routes.
    // whereIn('catalog', ...) below is a route constraint, so Laravel evaluates it during
    // route matching, before the `auth` middleware above ever runs. An unknown catalog
    // therefore 404s even for a guest (rather than the 401 an authenticated-only guard would
    // produce). That's acceptable: the catalog list is already public (it ships in the client
    // bundle as GIF_CATALOGS), so the 404-vs-401 distinction doesn't leak anything new.
    Route::middleware(['gifs.enabled', 'throttle:120,1'])->group(function (): void {
        Route::get('gifs/{catalog}/recent', [GifBrowserController::class, 'recent'])
            ->name('gifs.recent')
            ->whereIn('catalog', KlipyClient::CATALOGS);
        Route::get('gifs/{catalog}', [GifBrowserController::class, 'index'])
            ->name('gifs.browse')
            ->whereIn('catalog', KlipyClient::CATALOGS);
    });
});

Route::middleware('auth')->group(function () {
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::delete('notifications', [NotificationController::class, 'destroyAll'])->name('notifications.destroy-all');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::delete('notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::get('command-search', CommandSearchController::class)
        ->middleware('throttle:60,1')
        ->name('command-search');
});

require __DIR__.'/workspace.php';
require __DIR__.'/auth.php';
require __DIR__.'/settings.php';
require __DIR__.'/accounts.php';
require __DIR__.'/posts.php';
require __DIR__.'/engagement.php';
require __DIR__.'/messaging.php';
require __DIR__.'/feedback.php';
