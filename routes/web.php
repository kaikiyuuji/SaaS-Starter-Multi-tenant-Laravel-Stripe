<?php

use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\Billing\StripeWebhookController;
use App\Http\Controllers\Invitations\AcceptOrganizationInvitationController;
use App\Http\Controllers\Organizations\OrganizationInvitationController;
use App\Http\Controllers\Organizations\OrganizationMemberController;
use App\Http\Controllers\Organizations\SwitchActiveOrganizationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/register', [RegisteredUserController::class, 'store'])
    ->middleware('guest');

Route::get('/dashboard', fn () => response('Dashboard'))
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
