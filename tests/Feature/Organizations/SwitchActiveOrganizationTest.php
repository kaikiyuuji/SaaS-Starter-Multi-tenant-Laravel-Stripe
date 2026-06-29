<?php

use App\Models\User;

it('lets a member switch the active organization to another organization they belong to', function () {
    $user = User::factory()->create();
    $firstOrganization = createTestOrganization([
        'name' => 'First Workspace',
        'slug' => 'first-workspace',
    ]);
    $secondOrganization = createTestOrganization([
        'name' => 'Second Workspace',
        'slug' => 'second-workspace',
    ]);

    createTestMembership($user, $firstOrganization, 'owner');
    createTestMembership($user, $secondOrganization, 'admin');

    $response = $this
        ->actingAs($user)
        ->withSession(['active_organization_id' => $firstOrganization->id])
        ->post('/organizations/switch', [
            'organization_id' => $secondOrganization->id,
        ]);

    $response->assertRedirect('/dashboard');
    $response->assertSessionHas('active_organization_id', $secondOrganization->id);
});

it('does not switch the active organization when the user is not a member', function () {
    $user = User::factory()->create();
    $currentOrganization = createTestOrganization([
        'name' => 'Current Workspace',
        'slug' => 'current-workspace',
    ]);
    $otherOrganization = createTestOrganization([
        'name' => 'Other Workspace',
        'slug' => 'other-workspace',
    ]);

    createTestMembership($user, $currentOrganization, 'member');

    $response = $this
        ->actingAs($user)
        ->withSession(['active_organization_id' => $currentOrganization->id])
        ->post('/organizations/switch', [
            'organization_id' => $otherOrganization->id,
        ]);

    $response->assertForbidden();
    $response->assertSessionHas('active_organization_id', $currentOrganization->id);
});
