<?php

use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\Billing\StripeWebhookController;
use App\Http\Controllers\Invitations\AcceptOrganizationInvitationController;
use App\Http\Controllers\Organizations\OrganizationInvitationController;
use App\Http\Controllers\Organizations\OrganizationMemberController;
use App\Http\Controllers\Organizations\SwitchActiveOrganizationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect(auth()->check() ? '/dashboard' : '/login');
});

Route::view('/login', 'auth.login')
    ->middleware('guest')
    ->name('login');

Route::view('/register', 'auth.register')
    ->middleware('guest');

Route::post('/register', [RegisteredUserController::class, 'store'])
    ->middleware('guest');

Route::post('/logout', function (Request $request) {
    Auth::guard('web')->logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/login');
})->middleware('auth');

Route::view('/dashboard', 'dashboard')
    ->middleware(['auth', 'tenant']);

Route::post('/stripe/webhook', [StripeWebhookController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('cashier.webhook');

Route::middleware(['auth', 'tenant'])->group(function (): void {
    Route::post('/organizations/switch', [SwitchActiveOrganizationController::class, 'store']);

    Route::get('/organizations/{organization}/members', [OrganizationMemberController::class, 'index']);
    Route::patch('/organizations/{organization}/members/{user}', [OrganizationMemberController::class, 'update']);
    Route::delete('/organizations/{organization}/members/{user}', [OrganizationMemberController::class, 'destroy']);
    Route::delete('/organizations/{organization}/leave', [OrganizationMemberController::class, 'leave']);
    Route::post('/organizations/{organization}/ownership-transfer', [OrganizationMemberController::class, 'transferOwnership']);
    Route::post('/organizations/{organization}/invitations', [OrganizationInvitationController::class, 'store'])
        ->middleware('throttle:10,1');
    Route::post('/organizations/{organization}/billing/checkout', [BillingController::class, 'checkout'])
        ->middleware('throttle:10,1');

    Route::post('/invitations/{invitation}/accept', [AcceptOrganizationInvitationController::class, 'store'])
        ->middleware('throttle:10,1');
});
