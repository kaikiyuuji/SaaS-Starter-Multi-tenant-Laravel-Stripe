<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\RegisterUserWithOrganization;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class RegisteredUserController extends Controller
{
    public function store(Request $request, RegisterUserWithOrganization $register): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'organization_name' => ['required', 'string', 'max:255'],
        ]);

        [$user, $organization] = $register->handle($validated);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('active_organization_id', $organization->id);

        return redirect('/dashboard');
    }
}
