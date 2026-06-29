<?php

use App\Models\User;

it('prevents the last owner from removing themselves from the organization', function () {
    $owner = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Last Owner Workspace',
        'slug' => 'last-owner-workspace',
    ]);

    createTestMembership($owner, $organization, 'owner');

    $response = $this
        ->actingAs($owner)
        ->deleteJson("/organizations/{$organization->id}/members/{$owner->id}");

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('owner');

    $this->assertDatabaseHas('organization_members', [
        'organization_id' => $organization->id,
        'user_id' => $owner->id,
        'role' => 'owner',
    ]);
});

it('prevents the last owner from leaving the organization', function () {
    $owner = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Leave Last Owner Workspace',
        'slug' => 'leave-last-owner-workspace',
    ]);

    createTestMembership($owner, $organization, 'owner');

    $response = $this
        ->actingAs($owner)
        ->deleteJson("/organizations/{$organization->id}/leave");

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('owner');

    $this->assertDatabaseHas('organization_members', [
        'organization_id' => $organization->id,
        'user_id' => $owner->id,
        'role' => 'owner',
    ]);
});
