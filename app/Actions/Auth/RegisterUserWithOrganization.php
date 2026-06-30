<?php

namespace App\Actions\Auth;

use App\Actions\Organizations\AddOrganizationMember;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegisterUserWithOrganization
{
    public function __construct(private AddOrganizationMember $addOrganizationMember) {}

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

            $this->addOrganizationMember->handle($organization, $user, OrganizationMember::ROLE_OWNER);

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
