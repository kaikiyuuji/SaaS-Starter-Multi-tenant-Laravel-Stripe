<?php

use App\Actions\Auth\RegisterUserWithOrganization;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

new class extends Component
{
    public string $name = '';

    public string $email = '';

    public string $organization_name = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function register(RegisterUserWithOrganization $registerUser)
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'organization_name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        [$user, $organization] = $registerUser->handle($validated);

        Auth::login($user);
        request()->session()->regenerate();
        session(['active_organization_id' => $organization->id]);

        return $this->redirect('/dashboard');
    }
};
?>

<div>
    <form wire:submit="register" class="space-y-5">
        <div>
            <x-ui.label for="name">Nome</x-ui.label>
            <x-ui.input id="name" wire:model="name" autocomplete="name" autofocus />
            <x-ui.error for="name" />
        </div>

        <div>
            <x-ui.label for="email">Email</x-ui.label>
            <x-ui.input id="email" type="email" wire:model="email" autocomplete="email" />
            <x-ui.error for="email" />
        </div>

        <div>
            <x-ui.label for="organization_name">Organizacao</x-ui.label>
            <x-ui.input id="organization_name" wire:model="organization_name" autocomplete="organization" />
            <x-ui.error for="organization_name" />
        </div>

        <div>
            <x-ui.label for="password">Senha</x-ui.label>
            <x-ui.input id="password" type="password" wire:model="password" autocomplete="new-password" />
            <x-ui.error for="password" />
        </div>

        <div>
            <x-ui.label for="password_confirmation">Confirmar senha</x-ui.label>
            <x-ui.input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" />
        </div>

        <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled">
            Criar conta
        </x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm text-zinc-600">
        Ja tem conta?
        <a href="/login" class="font-medium text-zinc-950 underline-offset-4 hover:underline">Entrar</a>
    </p>
</div>
