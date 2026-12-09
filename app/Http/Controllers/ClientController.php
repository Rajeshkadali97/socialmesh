<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Enums\WorkspaceRole;
use App\Http\Requests\Clients\StoreClientRequest;
use App\Models\ClientProfile;
use App\Models\ConnectedAccount;
use App\Models\Post;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('clients/create', [
            'defaultTimezone' => $request->user()->currentWorkspace()->value('timezone') ?? config('app.timezone', 'UTC'),
        ]);
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $user = $request->user();
        $agencyWorkspace = $user->currentWorkspace()->first()
            ?? $user->workspaces()->orderBy('created_at')->first();

        $data = $request->validated();

        $clientWorkspace = DB::transaction(function () use ($user, $agencyWorkspace, $data): Workspace {
            $baseSlug = Str::slug($data['name']) ?: 'client';
            $slug = $baseSlug.'-'.Str::lower(Str::random(6));

            $workspace = Workspace::create([
                'parent_workspace_id' => $agencyWorkspace?->id,
                'name' => $data['name'],
                'slug' => $slug,
                'timezone' => $data['timezone'] ?? $agencyWorkspace?->timezone ?? 'UTC',
                'owner_id' => $user->id,
            ]);

            WorkspaceMembership::create([
                'workspace_id' => $workspace->id,
                'user_id' => $user->id,
                'role' => WorkspaceRole::Owner,
            ]);

            ClientProfile::create([
                'workspace_id' => $workspace->id,
                'industry' => $data['industry'] ?? null,
                'website' => $data['website'] ?? null,
                'logo_url' => $data['logo_url'] ?? null,
                'description' => $data['description'] ?? null,
                'location' => $data['location'] ?? null,
                'primary_contact_name' => $data['primary_contact_name'] ?? null,
                'primary_contact_email' => $data['primary_contact_email'] ?? null,
                'primary_contact_phone' => $data['primary_contact_phone'] ?? null,
                'account_manager_id' => $data['account_manager_id'] ?? $user->id,
                'brand_tone' => $data['brand_tone'] ?? null,
                'target_audience' => $data['target_audience'] ?? null,
                'brand_colors' => $data['brand_colors'] ?? null,
                'content_guidelines' => $data['content_guidelines'] ?? null,
                'restricted_topics' => $data['restricted_topics'] ?? null,
                'status' => $data['status'] ?? 'active',
                'started_at' => $data['started_at'] ?? null,
                'services' => $data['services'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
            ]);

            return $workspace;
        });

        return redirect()->route('clients.index')
            ->with('success', "Client \"{$clientWorkspace->name}\" onboarded.");
    }

    public function show(Request $request, Workspace $workspace): Response
    {
        $user = $request->user();
        $userWorkspaceIds = WorkspaceMembership::query()
            ->where('user_id', $user->id)
            ->pluck('workspace_id');

        abort_unless($userWorkspaceIds->contains($workspace->id), 403);

        $workspace->load(['clientProfile', 'campaigns' => fn ($q) => $q->latest()]);

        $accounts = ConnectedAccount::query()
            ->where('workspace_id', $workspace->id)
            ->orderBy('platform')
            ->get(['id', 'platform', 'handle', 'display_name', 'avatar_url', 'status'])
            ->map(fn (ConnectedAccount $account): array => [
                'id' => $account->id,
                'platform' => $account->platform->value,
                'platform_label' => $account->platform->label(),
                'handle' => $account->handle,
                'display_name' => $account->display_name,
                'avatar_url' => $account->avatar_url,
                'status' => $account->status->value,
            ]);

        $assignableAccounts = ConnectedAccount::query()
            ->whereIn('workspace_id', $userWorkspaceIds)
            ->where('workspace_id', '!=', $workspace->id)
            ->with('workspace:id,name')
            ->orderBy('platform')
            ->get(['id', 'workspace_id', 'platform', 'handle', 'display_name'])
            ->map(fn (ConnectedAccount $account): array => [
                'id' => $account->id,
                'platform_label' => $account->platform->label(),
                'handle' => $account->handle,
                'display_name' => $account->display_name,
                'current_workspace_name' => $account->workspace?->name,
            ]);

        $postCounts = [
            'published' => Post::query()->where('workspace_id', $workspace->id)->where('status', PostStatus::Published)->count(),
            'scheduled' => Post::query()->where('workspace_id', $workspace->id)->where('status', PostStatus::Scheduled)->count(),
            'draft' => Post::query()->where('workspace_id', $workspace->id)->where('status', PostStatus::Draft)->count(),
            'failed' => Post::query()->where('workspace_id', $workspace->id)->where('status', PostStatus::Failed)->count(),
        ];

        return Inertia::render('clients/show', [
            'client' => [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'timezone' => $workspace->timezone,
                'profile' => $workspace->clientProfile,
            ],
            'accounts' => $accounts,
            'assignableAccounts' => $assignableAccounts,
            'campaigns' => $workspace->campaigns,
            'postCounts' => $postCounts,
        ]);
    }

    public function edit(Request $request, Workspace $workspace): Response
    {
        abort_unless(
            WorkspaceMembership::query()
                ->where('user_id', $request->user()->id)
                ->where('workspace_id', $workspace->id)
                ->exists(),
            403
        );

        $workspace->load('clientProfile');

        return Inertia::render('clients/edit', [
            'client' => [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'timezone' => $workspace->timezone,
                'profile' => $workspace->clientProfile,
            ],
        ]);
    }

    public function update(StoreClientRequest $request, Workspace $workspace): RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            WorkspaceMembership::query()
                ->where('user_id', $user->id)
                ->where('workspace_id', $workspace->id)
                ->exists(),
            403
        );

        $data = $request->validated();

        DB::transaction(function () use ($workspace, $user, $data): void {
            $workspace->forceFill([
                'name' => $data['name'],
                'timezone' => $data['timezone'] ?? $workspace->timezone ?? 'UTC',
            ])->save();

            $workspace->clientProfile()->updateOrCreate(
                ['workspace_id' => $workspace->id],
                [
                    'industry' => $data['industry'] ?? null,
                    'website' => $data['website'] ?? null,
                    'logo_url' => $data['logo_url'] ?? null,
                    'description' => $data['description'] ?? null,
                    'location' => $data['location'] ?? null,
                    'primary_contact_name' => $data['primary_contact_name'] ?? null,
                    'primary_contact_email' => $data['primary_contact_email'] ?? null,
                    'primary_contact_phone' => $data['primary_contact_phone'] ?? null,
                    'account_manager_id' => $data['account_manager_id'] ?? $user->id,
                    'brand_tone' => $data['brand_tone'] ?? null,
                    'target_audience' => $data['target_audience'] ?? null,
                    'brand_colors' => $data['brand_colors'] ?? null,
                    'content_guidelines' => $data['content_guidelines'] ?? null,
                    'restricted_topics' => $data['restricted_topics'] ?? null,
                    'status' => $data['status'] ?? $workspace->clientProfile?->status ?? 'active',
                    'started_at' => $data['started_at'] ?? null,
                    'services' => $data['services'] ?? null,
                    'internal_notes' => $data['internal_notes'] ?? null,
                ]
            );
        });

        return redirect()->route('clients.show', $workspace)
            ->with('success', "Client \"{$workspace->name}\" updated.");
    }

    public function assignAccount(Request $request, Workspace $workspace): RedirectResponse
    {
        $user = $request->user();
        $userWorkspaceIds = WorkspaceMembership::query()
            ->where('user_id', $user->id)
            ->pluck('workspace_id');

        abort_unless($userWorkspaceIds->contains($workspace->id), 403);

        $validated = $request->validate([
            'connected_account_id' => ['required', 'uuid', 'exists:connected_accounts,id'],
        ]);

        $account = ConnectedAccount::query()->findOrFail($validated['connected_account_id']);
        abort_unless($userWorkspaceIds->contains($account->workspace_id), 403);

        // Reassign workspace ownership only; never touch ConnectedAccountSecret or OAuth tokens.
        $account->forceFill(['workspace_id' => $workspace->id])->save();

        return back()->with('success', "Assigned {$account->display_name} to {$workspace->name}.");
    }

    public function archive(Request $request, Workspace $workspace): RedirectResponse
    {
        abort_unless(
            WorkspaceMembership::query()
                ->where('user_id', $request->user()->id)
                ->where('workspace_id', $workspace->id)
                ->exists(),
            403
        );

        $profile = $workspace->clientProfile()->firstOrCreate([
            'workspace_id' => $workspace->id,
        ]);

        $profile->update(['status' => 'archived']);

        return back()->with('success', "Client \"{$workspace->name}\" archived.");
    }
}
