<?php

use App\Models\User;

it('creates a default organization and owner membership when a user registers', function () {
    $response = $this->post('/register', [
        'name' => 'Rita Founder',
        'email' => 'founder@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'organization_name' => 'Acme Inc',
    ]);

    $response->assertRedirect('/dashboard');

    $user = User::query()->where('email', 'founder@example.com')->first();

    expect($user)->not->toBeNull();
    $this->assertAuthenticatedAs($user);

    $organization = App\Models\Organization::query()
        ->where('slug', 'acme-inc')
        ->first();

    expect($organization)->not->toBeNull();

    $this->assertDatabaseHas('organizations', [
        'id' => $organization->id,
        'name' => 'Acme Inc',
        'slug' => 'acme-inc',
    ]);

    $this->assertDatabaseHas('organization_members', [
        'organization_id' => $organization->id,
        'user_id' => $user->id,
        'role' => 'owner',
    ]);

    $response->assertSessionHas('active_organization_id', $organization->id);
});
