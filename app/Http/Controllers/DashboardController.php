<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Models\Campaign;
use App\Models\Post;
use App\Models\Workspace;
use App\Models\WorkspaceMention;
use App\Support\ClientOverview;
use App\Support\Onboarding\OnboardingPresenter;
use App\Support\PostListItem;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * The compose-first home: the inline composer plus a recent-posts feed.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $workspace = $user?->currentWorkspace;

        return Inertia::render('dashboard', [
            // A closure, so partial reloads that don't ask for it skip the aggregates.
            'weekStats' => function () use ($user): ?array {
                $current = collect(ClientOverview::make($user))->firstWhere('id', $user->current_workspace_id);

                return $current === null ? null : [
                    'scheduled_next_7_days' => $current['posts']['next_7_days'],
                    'published_last_7_days' => $current['posts']['published_7_days'],
                    'drafts' => Post::query()->where('status', PostStatus::Draft->value)->count(),
                    'needs_attention' => $current['posts']['problems'] + $current['accounts']['needs_attention'],
                ];
            },
            'onboarding' => $workspace instanceof Workspace
                ? OnboardingPresenter::make($workspace, $user)
                : null,
            'campaigns' => $workspace instanceof Workspace
                ? Campaign::query()
                    ->where('workspace_id', $workspace->id)
                    ->where('status', '!=', 'archived')
                    ->orderBy('name')
                    ->get(['id', 'name', 'status'])
                    ->all()
                : [],
            'savedMentions' => $user?->current_workspace_id
                ? WorkspaceMention::withoutGlobalScopes()
                    ->where('workspace_id', $user->current_workspace_id)
                    ->orderBy('name')
                    ->get()
                    ->map(fn (WorkspaceMention $mention): array => WorkspaceMentionController::view($mention))
                    ->all()
                : [],
            'posts' => Inertia::defer(fn (): array => Post::query()
                ->with(['author:id,name', 'targets', 'media'])
                ->latest('updated_at')
                ->limit(25)
                ->get()
                ->map(fn (Post $post): array => PostListItem::make($post))
                ->all()),
        ]);
    }
}
