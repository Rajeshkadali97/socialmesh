<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ConnectedAccountStatus;
use App\Enums\PostStatus;
use App\Models\Campaign;
use App\Models\ConnectedAccount;
use App\Models\Post;
use App\Models\PostTargetMetric;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Inertia\Inertia;
use Inertia\Response;

class AgencyController extends Controller
{
    public function overview(Request $request): Response
    {
        $clients = $this->authorizedClientWorkspaces($request);
        $clientIds = $clients->pluck('id');

        $portfolio = [
            'active_clients' => $clients->filter(fn (Workspace $w): bool => ($w->clientProfile?->status ?? 'active') === 'active')->count(),
            'connected_accounts' => ConnectedAccount::query()->whereIn('workspace_id', $clientIds)->count(),
            'published_this_month' => Post::query()
                ->whereIn('workspace_id', $clientIds)
                ->where('status', PostStatus::Published)
                ->where('published_at', '>=', Date::now()->startOfMonth())
                ->count(),
            'scheduled_posts' => Post::query()
                ->whereIn('workspace_id', $clientIds)
                ->where('status', PostStatus::Scheduled)
                ->count(),
            'failed_posts' => Post::query()
                ->whereIn('workspace_id', $clientIds)
                ->where('status', PostStatus::Failed)
                ->count(),
            'active_campaigns' => Campaign::query()
                ->whereIn('workspace_id', $clientIds)
                ->where('status', 'active')
                ->count(),
        ];

        $clientRows = $clients->map(function (Workspace $workspace): array {
            $accounts = ConnectedAccount::query()
                ->where('workspace_id', $workspace->id)
                ->get(['id', 'platform', 'status']);

            return [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'logo' => $workspace->logo,
                'status' => $workspace->clientProfile?->status ?? 'active',
                'platforms' => $accounts->pluck('platform')->map(fn ($p) => $p->value)->unique()->values()->all(),
                'needs_attention_accounts' => $accounts->where('status', ConnectedAccountStatus::NeedsAttention)->count(),
                'published_count' => Post::query()->where('workspace_id', $workspace->id)->where('status', PostStatus::Published)->count(),
                'scheduled_count' => Post::query()->where('workspace_id', $workspace->id)->where('status', PostStatus::Scheduled)->count(),
                'failed_count' => Post::query()->where('workspace_id', $workspace->id)->where('status', PostStatus::Failed)->count(),
            ];
        })->values()->all();

        $attention = [
            'failed_posts' => Post::query()
                ->whereIn('workspace_id', $clientIds)
                ->where('status', PostStatus::Failed)
                ->with('workspace:id,name')
                ->latest('updated_at')
                ->limit(10)
                ->get(['id', 'workspace_id', 'base_text', 'updated_at'])
                ->map(fn (Post $p): array => [
                    'id' => $p->id,
                    'client_name' => $p->workspace?->name,
                    'excerpt' => str($p->base_text ?? '')->limit(80)->toString(),
                    'updated_at' => $p->updated_at?->toIso8601String(),
                ])->all(),
            'disconnected_accounts' => ConnectedAccount::query()
                ->whereIn('workspace_id', $clientIds)
                ->where('status', ConnectedAccountStatus::NeedsAttention)
                ->with('workspace:id,name')
                ->get(['id', 'workspace_id', 'platform', 'display_name'])
                ->map(fn (ConnectedAccount $a): array => [
                    'id' => $a->id,
                    'client_name' => $a->workspace?->name,
                    'platform' => $a->platform->label(),
                    'display_name' => $a->display_name,
                ])->all(),
        ];

        return Inertia::render('agency/overview', [
            'portfolio' => $portfolio,
            'clients' => $clientRows,
            'attention' => $attention,
        ]);
    }

