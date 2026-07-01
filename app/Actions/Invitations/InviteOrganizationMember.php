<?php

namespace App\Actions\Invitations;

use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Models\User;
use App\Notifications\OrganizationInvitationNotification;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class InviteOrganizationMember
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(User $inviter, Organization $organization, string $email, string $role): OrganizationInvitation
    {
        $token = Str::random(64);

        $invitation = OrganizationInvitation::query()->create([
            'organization_id' => $organization->id,
            'email' => Str::lower($email),
            'role' => $role,
            'token_hash' => Hash::make($token),
            'invited_by' => $inviter->id,
            'status' => OrganizationInvitation::STATUS_PENDING,
            'pending_marker' => true,
            'accepted_at' => null,
            'expires_at' => now()->addWeek(),
        ]);

        Notification::route('mail', $invitation->email)
            ->notify(new OrganizationInvitationNotification($invitation, $token));

        $this->audit->log('invitations.created', $organization, $inviter, $invitation, [
            'email' => $invitation->email,
            'role' => $role,
        ]);

        return $invitation;
    }
}
