<?php

declare(strict_types=1);

use App\Enums\ConnectedAccountStatus;
use App\Enums\Platform;
use App\Enums\PostTargetStatus;
use App\Models\ConnectedAccount;
use App\Models\Post;
use App\Models\PostTarget;
use App\Services\Publishing\AccountProtectionGuard;
use Illuminate\Support\Facades\Date;

test('allows publishing when account is active and under limits', function () {
    $account = ConnectedAccount::factory()->create([
        'platform' => Platform::Instagram,
        'status' => ConnectedAccountStatus::Active,
    ]);

    $result = app(AccountProtectionGuard::class)->canPublish($account);

    expect($result['allowed'])->toBeTrue();
    expect($result['reason'])->toBeNull();
});

test('blocks publishing when account is in needs_attention status', function () {
    $account = ConnectedAccount::factory()->create([
        'platform' => Platform::Instagram,
        'status' => ConnectedAccountStatus::NeedsAttention,
    ]);

    $result = app(AccountProtectionGuard::class)->canPublish($account);

    expect($result['allowed'])->toBeFalse();
    expect($result['retry_after_seconds'])->toBeNull();
});

test('enforces minimum cooldown between posts on the same account', function () {
    config()->set('protection.min_cooldown_seconds', 300);

    $account = ConnectedAccount::factory()->create([
        'platform' => Platform::Instagram,
        'status' => ConnectedAccountStatus::Active,
    ]);

    $post = Post::factory()->create(['workspace_id' => $account->workspace_id]);
    PostTarget::factory()->create([
        'post_id' => $post->id,
        'connected_account_id' => $account->id,
        'platform' => Platform::Instagram,
        'status' => PostTargetStatus::Published,
        'updated_at' => Date::now()->subSeconds(30),
    ]);

    $result = app(AccountProtectionGuard::class)->canPublish($account);

    expect($result['allowed'])->toBeFalse();
    expect($result['retry_after_seconds'])->toBeGreaterThan(0);
});

test('enforces daily safety cap per account', function () {
    config()->set('protection.daily_limits.instagram', 2);
    config()->set('protection.min_cooldown_seconds', 0);

    $account = ConnectedAccount::factory()->create([
        'platform' => Platform::Instagram,
        'status' => ConnectedAccountStatus::Active,
    ]);

    $posts = Post::factory()->count(2)->create(['workspace_id' => $account->workspace_id]);
    foreach ($posts as $post) {
        PostTarget::factory()->create([
            'post_id' => $post->id,
            'connected_account_id' => $account->id,
            'platform' => Platform::Instagram,
            'status' => PostTargetStatus::Published,
            'updated_at' => Date::now()->subHours(2),
        ]);
    }

    $result = app(AccountProtectionGuard::class)->canPublish($account);

    expect($result['allowed'])->toBeFalse();
    expect($result['reason'])->toContain('Daily safety cap');
});

test('auto-pauses account and marks needs_attention on hard block exception', function () {
    $account = ConnectedAccount::factory()->create([
        'platform' => Platform::Facebook,
        'status' => ConnectedAccountStatus::Active,
    ]);

    app(AccountProtectionGuard::class)->handlePublishingException(
        $account,
        new RuntimeException('(#368) The action attempted has been deemed abusive or is otherwise disallowed (temporarily blocked).'),
    );

    expect($account->fresh()->status)->toBe(ConnectedAccountStatus::NeedsAttention);

    $result = app(AccountProtectionGuard::class)->canPublish($account->fresh());
    expect($result['allowed'])->toBeFalse();
});

test('blocks duplicate caption burst within configured window and allows distinct caption', function () {
    config()->set('protection.min_cooldown_seconds', 0);
    config()->set('protection.duplicate_caption_window_seconds', 86400);

    $account = ConnectedAccount::factory()->create([
        'platform' => Platform::Instagram,
        'status' => ConnectedAccountStatus::Active,
    ]);

    $priorPost = Post::factory()->create([
        'workspace_id' => $account->workspace_id,
        'base_text' => 'Launching today! #promo',
    ]);
    PostTarget::factory()->create([
        'post_id' => $priorPost->id,
        'connected_account_id' => $account->id,
        'platform' => Platform::Instagram,
        'sections' => ['Launching today! #promo'],
        'status' => PostTargetStatus::Published,
        'updated_at' => Date::now()->subHour(),
    ]);

    $duplicatePost = Post::factory()->create([
        'workspace_id' => $account->workspace_id,
        'base_text' => '  launching today! #promo  ',
    ]);
    $duplicateTarget = PostTarget::factory()->create([
        'post_id' => $duplicatePost->id,
        'connected_account_id' => $account->id,
        'platform' => Platform::Instagram,
        'sections' => ['  launching today! #promo  '],
        'status' => PostTargetStatus::Pending,
    ]);

    $blocked = app(AccountProtectionGuard::class)->canPublish($account, $duplicateTarget);

    expect($blocked['allowed'])->toBeFalse();
    expect($blocked['retry_after_seconds'])->toBeNull();
    expect($blocked['reason'])->toContain('Duplicate caption blocked');

    $distinctPost = Post::factory()->create([
        'workspace_id' => $account->workspace_id,
        'base_text' => 'Behind the scenes studio tour',
    ]);
    $distinctTarget = PostTarget::factory()->create([
        'post_id' => $distinctPost->id,
        'connected_account_id' => $account->id,
        'platform' => Platform::Instagram,
        'sections' => ['Behind the scenes studio tour'],
        'status' => PostTargetStatus::Pending,
    ]);

    $allowed = app(AccountProtectionGuard::class)->canPublish($account, $distinctTarget);

    expect($allowed['allowed'])->toBeTrue();
});
