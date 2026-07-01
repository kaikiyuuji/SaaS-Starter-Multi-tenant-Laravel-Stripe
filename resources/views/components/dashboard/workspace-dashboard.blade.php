<?php

use App\Actions\Invitations\InviteOrganizationMember;
use App\Actions\Organizations\RemoveOrganizationMember;
use App\Actions\Organizations\SwitchActiveOrganization;
use App\Actions\Organizations\UpdateOrganizationMemberRole;
use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

new class extends Component
{
    public string $inviteEmail = '';

    public string $inviteRole = OrganizationMember::ROLE_MEMBER;

    public ?string $notice = null;

    public function activeOrganization(): ?Organization
    {
        $organizationId = session('active_organization_id');

        if ($organizationId === null) {
            return Auth::user()
                ?->organizations()
                ->orderBy('organizations.id')
                ->first();
        }

        $organization = Organization::query()->find((int) $organizationId);

        if ($organization === null || Auth::user()?->organizations()->whereKey($organization->id)->doesntExist()) {
            session()->forget('active_organization_id');

            return Auth::user()
                ?->organizations()
                ->orderBy('organizations.id')
                ->first();
        }

        return $organization;
    }

    public function organizations()
    {
        return Auth::user()
            ->organizations()
            ->orderBy('organizations.name')
            ->get();
    }

    public function members()
    {
        $organization = $this->activeOrganization();

        if ($organization === null) {
            return collect();
        }

        return $organization
            ->users()
            ->select('users.id', 'users.name', 'users.email')
            ->orderBy('users.name')
            ->get();
    }

    public function pendingInvitations()
    {
        $organization = $this->activeOrganization();

        if ($organization === null) {
            return collect();
        }

        return $organization
            ->invitations()
            ->where('status', OrganizationInvitation::STATUS_PENDING)
            ->orderByDesc('created_at')
            ->get();
    }

    public function switchOrganization(int $organizationId, SwitchActiveOrganization $switchActiveOrganization)
    {
        $organization = Organization::query()->findOrFail($organizationId);

        $switchActiveOrganization->handle(Auth::user(), $organization);

        $this->notice = null;

        return $this->redirect('/dashboard');
    }

    public function invite(InviteOrganizationMember $inviteOrganizationMember): void
    {
        $organization = $this->activeOrganization();

        abort_if($organization === null, 403);

        Gate::authorize('create', [OrganizationInvitation::class, $organization]);

        $throttleKey = sprintf('organization-invite:%s:%s', Auth::id(), $organization->id);

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            throw ValidationException::withMessages([
                'inviteEmail' => 'Muitas tentativas de convite. Tente novamente em alguns segundos.',
            ]);
        }

        $validated = $this->validate([
            'inviteEmail' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('organization_invitations', 'email')
                    ->where('organization_id', $organization->id)
                    ->where('pending_marker', true),
            ],
            'inviteRole' => ['required', Rule::in($this->assignableRoles())],
        ]);

        RateLimiter::hit($throttleKey, 60);

        $inviteOrganizationMember->handle(
            Auth::user(),
            $organization,
            $validated['inviteEmail'],
            $validated['inviteRole'],
        );

        $this->reset('inviteEmail');
        $this->inviteRole = OrganizationMember::ROLE_MEMBER;
        $this->notice = 'Convite criado.';
    }

    public function updateRole(int $userId, string $role, UpdateOrganizationMemberRole $updateMemberRole): void
    {
        $organization = $this->activeOrganization();

        abort_if($organization === null, 403);

        if (! in_array($role, $this->assignableRoles(), true)) {
            throw ValidationException::withMessages([
                'role' => 'O papel selecionado e invalido.',
            ]);
        }

        $updateMemberRole->handle(Auth::user(), $organization, User::query()->findOrFail($userId), $role);

        $this->notice = 'Papel atualizado.';
    }

    public function removeMember(int $userId, RemoveOrganizationMember $removeMember): void
    {
        $organization = $this->activeOrganization();

        abort_if($organization === null, 403);

        try {
            $removeMember->handle(Auth::user(), $organization, User::query()->findOrFail($userId));
            $this->notice = 'Membro removido.';
        } catch (ValidationException $exception) {
            $this->addError('owner', $exception->errors()['owner'][0] ?? $exception->getMessage());
        }
    }

    public function leaveOrganization(RemoveOrganizationMember $removeMember)
    {
        $organization = $this->activeOrganization();

        abort_if($organization === null, 403);

        try {
            $removeMember->leave(Auth::user(), $organization);
        } catch (ValidationException $exception) {
            $this->addError('owner', $exception->errors()['owner'][0] ?? $exception->getMessage());

            return null;
        }

        session()->forget('active_organization_id');

        return $this->redirect('/dashboard');
    }

    public function subscription(): ?object
    {
        $organization = $this->activeOrganization();

        if ($organization === null) {
            return null;
        }

        return DB::table('subscriptions')
            ->where(function ($query) use ($organization): void {
                $query
                    ->where(function ($query) use ($organization): void {
                        $query
                            ->where('billable_type', Organization::class)
                            ->where('billable_id', $organization->id);
                    })
                    ->orWhere('organization_id', $organization->id);
            })
            ->orderByDesc('created_at')
            ->first();
    }

    public function assignableRoles(): array
    {
        return [
            OrganizationMember::ROLE_ADMIN,
            OrganizationMember::ROLE_MEMBER,
            OrganizationMember::ROLE_BILLING,
            OrganizationMember::ROLE_VIEWER,
        ];
    }

    public function roleLabel(string $role): string
    {
        return [
            OrganizationMember::ROLE_OWNER => 'Owner',
            OrganizationMember::ROLE_ADMIN => 'Admin',
            OrganizationMember::ROLE_MEMBER => 'Member',
            OrganizationMember::ROLE_BILLING => 'Billing',
            OrganizationMember::ROLE_VIEWER => 'Viewer',
        ][$role] ?? $role;
    }

    public function planForPrice(?string $price): string
    {
        foreach (config('billing.plans', []) as $plan => $details) {
            if (($details['price'] ?? null) === $price) {
                return ucfirst($plan);
            }
        }

        return 'Free';
    }
};
?>

