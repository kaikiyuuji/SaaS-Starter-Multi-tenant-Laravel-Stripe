<?php

namespace App\Actions\Invitations;

use App\Actions\Organizations\AddOrganizationMember;
use App\Models\OrganizationInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AcceptOrganizationInvitation
{
    public function __construct(private AddOrganizationMember $addOrganizationMember) {}

    public function handle(User $user, OrganizationInvitation $invitation, string $token): void
    {
        $this->validateInvitation($user, $invitation, $token);

        DB::transaction(function () use ($user, $invitation): void {
            $this->addOrganizationMember->handle($invitation->organization, $user, $invitation->role);

            $invitation->update([
                'status' => OrganizationInvitation::STATUS_ACCEPTED,
                'pending_marker' => null,
                'accepted_at' => now(),
            ]);
        });
    }

    private function validateInvitation(User $user, OrganizationInvitation $invitation, string $token): void
    {
        if (! $invitation->isPending()) {
            $this->invalidToken();
        }

        if ($invitation->expires_at->isPast()) {
            $this->invalidToken();
        }

        if (! Hash::check($token, $invitation->token_hash)) {
            $this->invalidToken();
        }

        if (Str::lower($user->email) !== Str::lower($invitation->email)) {
            $this->invalidToken();
        }
    }

    private function invalidToken(): never
    {
        throw ValidationException::withMessages([
            'token' => 'This invitation is invalid or expired.',
        ]);
    }
}
