<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\WorkspaceMembership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CampaignController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $workspaceIds = WorkspaceMembership::query()
            ->where('user_id', $user->id)
            ->pluck('workspace_id');

        $selectedWorkspaceId = $request->string('client_id')->toString();

        $campaigns = Campaign::query()
            ->whereIn('workspace_id', $workspaceIds)
            ->when($selectedWorkspaceId !== '' && $workspaceIds->contains($selectedWorkspaceId), fn ($q) => $q->where('workspace_id', $selectedWorkspaceId))
            ->with('workspace:id,name')
            ->withCount('posts')
            ->latest()
            ->get()
            ->map(fn (Campaign $c): array => [
                'id' => $c->id,
                'workspace_id' => $c->workspace_id,
                'client_name' => $c->workspace?->name,
                'name' => $c->name,
                'objective' => $c->objective,
                'description' => $c->description,
                'status' => $c->status,
                'starts_at' => $c->starts_at?->toDateString(),
                'ends_at' => $c->ends_at?->toDateString(),
                'posts_count' => $c->posts_count,
            ])->all();

        return Inertia::render('campaigns/index', [
            'campaigns' => $campaigns,
            'selectedClientId' => $selectedWorkspaceId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $workspaceIds = WorkspaceMembership::query()
            ->where('user_id', $user->id)
            ->pluck('workspace_id');

        $data = $request->validate([
            'workspace_id' => ['nullable', 'uuid'],
            'name' => ['required', 'string', 'max:150'],
            'objective' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'in:active,paused,completed,archived'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $targetWorkspaceId = $data['workspace_id'] ?? $user->current_workspace_id;
        abort_unless($workspaceIds->contains($targetWorkspaceId), 403);

        Campaign::create([
            'workspace_id' => $targetWorkspaceId,
            'name' => $data['name'],
            'objective' => $data['objective'] ?? null,
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? 'active',
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
        ]);

        return back()->with('success', "Campaign \"{$data['name']}\" created.");
    }

    public function show(Request $request, Campaign $campaign): Response
    {
        $this->authorizeCampaign($request, $campaign);

        $campaign->load(['workspace:id,name', 'posts:id,workspace_id,campaign_id,base_text,status,scheduled_at']);

        return Inertia::render('campaigns/show', [
            'campaign' => $campaign,
        ]);
    }

    public function update(Request $request, Campaign $campaign): RedirectResponse
    {
        $this->authorizeCampaign($request, $campaign);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'objective' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'in:active,paused,completed,archived'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $campaign->update($data);

        return back()->with('success', "Campaign \"{$campaign->name}\" updated.");
    }

    public function archive(Request $request, Campaign $campaign): RedirectResponse
    {
        $this->authorizeCampaign($request, $campaign);

        // Archiving must never delete associated posts or media.
        $campaign->update(['status' => 'archived']);

        return back()->with('success', "Campaign \"{$campaign->name}\" archived.");
    }

    private function authorizeCampaign(Request $request, Campaign $campaign): void
    {
        $isMember = WorkspaceMembership::query()
            ->where('user_id', $request->user()->id)
            ->where('workspace_id', $campaign->workspace_id)
            ->exists();

        abort_unless($isMember, 403);
    }
}
