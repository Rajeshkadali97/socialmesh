<?php

declare(strict_types=1);

use App\Enums\WorkspaceRole;
use App\Models\Campaign;
use App\Models\ClientProfile;
use App\Models\Post;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;

test('onboarding a client creates a child workspace and client profile under the agency workspace', function () {
    $user = User::factory()->create();
    $agency = Workspace::factory()->for($user, 'owner')->create(['name' => 'Ebin Tech']);
    WorkspaceMembership::create([
        'workspace_id' => $agency->id,
        'user_id' => $user->id,
        'role' => WorkspaceRole::Owner,
    ]);
    $user->forceFill(['current_workspace_id' => $agency->id])->save();

    $response = $this->actingAs($user)->post('/clients', [
        'name' => 'Acme Bakery',
        'industry' => 'Food & Beverage',
        'website' => 'https://acmebakery.example',
        'primary_contact_name' => 'Jane Doe',
        'primary_contact_email' => 'jane@acmebakery.example',
        'brand_tone' => 'Warm and friendly',
    ]);

    $response->assertRedirect('/clients');

    $client = Workspace::query()->where('name', 'Acme Bakery')->firstOrFail();
    expect($client->parent_workspace_id)->toBe($agency->id);
    expect($client->clientProfile)->toBeInstanceOf(ClientProfile::class);
    expect($client->clientProfile->industry)->toBe('Food & Beverage');
    expect($client->clientProfile->status)->toBe('active');
});

test('campaigns belong to a client workspace and posts can optionally link to a campaign', function () {
    $user = User::factory()->create();
    $client = Workspace::factory()->for($user, 'owner')->create(['name' => 'Client A']);

    $campaign = Campaign::create([
        'workspace_id' => $client->id,
        'name' => 'Summer Launch',
        'status' => 'active',
    ]);

    $post = Post::factory()->create([
        'workspace_id' => $client->id,
        'campaign_id' => $campaign->id,
    ]);

    expect($post->campaignRecord->id)->toBe($campaign->id);
    expect($client->campaigns)->toHaveCount(1);
});
