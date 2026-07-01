<?php

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

new class extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login()
    {
        $validated = $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($validated['email']).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Muitas tentativas. Tente novamente em alguns segundos.',
            ]);
        }

        if (! Auth::attempt($validated, $this->remember)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'As credenciais informadas nao conferem.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        request()->session()->regenerate();

        if (! session()->has('active_organization_id')) {
            $organization = Auth::user()
                ->organizations()
                ->orderBy('organizations.id')
                ->first();

            if ($organization !== null) {
                session(['active_organization_id' => $organization->id]);
            }
        }

        return $this->redirect('/dashboard');
    }
};
?>

<div>
    <form wire:submit="login" class="space-y-5">
        <div>
            <x-ui.label for="email">Email</x-ui.label>
            <x-ui.input id="email" type="email" wire:model="email" autocomplete="email" autofocus />
            <x-ui.error for="email" />
        </div>

        <div>
            <x-ui.label for="password">Senha</x-ui.label>
            <x-ui.input id="password" type="password" wire:model="password" autocomplete="current-password" />
            <x-ui.error for="password" />
        </div>

        <label class="flex items-center gap-2 text-sm text-zinc-600">
            <input type="checkbox" wire:model="remember" class="h-4 w-4 rounded border-zinc-300 text-zinc-950 focus:ring-zinc-300">
            Manter conectado
        </label>

        <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled">
            Entrar
        </x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm text-zinc-600">
        Ainda nao tem conta?
        <a href="/register" class="font-medium text-zinc-950 underline-offset-4 hover:underline">Criar conta</a>
    </p>
</div>