@php
    $organization = $this->activeOrganization();
    $organizations = $this->organizations();
    $members = $this->members();
    $pendingInvitations = $this->pendingInvitations();
    $subscription = $this->subscription();
    $canManageMembers = $organization && auth()->user()->canInOrganization('members:update', $organization);
    $canRemoveMembers = $organization && auth()->user()->canInOrganization('members:remove', $organization);
    $canInviteMembers = $organization && auth()->user()->canInOrganization('members:invite', $organization);
    $canManageBilling = $organization && auth()->user()->canInOrganization('billing:manage', $organization);
@endphp

<div class="min-h-screen">
    <header class="border-b border-zinc-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <div>
                <p class="text-sm font-semibold text-zinc-950">{{ config('app.name') }}</p>
                <p class="text-sm text-zinc-500">{{ auth()->user()->email }}</p>
            </div>

            <form method="POST" action="/logout">
                @csrf
                <x-ui.button type="submit" variant="ghost">Sair</x-ui.button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        @if ($organization === null)
            <div class="rounded-lg border border-zinc-200 bg-white p-6 shadow-sm">
                <h1 class="text-lg font-semibold text-zinc-950">Nenhuma organizacao</h1>
            </div>
        @else
            <div class="mb-6 flex flex-col gap-4 border-b border-zinc-200 pb-5 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-normal text-zinc-950">{{ $organization->name }}</h1>
                    <p class="mt-1 text-sm text-zinc-500">{{ $organization->slug }}</p>
                </div>

                <div class="w-full md:w-72">
                    <x-ui.label for="organization-switch">Organizacao ativa</x-ui.label>
                    <x-ui.select id="organization-switch" wire:change="switchOrganization($event.target.value)">
                        @foreach ($organizations as $availableOrganization)
                            <option value="{{ $availableOrganization->id }}" @selected((int) $availableOrganization->id === (int) $organization->id)>
                                {{ $availableOrganization->name }}
                            </option>
                        @endforeach
                    </x-ui.select>
                </div>
            </div>

            @if ($notice)
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
                    {{ $notice }}
                </div>
            @endif

            @error('owner')
                <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ $message }}
                </div>
            @enderror

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                <section class="min-w-0 overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3">
                        <h2 class="text-sm font-semibold text-zinc-950">Membros</h2>
                        <x-ui.badge tone="muted">{{ $members->count() }}</x-ui.badge>
                    </div>

                    <div class="divide-y divide-zinc-100 md:hidden">
                        @foreach ($members as $member)
                            <div wire:key="member-card-{{ $member->id }}" class="p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-medium text-zinc-950">{{ $member->name }}</p>
                                        <p class="mt-1 break-all text-sm text-zinc-600">{{ $member->email }}</p>
                                    </div>

                                    @if (! $canManageMembers || $member->pivot->role === 'owner')
                                        <x-ui.badge>{{ $this->roleLabel($member->pivot->role) }}</x-ui.badge>
                                    @endif
                                </div>

                                @if ($canManageMembers && $member->pivot->role !== 'owner')
                                    <div class="mt-3">
                                        <x-ui.label for="role-{{ $member->id }}">Papel</x-ui.label>
                                        <x-ui.select id="role-{{ $member->id }}" wire:change="updateRole({{ $member->id }}, $event.target.value)">
                                            @foreach ($this->assignableRoles() as $role)
                                                <option value="{{ $role }}" @selected($member->pivot->role === $role)>
                                                    {{ $this->roleLabel($role) }}
                                                </option>
                                            @endforeach
                                        </x-ui.select>
                                    </div>
                                @endif

                                @if ($canRemoveMembers && (int) $member->id !== (int) auth()->id())
                                    <x-ui.button variant="danger" class="mt-3" wire:click="removeMember({{ $member->id }})" wire:loading.attr="disabled">
                                        Remover
                                    </x-ui.button>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="hidden max-w-full overflow-x-auto md:block">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-zinc-200 text-xs uppercase text-zinc-500">
                                <tr>
                                    <th class="px-4 py-3 font-medium">Nome</th>
                                    <th class="px-4 py-3 font-medium">Email</th>
                                    <th class="px-4 py-3 font-medium">Papel</th>
                                    <th class="w-24 px-4 py-3 font-medium"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100">
                                @foreach ($members as $member)
                                    <tr wire:key="member-{{ $member->id }}">
                                        <td class="px-4 py-3 font-medium text-zinc-950">{{ $member->name }}</td>
                                        <td class="px-4 py-3 text-zinc-600">{{ $member->email }}</td>
                                        <td class="px-4 py-3">
                                            @if ($canManageMembers && $member->pivot->role !== 'owner')
                                                <x-ui.select wire:change="updateRole({{ $member->id }}, $event.target.value)" class="max-w-36">
                                                    @foreach ($this->assignableRoles() as $role)
                                                        <option value="{{ $role }}" @selected($member->pivot->role === $role)>
                                                            {{ $this->roleLabel($role) }}
                                                        </option>
                                                    @endforeach
                                                </x-ui.select>
                                            @else
                                                <x-ui.badge>{{ $this->roleLabel($member->pivot->role) }}</x-ui.badge>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            @if ($canRemoveMembers && (int) $member->id !== (int) auth()->id())
                                                <x-ui.button variant="danger" wire:click="removeMember({{ $member->id }})" wire:loading.attr="disabled">
                                                    Remover
                                                </x-ui.button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <aside class="space-y-6">
                    @if ($canInviteMembers)
                        <section class="rounded-lg border border-zinc-200 bg-white p-4 shadow-sm">
                            <h2 class="text-sm font-semibold text-zinc-950">Convite</h2>

                            <form wire:submit="invite" class="mt-4 space-y-4">
                                <div>
                                    <x-ui.label for="inviteEmail">Email</x-ui.label>
                                    <x-ui.input id="inviteEmail" type="email" wire:model="inviteEmail" />
                                    <x-ui.error for="inviteEmail" />
                                </div>

                                <div>
                                    <x-ui.label for="inviteRole">Papel</x-ui.label>
                                    <x-ui.select id="inviteRole" wire:model="inviteRole">
                                        @foreach ($this->assignableRoles() as $role)
                                            <option value="{{ $role }}">{{ $this->roleLabel($role) }}</option>
                                        @endforeach
                                    </x-ui.select>
                                    <x-ui.error for="inviteRole" />
                                </div>

                                <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled">
                                    Enviar convite
                                </x-ui.button>
                            </form>
                        </section>
                    @endif

                    <section class="rounded-lg border border-zinc-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-semibold text-zinc-950">Pendentes</h2>
                            <x-ui.badge tone="muted">{{ $pendingInvitations->count() }}</x-ui.badge>
                        </div>

                        <div class="mt-4 space-y-3">
                            @forelse ($pendingInvitations as $invitation)
                                <div class="rounded-md border border-zinc-100 px-3 py-2">
                                    <p class="truncate text-sm font-medium text-zinc-950">{{ $invitation->email }}</p>
                                    <p class="text-xs text-zinc-500">{{ $this->roleLabel($invitation->role) }}</p>
                                </div>
                            @empty
                                <p class="text-sm text-zinc-500">Nenhum convite pendente.</p>
                            @endforelse
                        </div>
                    </section>

                    <section class="rounded-lg border border-zinc-200 bg-white p-4 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-sm font-semibold text-zinc-950">Billing</h2>
                                <p class="mt-1 text-sm text-zinc-500">
                                    {{ $subscription ? $this->planForPrice($subscription->stripe_price) : 'Free' }}
                                </p>
                            </div>
                            <x-ui.badge :tone="$subscription && in_array($subscription->stripe_status, ['active', 'trialing'], true) ? 'success' : 'muted'">
                                {{ $subscription->stripe_status ?? 'free' }}
                            </x-ui.badge>
                        </div>

                        @if ($canManageBilling)
                            <div class="mt-4 grid gap-2">
                                @foreach (['starter', 'pro', 'business'] as $plan)
                                    <form method="POST" action="/organizations/{{ $organization->id }}/billing/checkout">
                                        @csrf
                                        <input type="hidden" name="plan" value="{{ $plan }}">
                                        <x-ui.button type="submit" variant="secondary" class="w-full justify-between">
                                            {{ ucfirst($plan) }}
                                        </x-ui.button>
                                    </form>
                                @endforeach
                            </div>
                        @endif
                    </section>

                    <section class="rounded-lg border border-zinc-200 bg-white p-4 shadow-sm">
                        <h2 class="text-sm font-semibold text-zinc-950">Conta</h2>
                        <div class="mt-4">
                            <x-ui.button variant="danger" wire:click="leaveOrganization" wire:loading.attr="disabled">
                                Sair da organizacao
                            </x-ui.button>
                        </div>
                    </section>
                </aside>
            </div>
        @endif
    </main>
</div>
