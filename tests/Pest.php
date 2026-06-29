<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function createTestOrganization(array $attributes = []): object
{
    $now = now();
    $name = $attributes['name'] ?? 'Acme Inc';

    $id = DB::table('organizations')->insertGetId(array_merge([
        'name' => $name,
        'slug' => $attributes['slug'] ?? Str::slug($name).'-'.Str::lower(Str::random(6)),
        'stripe_id' => null,
        'pm_type' => null,
        'pm_last_four' => null,
        'trial_ends_at' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ], $attributes));

    return App\Models\Organization::query()->findOrFail($id);
}

function createTestMembership(User $user, object $organization, string $role = 'member'): object
{
    $now = now();

    $id = DB::table('organization_members')->insertGetId([
        'organization_id' => $organization->id,
        'user_id' => $user->id,
        'role' => $role,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    return DB::table('organization_members')->where('id', $id)->first();
}

function createTestInvitation(object $organization, User $inviter, array $attributes = []): object
{
    $now = now();
    $token = $attributes['token'] ?? Str::random(48);

    $attributesForInsert = $attributes;
    unset($attributesForInsert['token']);

    $id = DB::table('organization_invitations')->insertGetId(array_merge([
        'organization_id' => $organization->id,
        'email' => 'invitee@example.com',
        'role' => 'member',
        'token_hash' => Hash::make($token),
        'invited_by' => $inviter->id,
        'accepted_at' => null,
        'expires_at' => now()->addWeek(),
        'created_at' => $now,
        'updated_at' => $now,
    ], $attributesForInsert));

    $invitation = DB::table('organization_invitations')->where('id', $id)->first();
    $invitation->plain_token = $token;

    return $invitation;
}

function createTestSubscription(object $organization, array $attributes = []): object
{
    $now = now();

    $id = DB::table('subscriptions')->insertGetId(array_merge([
        'billable_type' => App\Models\Organization::class,
        'billable_id' => $organization->id,
        'type' => 'default',
        'stripe_id' => 'sub_'.Str::lower(Str::random(12)),
        'stripe_status' => 'active',
        'stripe_price' => 'price_starter_monthly',
        'quantity' => 1,
        'trial_ends_at' => null,
        'ends_at' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ], $attributes));

    return DB::table('subscriptions')->where('id', $id)->first();
}

function stripeWebhookContent(array $payload, string $secret = 'whsec_test', ?int $timestamp = null): array
{
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    $timestamp ??= time();
    $signature = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

    return [
        $body,
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => 't='.$timestamp.',v1='.$signature,
        ],
    ];
}
