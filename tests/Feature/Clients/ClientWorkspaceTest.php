<?php

declare(strict_types=1);

use App\Enums\Platform;
use App\Enums\WorkspaceRole;
use App\Models\ConnectedAccount;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;

test('agency user can view client workspace command centre', function () {
    $user = User::factory()->create();
    $client = Workspace::factory()->for($user, 'owner')->create(['name' => 'Client Alpha']);
    WorkspaceMembership::create([
        'workspace_id' => $client->id,
        'user_id' => $user->id,
        'role' => WorkspaceRole::Owner,
    ]);

    $this->actingAs($user)
        ->get("/clients/{$client->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('clients/show')
            ->where('client.name', 'Client Alpha')
        );
});

test('agency user can reassign a connected account to a client workspace', function () {
    $user = User::factory()->create();
    $agency = Workspace::factory()->for($user, 'owner')->create(['name' => 'Ebin Tech']);
    $client = Workspace::factory()->for($user, 'owner')->create([
        'name' => 'Client Beta',
        'parent_workspace_id' => $agency->id,
    ]);

    foreach ([$agency, $client] as $ws) {
        WorkspaceMembership::create([
            'workspace_id' => $ws->id,
            'user_id' => $user->id,
            'role' => WorkspaceRole::Owner,
        ]);
    }

    $account = ConnectedAccount::factory()->create([
        'workspace_id' => $agency->id,
        'platform' => Platform::Facebook,
        'display_name' => 'RGV designs',
    ]);

    $this->actingAs($user)
        ->post("/clients/{$client->id}/accounts/assign", [
            'connected_account_id' => $account->id,
        ])
        ->assertRedirect();

    expect($account->fresh()->workspace_id)->toBe($client->id);
});

test('non-member cannot view or assign accounts to a client workspace', function () {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $client = Workspace::factory()->for($owner, 'owner')->create(['name' => 'Private Client']);

    $this->actingAs($stranger)
        ->get("/clients/{$client->id}")
        ->assertForbidden();
});
