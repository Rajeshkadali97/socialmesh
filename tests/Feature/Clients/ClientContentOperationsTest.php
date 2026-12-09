<?php

declare(strict_types=1);

use App\Enums\Platform;
use App\Enums\PostStatus;
use App\Enums\PostTargetStatus;
use App\Enums\WorkspaceRole;
use App\Jobs\PublishPostTarget;
use App\Models\Campaign;
use App\Models\ConnectedAccount;
use App\Models\Post;
use App\Models\PostTarget;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;

test('composer inside a client workspace only exposes that client accounts and campaigns', function () {
    $user = User::factory()->create();
    $clientA = Workspace::factory()->for($user, 'owner')->create(['name' => 'Client A']);
    $clientB = Workspace::factory()->for($user, 'owner')->create(['name' => 'Client B']);

    foreach ([$clientA, $clientB] as $ws) {
        WorkspaceMembership::create([
            'workspace_id' => $ws->id,
            'user_id' => $user->id,
            'role' => WorkspaceRole::Owner,
        ]);
    }

    $user->forceFill(['current_workspace_id' => $clientA->id])->save();

    $accountA = ConnectedAccount::factory()->create([
        'workspace_id' => $clientA->id,
        'platform' => Platform::LinkedIn,
        'display_name' => 'Client A LinkedIn',
    ]);
    ConnectedAccount::factory()->create([
        'workspace_id' => $clientB->id,
        'platform' => Platform::LinkedIn,
        'display_name' => 'Client B LinkedIn',
    ]);

    $campaignA = Campaign::create(['workspace_id' => $clientA->id, 'name' => 'Campaign A']);
    Campaign::create(['workspace_id' => $clientB->id, 'name' => 'Campaign B']);

    $post = Post::factory()->create([
        'workspace_id' => $clientA->id,
        'author_id' => $user->id,
        'status' => PostStatus::Draft,
    ]);

    $this->actingAs($user)
        ->get("/posts/{$post->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('compose/index')
            ->where('client.name', 'Client A')
            ->has('accounts', 1)
            ->where('accounts.0.id', $accountA->id)
            ->has('campaigns', 1)
            ->where('campaigns.0.id', $campaignA->id)
        );
});

test('publish job blocks cross-client account mismatch', function () {
    $user = User::factory()->create();
    $clientA = Workspace::factory()->for($user, 'owner')->create(['name' => 'Client A']);
    $clientB = Workspace::factory()->for($user, 'owner')->create(['name' => 'Client B']);

    $accountB = ConnectedAccount::factory()->create([
        'workspace_id' => $clientB->id,
        'platform' => Platform::LinkedIn,
    ]);

    $postA = Post::factory()->create([
        'workspace_id' => $clientA->id,
        'author_id' => $user->id,
        'status' => PostStatus::Scheduled,
    ]);

    $target = PostTarget::factory()->create([
        'post_id' => $postA->id,
        'connected_account_id' => $accountB->id,
        'platform' => Platform::LinkedIn,
        'status' => PostTargetStatus::Pending,
    ]);

    app()->call([new PublishPostTarget($target), 'handle']);

    expect($target->fresh()->status)->toBe(PostTargetStatus::Failed);
    expect($target->fresh()->error_message)->toContain('does not belong to this client workspace');
});

test('post update rejects campaign_id belonging to another client workspace', function () {
    $user = User::factory()->create();
    $clientA = Workspace::factory()->for($user, 'owner')->create(['name' => 'Client A']);
    $clientB = Workspace::factory()->for($user, 'owner')->create(['name' => 'Client B']);

    foreach ([$clientA, $clientB] as $ws) {
        WorkspaceMembership::create([
            'workspace_id' => $ws->id,
            'user_id' => $user->id,
            'role' => WorkspaceRole::Owner,
        ]);
    }
    $user->forceFill(['current_workspace_id' => $clientA->id])->save();

    $campaignB = Campaign::create(['workspace_id' => $clientB->id, 'name' => 'Client B Campaign']);
    $postA = Post::factory()->create([
        'workspace_id' => $clientA->id,
        'author_id' => $user->id,
        'status' => PostStatus::Draft,
    ]);

    $this->actingAs($user)
        ->putJson("/posts/{$postA->id}", [
            'campaign_id' => $campaignB->id,
            'segments' => ['Hello'],
            'destination' => ['kind' => 'none'],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['campaign_id']);
});

test('post update rejects connected_account_id belonging to another client workspace', function () {
    $user = User::factory()->create();
    $clientA = Workspace::factory()->for($user, 'owner')->create(['name' => 'Client A']);
    $clientB = Workspace::factory()->for($user, 'owner')->create(['name' => 'Client B']);

    foreach ([$clientA, $clientB] as $ws) {
        WorkspaceMembership::create([
            'workspace_id' => $ws->id,
            'user_id' => $user->id,
            'role' => WorkspaceRole::Owner,
        ]);
    }
    $user->forceFill(['current_workspace_id' => $clientA->id])->save();

    $accountB = ConnectedAccount::factory()->create([
        'workspace_id' => $clientB->id,
        'platform' => Platform::LinkedIn,
    ]);
    $postA = Post::factory()->create([
        'workspace_id' => $clientA->id,
        'author_id' => $user->id,
        'status' => PostStatus::Draft,
    ]);

    $this->actingAs($user)
        ->putJson("/posts/{$postA->id}", [
            'segments' => ['Hello'],
            'destination' => ['kind' => 'accounts', 'ids' => [$accountB->id]],
            'targets' => [['connected_account_id' => $accountB->id]],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['destination.ids.0', 'targets.0.connected_account_id']);
});

test('post update persists same-workspace campaign_id and exposes it in post view', function () {
    $user = User::factory()->create();
    $client = Workspace::factory()->for($user, 'owner')->create(['name' => 'Client A']);
    WorkspaceMembership::create([
        'workspace_id' => $client->id,
        'user_id' => $user->id,
        'role' => WorkspaceRole::Owner,
    ]);
    $user->forceFill(['current_workspace_id' => $client->id])->save();

    $campaign = Campaign::create([
        'workspace_id' => $client->id,
        'name' => 'Q4 Launch',
        'status' => 'active',
    ]);

    $post = Post::factory()->create([
        'workspace_id' => $client->id,
        'author_id' => $user->id,
        'status' => PostStatus::Draft,
    ]);

    $this->actingAs($user)
        ->putJson("/posts/{$post->id}", [
            'campaign_id' => $campaign->id,
            'campaign' => $campaign->name,
            'segments' => ['Campaign launch post'],
            'destination' => ['kind' => 'none'],
        ])
        ->assertOk()
        ->assertJsonPath('post.campaign_id', $campaign->id)
        ->assertJsonPath('post.campaign', 'Q4 Launch');

    expect($post->fresh()->campaign_id)->toBe($campaign->id);
});
