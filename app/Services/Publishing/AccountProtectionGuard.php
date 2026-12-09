<?php

declare(strict_types=1);

namespace App\Services\Publishing;

use App\Enums\ConnectedAccountStatus;
use App\Enums\PostTargetStatus;
use App\Models\ConnectedAccount;
use App\Models\PostTarget;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Throwable;

class AccountProtectionGuard
{
    private const string PAUSE_CACHE_PREFIX = 'account_protection:pause:';

    /**
     * Evaluate whether the given account can safely publish right now.
     *
     * @return array{allowed: bool, reason: ?string, retry_after_seconds: ?int}
     */
    public function canPublish(ConnectedAccount $account, ?PostTarget $target = null): array
    {
        if (! config('protection.enabled', true)) {
            return ['allowed' => true, 'reason' => null, 'retry_after_seconds' => null];
        }

        if ($account->status === ConnectedAccountStatus::NeedsAttention) {
            return [
                'allowed' => false,
                'reason' => 'Account is paused (needs attention) to protect against bans.',
                'retry_after_seconds' => null,
            ];
        }

        $pausedUntil = $this->pausedUntilTimestamp($account);
        $nowTimestamp = Date::now()->getTimestamp();
        if ($pausedUntil !== null && $pausedUntil > $nowTimestamp) {
            $retryAfter = $pausedUntil - $nowTimestamp;

            return [
                'allowed' => false,
                'reason' => 'Account is in safety cooldown after a platform rate-limit or spam warning.',
                'retry_after_seconds' => $retryAfter,
            ];
        }

        $dailyLimit = $this->dailyLimitFor($account);
        $publishedLast24h = $this->publishedCountLast24Hours($account);

        if ($publishedLast24h >= $dailyLimit) {
            return [
                'allowed' => false,
                'reason' => "Daily safety cap ({$dailyLimit}/24h) reached for {$account->platform->label()}.",
                'retry_after_seconds' => 3600,
            ];
        }

        $minCooldown = (int) config('protection.min_cooldown_seconds', 300);
        if ($minCooldown > 0) {
            $lastPublishedAt = $this->lastPublishedAt($account);
            if ($lastPublishedAt !== null) {
                $elapsed = $nowTimestamp - $lastPublishedAt;
                if ($elapsed < $minCooldown) {
                    return [
                        'allowed' => false,
                        'reason' => "Cooldown active ({$minCooldown}s minimum between posts on {$account->platform->label()}).",
                        'retry_after_seconds' => $minCooldown - $elapsed,
                    ];
                }
            }
        }

        if ($target !== null && $this->hasRecentDuplicateCaption($account, $target)) {
            return [
                'allowed' => false,
                'reason' => "Duplicate caption blocked on {$account->platform->label()} to prevent automated spam flags.",
                'retry_after_seconds' => null,
            ];
        }

        return ['allowed' => true, 'reason' => null, 'retry_after_seconds' => null];
    }

    /**
     * Record a platform danger signal (rate limit, spam block, action block)
     * and pause the account temporarily so queued jobs stop hitting the API.
     */
    public function recordDangerSignal(
        ConnectedAccount $account,
        string $reason,
        ?int $pauseSeconds = null,
        bool $markNeedsAttention = false,
    ): void {
        $duration = $pauseSeconds ?? (int) config('protection.danger_pause_seconds', 3600);
        $until = Date::now()->addSeconds($duration)->timestamp;

        Cache::put(self::PAUSE_CACHE_PREFIX.$account->id, $until, $duration);

        if ($markNeedsAttention && $account->status !== ConnectedAccountStatus::NeedsAttention) {
            $account->forceFill(['status' => ConnectedAccountStatus::NeedsAttention])->save();
        }

        Log::warning('AccountProtectionGuard paused account.', [
            'connected_account_id' => $account->id,
            'platform' => $account->platform->value,
            'handle' => $account->handle,
            'reason' => $reason,
            'pause_seconds' => $duration,
            'marked_needs_attention' => $markNeedsAttention,
        ]);
    }

    /**
     * Inspect an exception from a publishing connector and auto-pause if it
     * looks like a Meta/X rate-limit, spam block, or temporary action block.
     */
    public function handlePublishingException(ConnectedAccount $account, Throwable $e): void
    {
        $message = strtolower($e->getMessage());

        $isHardBlock = str_contains($message, 'temporarily blocked')
            || str_contains($message, 'spam')
            || str_contains($message, '(#368)')
            || str_contains($message, 'action blocked')
            || str_contains($message, 'account locked')
            || str_contains($message, 'suspended');

        if ($isHardBlock) {
            $this->recordDangerSignal(
                $account,
                $e->getMessage(),
                (int) config('protection.danger_pause_seconds', 3600) * 4,
                true,
            );

            return;
        }

        $isRateLimit = str_contains($message, 'rate limit')
            || str_contains($message, 'too many requests')
            || str_contains($message, '429')
            || str_contains($message, '(#4)')
            || str_contains($message, '(#17)')
            || str_contains($message, '(#32)')
            || str_contains($message, '(#613)');

        if ($isRateLimit) {
            $this->recordDangerSignal($account, $e->getMessage());
        }
    }

    public function dailyLimitFor(ConnectedAccount $account): int
    {
        /** @var array<string, int> $limits */
        $limits = config('protection.daily_limits', []);

        return (int) ($limits[$account->platform->value] ?? 50);
    }

    public function publishedCountLast24Hours(ConnectedAccount $account): int
    {
        return PostTarget::query()
            ->where('connected_account_id', $account->id)
            ->where('status', PostTargetStatus::Published)
            ->where('updated_at', '>=', Date::now()->subDay())
            ->count();
    }

    private function lastPublishedAt(ConnectedAccount $account): ?int
    {
        $timestamp = PostTarget::query()
            ->where('connected_account_id', $account->id)
            ->where('status', PostTargetStatus::Published)
            ->latest('updated_at')
            ->value('updated_at');

        return $timestamp !== null ? Date::parse($timestamp)->getTimestamp() : null;
    }

    private function pausedUntilTimestamp(ConnectedAccount $account): ?int
    {
        $value = Cache::get(self::PAUSE_CACHE_PREFIX.$account->id);

        return is_numeric($value) ? (int) $value : null;
    }

    private function hasRecentDuplicateCaption(ConnectedAccount $account, PostTarget $target): bool
    {
        $windowSeconds = (int) config('protection.duplicate_caption_window_seconds', 86400);
        if ($windowSeconds <= 0) {
            return false;
        }

        $caption = $this->normalizedTargetCaption($target);
        if ($caption === '') {
            return false;
        }

        return PostTarget::query()
            ->where('connected_account_id', $account->id)
            ->where('id', '!=', $target->id)
            ->where('status', PostTargetStatus::Published)
            ->where('updated_at', '>=', Date::now()->subSeconds($windowSeconds))
            ->with('post:id,base_text')
            ->get(['id', 'post_id', 'sections', 'updated_at'])
            ->contains(fn (PostTarget $recent): bool => $this->normalizedTargetCaption($recent) === $caption);
    }

    private function normalizedTargetCaption(PostTarget $target): string
    {
        $sections = $target->sections ?? [];
        $text = $sections !== []
            ? implode("\n", $sections)
            : $target->post->base_text;

        return mb_strtolower(trim($text));
    }
}
