<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('allows an owner to invite a member and stores only a token hash', function () {
    $owner = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Invite Workspace',
        'slug' => 'invite-workspace',
    ]);

    createTestMembership($owner, $organization, 'owner');

    $response = $this
        ->actingAs($owner)
        ->withSession(['active_organization_id' => $organization->id])
        ->post("/organizations/{$organization->id}/invitations", [
            'email' => 'new.member@example.com',
            'role' => 'member',
        ]);

    $response->assertRedirect("/organizations/{$organization->id}/members");

    $this->assertDatabaseHas('organization_invitations', [
        'organization_id' => $organization->id,
        'email' => 'new.member@example.com',
        'role' => 'member',
        'invited_by' => $owner->id,
        'accepted_at' => null,
    ]);

    $invitation = DB::table('organization_invitations')
        ->where('organization_id', $organization->id)
        ->where('email', 'new.member@example.com')
        ->first();

    expect($invitation)->not->toBeNull();
    expect($invitation->token_hash)->not->toBeNull();
    expect(strlen($invitation->token_hash))->toBeGreaterThanOrEqual(60);
    expect($invitation->token_hash)->not->toContain('new.member@example.com');
    expect(Schema::hasColumn('organization_invitations', 'token'))->toBeFalse();
});

it('rejects an expired invitation without creating membership', function () {
    $owner = User::factory()->create();
    $invitee = User::factory()->create([
        'email' => 'expired.invitee@example.com',
    ]);
    $organization = createTestOrganization([
        'name' => 'Expired Invite Workspace',
        'slug' => 'expired-invite-workspace',
    ]);
    $token = 'expired-token-for-test';

    createTestMembership($owner, $organization, 'owner');

    $invitation = createTestInvitation($organization, $owner, [
        'email' => $invitee->email,
        'token' => $token,
        'expires_at' => now()->subMinute(),
    ]);

    $response = $this
        ->actingAs($invitee)
        ->post("/invitations/{$invitation->id}/accept", [
            'token' => $token,
        ]);

    $response->assertSessionHasErrors('token');

    $this->assertDatabaseMissing('organization_members', [
        'organization_id' => $organization->id,
        'user_id' => $invitee->id,
    ]);

    $this->assertDatabaseHas('organization_invitations', [
        'id' => $invitation->id,
        'accepted_at' => null,
    ]);
});

it('prevents a member without invite permission from inviting people', function () {
    $member = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Member Invite Workspace',
        'slug' => 'member-invite-workspace',
    ]);

    createTestMembership($member, $organization, 'member');

    $response = $this
        ->actingAs($member)
        ->withSession(['active_organization_id' => $organization->id])
        ->post("/organizations/{$organization->id}/invitations", [
            'email' => 'blocked@example.com',
            'role' => 'member',
        ]);

    $response->assertForbidden();

    $this->assertDatabaseMissing('organization_invitations', [
        'organization_id' => $organization->id,
        'email' => 'blocked@example.com',
    ]);
});

it('keeps one pending invitation per organization and email', function () {
    $owner = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Unique Invite Workspace',
        'slug' => 'unique-invite-workspace',
    ]);

    createTestMembership($owner, $organization, 'owner');
    createTestInvitation($organization, $owner, [
        'email' => 'pending@example.com',
    ]);

    $response = $this
        ->actingAs($owner)
        ->withSession(['active_organization_id' => $organization->id])
        ->post("/organizations/{$organization->id}/invitations", [
            'email' => 'pending@example.com',
            'role' => 'member',
        ]);

    $response->assertSessionHasErrors('email');

    expect(DB::table('organization_invitations')
        ->where('organization_id', $organization->id)
        ->where('email', 'pending@example.com')
        ->whereNull('accepted_at')
        ->count())->toBe(1);
});
