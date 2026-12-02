<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ConnectedAccountStatus;
use App\Models\ConnectedAccount;
use App\Services\Publishing\AccountProtectionGuard;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class MonitorAccountHealth extends Command
{
    protected $signature = 'accounts:monitor-health';

    protected $description = 'Monitor connected accounts for high 24h volume, rate limits, and ban-risk signals.';

    public function handle(AccountProtectionGuard $guard): int
    {
        $checked = 0;
        $warned = 0;

        ConnectedAccount::query()
            ->where('status', ConnectedAccountStatus::Active)
            ->chunkById(100, function ($accounts) use ($guard, &$checked, &$warned): void {
                foreach ($accounts as $account) {
                    $checked++;
                    $dailyLimit = $guard->dailyLimitFor($account);
                    $published24h = $guard->publishedCountLast24Hours($account);

                    if ($dailyLimit > 0 && $published24h >= (int) floor($dailyLimit * 0.8)) {
                        $warned++;
                        Log::warning('ConnectedAccount approaching 24h safety publishing limit.', [
                            'connected_account_id' => $account->id,
                            'platform' => $account->platform->value,
                            'handle' => $account->handle,
                            'published_24h' => $published24h,
                            'daily_limit' => $dailyLimit,
                        ]);
                    }
                }
            });

        $this->info("Checked {$checked} active accounts ({$warned} near daily limit).");

        return self::SUCCESS;
    }
}
