<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Api\GameApiController;
use App\Http\Controllers\GameFlowController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\PizzaSelectionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ResultController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public game flow
|--------------------------------------------------------------------------
| landing -> register -> choose -> prepare -> play -> receipt -> bake -> result
*/

Route::get('/', LandingController::class)->name('landing');

Route::get('/register', [RegistrationController::class, 'create'])->name('register');
Route::post('/register', [RegistrationController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('register.store');

Route::get('/choose', [PizzaSelectionController::class, 'index'])->name('choose');
Route::post('/choose', [PizzaSelectionController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('choose.store');

Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard');
Route::get('/leaderboard/data', [LeaderboardController::class, 'data'])
    ->middleware('throttle:60,1')
    ->name('leaderboard.data');

// Public, shareable result (QR target) — unguessable UUID, no personal data.
Route::get('/share/{session}', [ResultController::class, 'share'])->name('share');

// Idle timeout / "New player": clear this browser's player, back to landing.
Route::get('/kiosk/reset', [KioskController::class, 'reset'])->name('kiosk.reset');

Route::middleware('game.owner')->group(function () {
    Route::get('/prepare/{session}', [GameFlowController::class, 'prepare'])->name('prepare');
    Route::get('/play/{session}', [GameFlowController::class, 'play'])->name('play');
    Route::get('/game-over/{session}', [GameFlowController::class, 'over'])->name('game-over');
    Route::get('/receipt/{session}', [GameFlowController::class, 'receipt'])->name('receipt');
    Route::post('/bake/{session}', [GameFlowController::class, 'startBake'])->name('bake.start');
    Route::get('/bake/{session}', [GameFlowController::class, 'bake'])->name('bake');
    Route::get('/result/{session}', [ResultController::class, 'show'])->name('result');
    Route::post('/play-again/{session}', [ResultController::class, 'playAgain'])
        ->middleware('throttle:20,1')
        ->name('play-again');

    // Game API (session cookie + CSRF via axios' X-XSRF-TOKEN header).
    Route::prefix('api/game/{session}')
        ->middleware('throttle:game-api')
        ->name('api.game.')
        ->group(function () {
            Route::post('/start', [GameApiController::class, 'start'])->name('start');
            Route::post('/finish', [GameApiController::class, 'finish'])->name('finish');
        });
});

/*
|--------------------------------------------------------------------------
| Admin (/admin) — Breeze auth, admins only
|--------------------------------------------------------------------------
| Breeze's routes are mounted under /admin so the public /register URL is
| free for player registration. Public admin sign-up is disabled.
*/

Route::prefix('admin')->group(function () {
    require __DIR__.'/auth.php';

    Route::middleware(['auth', 'admin'])->group(function () {
        // Named "dashboard" because Breeze redirects there after login.
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::name('admin.')->group(function () {
            Route::resource('pizzas', Admin\PizzaController::class)->except('show');
            Route::resource('ingredients', Admin\IngredientController::class)->except('show');

            Route::get('players/export', [Admin\PlayerController::class, 'export'])->name('players.export');
            Route::resource('players', Admin\PlayerController::class)->only(['index', 'show', 'destroy']);

            Route::get('sessions/export', [Admin\SessionController::class, 'export'])->name('sessions.export');
            Route::get('sessions', [Admin\SessionController::class, 'index'])->name('sessions.index');
            Route::get('sessions/{session}', [Admin\SessionController::class, 'show'])->name('sessions.show');
            Route::patch('sessions/{session}/leaderboard', [Admin\SessionController::class, 'toggleLeaderboard'])->name('sessions.leaderboard');

            Route::get('leaderboard', [Admin\LeaderboardController::class, 'index'])->name('leaderboard.index');
            Route::post('leaderboard/reset-today', [Admin\LeaderboardController::class, 'resetToday'])->name('leaderboard.reset');
            Route::post('leaderboard/restore-today', [Admin\LeaderboardController::class, 'restoreToday'])->name('leaderboard.restore');

            Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
            Route::put('settings/round-time', [Admin\SettingController::class, 'roundTime'])->name('settings.round-time');
            Route::post('settings/reset', [Admin\SettingController::class, 'reset'])->name('settings.reset');

            Route::get('vouchers', [Admin\VoucherController::class, 'index'])->name('vouchers.index');
            Route::get('vouchers/export', [Admin\VoucherController::class, 'export'])->name('vouchers.export');
            Route::post('vouchers/generate', [Admin\VoucherController::class, 'generate'])->name('vouchers.generate');
            Route::post('vouchers/import', [Admin\VoucherController::class, 'import'])->name('vouchers.import');
            Route::patch('vouchers/{voucher}/redeem', [Admin\VoucherController::class, 'toggleRedeemed'])->name('vouchers.redeem');
            Route::delete('vouchers/{voucher}', [Admin\VoucherController::class, 'destroy'])->name('vouchers.destroy');
        });

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });
});