    public function calendar(Request $request): Response
    {
        $clients = $this->authorizedClientWorkspaces($request);
        $clientIds = $clients->pluck('id');

        $selectedClientId = $request->string('client_id')->toString();
        $selectedStatus = $request->string('status')->toString();
        $selectedPlatform = $request->string('platform')->toString();
        $selectedCampaignId = $request->string('campaign_id')->toString();

        $posts = Post::query()
            ->whereIn('workspace_id', $clientIds)
            ->when($selectedClientId !== '' && $clientIds->contains($selectedClientId), fn ($q) => $q->where('workspace_id', $selectedClientId))
            ->when($selectedStatus !== '', fn ($q) => $q->where('status', $selectedStatus))
            ->when($selectedCampaignId !== '', fn ($q) => $q->where('campaign_id', $selectedCampaignId))
            ->when($selectedPlatform !== '', fn ($q) => $q->whereHas('targets', fn ($t) => $t->where('platform', $selectedPlatform)))
            ->with(['workspace:id,name', 'targets:id,post_id,platform,status', 'campaignRecord:id,name'])
            ->orderByDesc('scheduled_at')
            ->limit(100)
            ->get()
            ->map(fn (Post $post): array => [
                'id' => $post->id,
                'client_id' => $post->workspace_id,
                'client_name' => $post->workspace?->name,
                'campaign_name' => $post->campaignRecord?->name,
                'excerpt' => str($post->base_text ?? '')->limit(100)->toString(),
                'status' => $post->status->value,
                'scheduled_at' => $post->scheduled_at?->toIso8601String(),
                'published_at' => $post->published_at?->toIso8601String(),
                'platforms' => $post->targets->pluck('platform')->map(fn ($p) => $p->value)->unique()->values()->all(),
            ])->all();

        return Inertia::render('agency/calendar', [
            'posts' => $posts,
            'clients' => $clients->map(fn (Workspace $w): array => ['id' => $w->id, 'name' => $w->name])->values()->all(),
            'filters' => [
                'client_id' => $selectedClientId,
                'status' => $selectedStatus,
                'platform' => $selectedPlatform,
                'campaign_id' => $selectedCampaignId,
            ],
        ]);
    }

    public function analytics(Request $request): Response
    {
        $clients = $this->authorizedClientWorkspaces($request);
        $clientIds = $clients->pluck('id');
        $selectedClientId = $request->string('client_id')->toString();
        $scopedIds = ($selectedClientId !== '' && $clientIds->contains($selectedClientId))
            ? collect([$selectedClientId])
            : $clientIds;

        $publishedCount = Post::query()
            ->whereIn('workspace_id', $scopedIds)
            ->where('status', PostStatus::Published)
            ->count();

        $metricsRow = PostTargetMetric::query()
            ->whereHas('postTarget.post', fn ($q) => $q->whereIn('workspace_id', $scopedIds))
            ->selectRaw('SUM(impressions) as impressions, SUM(likes) as likes, SUM(comments) as comments, SUM(shares) as shares')
            ->first();

        $clientComparison = $clients->map(function (Workspace $w): array {
            $published = Post::query()->where('workspace_id', $w->id)->where('status', PostStatus::Published)->count();
            $m = PostTargetMetric::query()
                ->whereHas('postTarget.post', fn ($q) => $q->where('workspace_id', $w->id))
                ->selectRaw('SUM(impressions) as impressions, SUM(likes) as likes, SUM(comments) as comments')
                ->first();

            return [
                'id' => $w->id,
                'name' => $w->name,
                'published_count' => $published,
                'impressions' => $m?->impressions !== null ? (int) $m->impressions : null,
                'likes' => $m?->likes !== null ? (int) $m->likes : null,
                'comments' => $m?->comments !== null ? (int) $m->comments : null,
            ];
        })->values()->all();

        return Inertia::render('agency/analytics', [
            'summary' => [
                'published_count' => $publishedCount,
                'impressions' => $metricsRow?->impressions !== null ? (int) $metricsRow->impressions : null,
                'likes' => $metricsRow?->likes !== null ? (int) $metricsRow->likes : null,
                'comments' => $metricsRow?->comments !== null ? (int) $metricsRow->comments : null,
                'shares' => $metricsRow?->shares !== null ? (int) $metricsRow->shares : null,
            ],
            'clientComparison' => $clientComparison,
            'clients' => $clients->map(fn (Workspace $w): array => ['id' => $w->id, 'name' => $w->name])->values()->all(),
            'selectedClientId' => $selectedClientId,
        ]);
    }

    /**
     * @return Collection<int, Workspace>
     */
    private function authorizedClientWorkspaces(Request $request): Collection
    {
        $user = $request->user();
        $memberWorkspaceIds = WorkspaceMembership::query()
            ->where('user_id', $user->id)
            ->pluck('workspace_id');

        return Workspace::query()
            ->whereIn('id', $memberWorkspaceIds)
            ->whereNotNull('parent_workspace_id')
            ->with('clientProfile')
            ->orderBy('name')
            ->get();
    }
}
