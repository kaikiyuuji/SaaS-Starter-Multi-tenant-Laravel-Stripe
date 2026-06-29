<?php

use App\Models\User;

it('prevents a member from accessing another organization member list', function () {
    $member = User::factory()->create();
    $otherOwner = User::factory()->create([
        'email' => 'private-owner@example.com',
    ]);

    $memberOrganization = createTestOrganization([
        'name' => 'Member Workspace',
        'slug' => 'member-workspace',
    ]);
    $otherOrganization = createTestOrganization([
        'name' => 'Private Workspace',
        'slug' => 'private-workspace',
    ]);

    createTestMembership($member, $memberOrganization, 'member');
    createTestMembership($otherOwner, $otherOrganization, 'owner');

    $response = $this
        ->actingAs($member)
        ->withSession(['active_organization_id' => $memberOrganization->id])
        ->get("/organizations/{$otherOrganization->id}/members");

    $response->assertForbidden();
    $response->assertDontSee('private-owner@example.com');
});
