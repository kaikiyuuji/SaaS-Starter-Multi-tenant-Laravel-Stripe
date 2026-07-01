<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

it('renders the guest auth screens', function (): void {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Entrar')
        ->assertSee('Criar conta');

    $this->get('/register')
        ->assertOk()
        ->assertSee('Criar conta')
        ->assertSee('Organizacao');
});

it('renders the authenticated workspace dashboard', function (): void {
    $user = User::factory()->create();
    $organization = createTestOrganization(['name' => 'Acme Minimal']);

    createTestMembership($user, $organization, 'owner');

    $this
        ->actingAs($user)
        ->withSession(['active_organization_id' => $organization->id])
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Acme Minimal')
        ->assertSee('Membros')
        ->assertSee($user->email);
});

it('rate limits failed Livewire login attempts', function (): void {
    User::factory()->create([
        'email' => 'limited@example.com',
        'password' => 'correct-password',
    ]);

    RateLimiter::clear('limited@example.com|127.0.0.1');

    $component = Livewire::test('auth.login-form')
        ->set('email', 'limited@example.com')
        ->set('password', 'wrong-password');

    foreach (range(1, 5) as $_) {
        $component
            ->call('login')
            ->assertHasErrors(['email']);
    }

    $component
        ->call('login')
        ->assertHasErrors(['email']);

    expect(RateLimiter::tooManyAttempts('limited@example.com|127.0.0.1', 5))->toBeTrue();
});

it('rate limits Livewire organization invitations', function (): void {
    $owner = User::factory()->create();
    $organization = createTestOrganization(['name' => 'Invite Limit Workspace']);

    createTestMembership($owner, $organization, 'owner');

    RateLimiter::clear("organization-invite:{$owner->id}:{$organization->id}");
    session(['active_organization_id' => $organization->id]);

    $component = Livewire::actingAs($owner)
        ->test('dashboard.workspace-dashboard');

    foreach (range(1, 10) as $attempt) {
        $component
            ->set('inviteEmail', "invite{$attempt}@example.com")
            ->set('inviteRole', 'member')
            ->call('invite');
    }

    $component
        ->set('inviteEmail', 'invite11@example.com')
        ->set('inviteRole', 'member')
        ->call('invite')
        ->assertHasErrors(['inviteEmail']);

    $this->assertDatabaseMissing('organization_invitations', [
        'organization_id' => $organization->id,
        'email' => 'invite11@example.com',
    ]);
});

it('rejects invalid roles sent through the Livewire dashboard', function (): void {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $organization = createTestOrganization(['name' => 'Invalid Role Workspace']);

    createTestMembership($owner, $organization, 'owner');
    createTestMembership($member, $organization, 'member');

    session(['active_organization_id' => $organization->id]);

    Livewire::actingAs($owner)
        ->test('dashboard.workspace-dashboard')
        ->call('updateRole', $member->id, 'super-admin')
        ->assertHasErrors(['role']);

    $this->assertDatabaseHas('organization_members', [
        'organization_id' => $organization->id,
        'user_id' => $member->id,
        'role' => 'member',
    ]);
});
