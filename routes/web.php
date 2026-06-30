<?php

use App\Http\Controllers\Auth\RegisteredUserController;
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

Route::middleware(['auth', 'tenant'])->group(function (): void {
    Route::post('/organizations/switch', [SwitchActiveOrganizationController::class, 'store']);

    Route::get('/organizations/{organization}/members', [OrganizationMemberController::class, 'index']);
    Route::patch('/organizations/{organization}/members/{user}', [OrganizationMemberController::class, 'update']);
    Route::delete('/organizations/{organization}/members/{user}', [OrganizationMemberController::class, 'destroy']);
    Route::delete('/organizations/{organization}/leave', [OrganizationMemberController::class, 'leave']);
    Route::post('/organizations/{organization}/ownership-transfer', [OrganizationMemberController::class, 'transferOwnership']);
});
