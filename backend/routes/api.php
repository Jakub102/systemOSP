<?php

use App\Http\Controllers\Api\Admin\AccountController as AdminAccountController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\Auth\UserController;
use App\Http\Controllers\Api\Device\DeviceTokenController;
use App\Http\Controllers\Api\Incident\AlarmController;
use App\Http\Controllers\Api\Incident\CloseIncidentController;
use App\Http\Controllers\Api\Invitation\CancellationController as CancelInvitationController;
use App\Http\Controllers\Api\Invitation\StoreController as StoreInvitationController;
use App\Http\Controllers\Api\Invitation\VerifyController as VerifyInvitationController;
use App\Http\Controllers\Api\Tracker\TrackerController;
use Illuminate\Support\Facades\Route;

// -----------------------------------------------------------------------------
// 1. Trasy publiczne (logowanie, rejestracja, weryfikacja zaproszenia)
// -----------------------------------------------------------------------------
Route::post('/login', LoginController::class)->middleware('throttle:login');
Route::post('/register', RegisterController::class)->middleware('throttle:5,1');
Route::get('/invitations/verify/{token}', VerifyInvitationController::class)
    ->middleware('throttle:invitations-verify');

// -----------------------------------------------------------------------------
// 2. Zalogowany aktywny strażak (profil, gotowość, token FCM, odpowiedzi na alarm)
// -----------------------------------------------------------------------------
Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function () {
    Route::post('/logout', LogoutController::class);
    Route::post('/auth/refresh', [UserController::class, 'refresh']);
    Route::get('/me', [UserController::class, 'me']);
    Route::patch('/me/readiness', [UserController::class, 'updateReadiness']);

    Route::post('/devices/register', [DeviceTokenController::class, 'register']);
    Route::delete('/devices/unregister', [DeviceTokenController::class, 'unregister']);

    Route::get('/incidents/my', [TrackerController::class, 'myIncidents']);
    Route::post('/incidents/{incident}/respond', [TrackerController::class, 'respond']);
    Route::patch('/incidents/{incident}/respond', [TrackerController::class, 'respond']);
});

// -----------------------------------------------------------------------------
// 3. Tracking GPS w trakcie dojazdu do remizy (wyższy limit zapytań: 120/min)
// -----------------------------------------------------------------------------
Route::middleware(['auth:sanctum', 'active', 'throttle:tracking'])->group(function () {
    Route::post('/incidents/{incident}/track', [TrackerController::class, 'update']);
    Route::post('/incidents/{incident}/location', [TrackerController::class, 'update']);
    Route::patch('/incidents/{incident}/location', [TrackerController::class, 'update']);
});

// -----------------------------------------------------------------------------
// 4. Zarząd OSP — zaproszenia oraz zarządzanie kontami strażaków
// -----------------------------------------------------------------------------
Route::middleware([
    'auth:sanctum',
    'active',
    'throttle:5,1',
    'role:admin,president,vicepresident,chief,chiefassistent,quartermaster,treasurer',
])->group(function () {
    Route::post('/invitations', StoreInvitationController::class);
    Route::delete('/invitations/{invitation}', CancelInvitationController::class);
});

Route::middleware([
    'auth:sanctum',
    'active',
    'throttle:api',
    'role:admin,president,vicepresident,chief,chiefassistent,quartermaster,treasurer',
])->prefix('admin')->group(function () {
    Route::get('/users', [AdminAccountController::class, 'index']);
    Route::get('/users/{user}', [AdminAccountController::class, 'show']);
    Route::patch('/users/{user}', [AdminAccountController::class, 'update']);
    Route::patch('/users/{user}/block', [AdminAccountController::class, 'block']);
    Route::patch('/users/{user}/unblock', [AdminAccountController::class, 'unblock']);
});

// -----------------------------------------------------------------------------
// 5. Urządzenie systemowe w remizie (wywoływanie alarmów i podgląd mapy dojazdu)
// -----------------------------------------------------------------------------
Route::middleware([
    'auth:sanctum',
    'active',
    'role:system',
])->group(function () {
    Route::post('/incident/new', AlarmController::class)->middleware('throttle:5,1');
    Route::get('/incidents/{incident}/location', [TrackerController::class, 'show'])
        ->middleware('throttle:system-polling');
});

// -----------------------------------------------------------------------------
// 6. Zamykanie aktywnego zdarzenia (system lub kadra dowódcza/zarząd)
// -----------------------------------------------------------------------------
Route::middleware([
    'auth:sanctum',
    'active',
    'throttle:api',
    'role:system,admin,chief,chiefassistent,captain,president',
])->group(function () {
    Route::patch('/incidents/{incident}/close', CloseIncidentController::class);
});
