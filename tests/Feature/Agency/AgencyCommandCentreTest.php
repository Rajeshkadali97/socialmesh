<?php

declare(strict_types=1);

use App\Enums\Platform;
use App\Enums\PostStatus;
use App\Enums\WorkspaceRole;
use App\Models\Campaign;
use App\Models\ConnectedAccount;
use App\Models\Post;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;

test('agency overview aggregates authorized child client workspaces only', function () {
    $user = User::factory()->create();
    $stranger = User::factory()->create();

    $agency = Workspace::factory()->for($user, 'owner')->create(['name' => 'Ebin Tech']);
    $clientA = Workspace::factory()->for($user, 'owner')->create([
        'name' => 'Client A',
        'parent_workspace_id' => $agency->id,
    ]);
    $unrelatedClient = Workspace::factory()->for($stranger, 'owner')->create([
        'name' => 'Unrelated Client',
        'parent_workspace_id' => $agency->id,
    ]);

    foreach ([$agency, $clientA] as $ws) {
        WorkspaceMembership::create([
            'workspace_id' => $ws->id,
            'user_id' => $user->id,
            'role' => WorkspaceRole::Owner,
        ]);
    }

    ConnectedAccount::factory()->create(['workspace_id' => $clientA->id, 'platform' => Platform::Facebook]);
    ConnectedAccount::factory()->create(['workspace_id' => $unrelatedClient->id, 'platform' => Platform::Facebook]);

    $this->actingAs($user)
        ->get('/agency/overview')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('agency/overview')
            ->where('portfolio.active_clients', 1)
            ->where('portfolio.connected_accounts', 1)
            ->has('clients', 1)
            ->where('clients.0.name', 'Client A')
        );
});

test('agency calendar filters posts by client and status', function () {
    $user = User::factory()->create();
    $agency = Workspace::factory()->for($user, 'owner')->create(['name' => 'Ebin Tech']);
    $clientA = Workspace::factory()->for($user, 'owner')->create(['name' => 'Client A', 'parent_workspace_id' => $agency->id]);
    $clientB = Workspace::factory()->for($user, 'owner')->create(['name' => 'Client B', 'parent_workspace_id' => $agency->id]);

    foreach ([$agency, $clientA, $clientB] as $ws) {
        WorkspaceMembership::create([
            'workspace_id' => $ws->id,
            'user_id' => $user->id,
            'role' => WorkspaceRole::Owner,
        ]);
    }

    Post::factory()->create(['workspace_id' => $clientA->id, 'status' => PostStatus::Scheduled, 'base_text' => 'Client A Post']);
    Post::factory()->create(['workspace_id' => $clientB->id, 'status' => PostStatus::Scheduled, 'base_text' => 'Client B Post']);

    $this->actingAs($user)
        ->get("/agency/calendar?client_id={$clientA->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('agency/calendar')
            ->has('posts', 1)
            ->where('posts.0.client_name', 'Client A')
        );
});

test('campaign crud and archive preserves associated posts and enforces workspace authorization', function () {
    $user = User::factory()->create();
    $stranger = User::factory()->create();
    $client = Workspace::factory()->for($user, 'owner')->create(['name' => 'Client A']);

    WorkspaceMembership::create([
        'workspace_id' => $client->id,
        'user_id' => $user->id,
        'role' => WorkspaceRole::Owner,
    ]);
    $user->forceFill(['current_workspace_id' => $client->id])->save();

    $this->actingAs($user)
        ->post('/campaigns', ['name' => 'Q4 Launch', 'objective' => 'Awareness'])
        ->assertRedirect();

    $campaign = Campaign::query()->where('name', 'Q4 Launch')->firstOrFail();
    $post = Post::factory()->create(['workspace_id' => $client->id, 'campaign_id' => $campaign->id]);

    $this->actingAs($user)
        ->post("/campaigns/{$campaign->id}/archive")
        ->assertRedirect();

    expect($campaign->fresh()->status)->toBe('archived');
    expect($post->fresh()->campaign_id)->toBe($campaign->id);

    $this->actingAs($stranger)
        ->get("/campaigns/{$campaign->id}")
        ->assertForbidden();
});
