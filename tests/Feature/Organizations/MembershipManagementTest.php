<?php

use App\Models\User;

it('lets an admin update a non-owner member role', function () {
    $admin = User::factory()->create();
    $member = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Role Update Workspace',
        'slug' => 'role-update-workspace',
    ]);

    createTestMembership($admin, $organization, 'admin');
    createTestMembership($member, $organization, 'member');

    $response = $this
        ->actingAs($admin)
        ->withSession(['active_organization_id' => $organization->id])
        ->patchJson("/organizations/{$organization->id}/members/{$member->id}", [
            'role' => 'viewer',
        ]);

    $response->assertOk();

    $this->assertDatabaseHas('organization_members', [
        'organization_id' => $organization->id,
        'user_id' => $member->id,
        'role' => 'viewer',
    ]);
});

it('prevents an admin from changing an owner role', function () {
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Owner Protected Workspace',
        'slug' => 'owner-protected-workspace',
    ]);

    createTestMembership($owner, $organization, 'owner');
    createTestMembership($admin, $organization, 'admin');

    $response = $this
        ->actingAs($admin)
        ->withSession(['active_organization_id' => $organization->id])
        ->patchJson("/organizations/{$organization->id}/members/{$owner->id}", [
            'role' => 'member',
        ]);

    $response->assertForbidden();

    $this->assertDatabaseHas('organization_members', [
        'organization_id' => $organization->id,
        'user_id' => $owner->id,
        'role' => 'owner',
    ]);
});

it('lets an owner transfer ownership to another member', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Ownership Transfer Workspace',
        'slug' => 'ownership-transfer-workspace',
    ]);

    createTestMembership($owner, $organization, 'owner');
    createTestMembership($member, $organization, 'member');

    $response = $this
        ->actingAs($owner)
        ->withSession(['active_organization_id' => $organization->id])
        ->postJson("/organizations/{$organization->id}/ownership-transfer", [
            'user_id' => $member->id,
        ]);

    $response->assertNoContent();

    $this->assertDatabaseHas('organization_members', [
        'organization_id' => $organization->id,
        'user_id' => $member->id,
        'role' => 'owner',
    ]);

    $this->assertDatabaseHas('organization_members', [
        'organization_id' => $organization->id,
        'user_id' => $owner->id,
        'role' => 'admin',
    ]);
});
