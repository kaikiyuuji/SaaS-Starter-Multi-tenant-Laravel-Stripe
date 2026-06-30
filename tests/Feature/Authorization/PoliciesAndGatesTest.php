<?php

use App\Models\OrganizationInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

it('authorizes organization updates through the organization policy', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Policy Workspace',
        'slug' => 'policy-workspace',
    ]);

    createTestMembership($owner, $organization, 'owner');
    createTestMembership($member, $organization, 'member');

    expect($owner->can('update', $organization))->toBeTrue()
        ->and($member->can('update', $organization))->toBeFalse();
});

it('authorizes invite actions through the invitation policy', function () {
    $admin = User::factory()->create();
    $member = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Invitation Policy Workspace',
        'slug' => 'invitation-policy-workspace',
    ]);

    createTestMembership($admin, $organization, 'admin');
    createTestMembership($member, $organization, 'member');

    expect($admin->can('create', [OrganizationInvitation::class, $organization]))->toBeTrue()
        ->and($member->can('create', [OrganizationInvitation::class, $organization]))->toBeFalse();
});

it('maps permission names to gates scoped by organization', function () {
    $owner = User::factory()->create();
    $billing = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Gate Workspace',
        'slug' => 'gate-workspace',
    ]);

    createTestMembership($owner, $organization, 'owner');
    createTestMembership($billing, $organization, 'billing');

    expect(Gate::forUser($owner)->allows('members:invite', $organization))->toBeTrue()
        ->and(Gate::forUser($billing)->allows('billing:manage', $organization))->toBeTrue()
        ->and(Gate::forUser($billing)->allows('members:invite', $organization))->toBeFalse();
});
