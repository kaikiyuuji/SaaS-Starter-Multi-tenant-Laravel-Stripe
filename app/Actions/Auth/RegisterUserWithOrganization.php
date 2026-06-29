<?php

namespace App\Actions\Auth;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegisterUserWithOrganization
{
    /**
     * @param  array{name: string, email: string, password: string, organization_name: string}  $data
     * @return array{0: User, 1: Organization}
     */
    public function handle(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $organization = Organization::query()->create([
                'name' => $data['organization_name'],
                'slug' => $this->uniqueSlug($data['organization_name']),
            ]);

            OrganizationMember::query()->create([
                'organization_id' => $organization->id,
                'user_id' => $user->id,
                'role' => OrganizationMember::ROLE_OWNER,
            ]);

            return [$user, $organization];
        });
    }

    private function uniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name) ?: Str::lower(Str::random(8));
        $slug = $baseSlug;
        $counter = 2;

        while (Organization::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
