<?php

use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\CheckIns\DeleteCheckInController;
use App\Http\Controllers\Api\CheckIns\SaveCheckInController;
use App\Http\Controllers\Api\Habits\ArchiveHabitController;
use App\Http\Controllers\Api\Habits\CreateHabitController;
use App\Http\Controllers\Api\Habits\DeleteHabitController;
use App\Http\Controllers\Api\Habits\ListHabitsController;
use App\Http\Controllers\Api\Habits\RestoreHabitController;
use App\Http\Controllers\Api\Habits\ShowHabitController;
use App\Http\Controllers\Api\Habits\UpdateHabitController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\Me\ShowProfileController;
use App\Http\Controllers\Api\Me\UpdatePasswordController;
use App\Http\Controllers\Api\Me\UpdateProfileController;
use App\Http\Controllers\Api\TodayController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Habits\HabitHeatmapController;
use App\Http\Controllers\Api\Reports\MonthlyReportController;
use App\Http\Controllers\Api\Circles\CreateCircleController;
use App\Http\Controllers\Api\Circles\DeleteCircleController;
use App\Http\Controllers\Api\Circles\JoinCircleController;
use App\Http\Controllers\Api\Circles\LeaveCircleController;
use App\Http\Controllers\Api\Circles\ListCirclesController;
use App\Http\Controllers\Api\Circles\RegenerateInviteCodeController;
use App\Http\Controllers\Api\Circles\RemoveMemberController;
use App\Http\Controllers\Api\Circles\RenameCircleController;
use App\Http\Controllers\Api\Circles\ShareHabitController;
use App\Http\Controllers\Api\Circles\ShowCircleController;
use App\Http\Controllers\Api\Circles\UnshareHabitController;


Route::get('/health', HealthController::class);

Route::prefix('auth')->group(function () {
    Route::post('/register', RegisterController::class);
    Route::post('/login', LoginController::class)->middleware('throttle:10,1');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', LogoutController::class);

    Route::get('/me', ShowProfileController::class);
    Route::put('/me', UpdateProfileController::class);
    Route::put('/me/password', UpdatePasswordController::class);

    Route::prefix('habits')->group(function () {
        Route::get('/', ListHabitsController::class);
        Route::post('/', CreateHabitController::class);
        Route::get('/{habit}', ShowHabitController::class)->whereNumber('habit');
        Route::put('/{habit}', UpdateHabitController::class)->whereNumber('habit');
        Route::delete('/{habit}', DeleteHabitController::class)->whereNumber('habit');
        Route::post('/{habit}/archive', ArchiveHabitController::class)->whereNumber('habit');
        Route::post('/{habit}/restore', RestoreHabitController::class)->whereNumber('habit');
        Route::put('/{habit}/check-ins/{date}', SaveCheckInController::class)->whereNumber('habit');
        Route::delete('/{habit}/check-ins/{date}', DeleteCheckInController::class)->whereNumber('habit');
        Route::get('/{habit}/heatmap', HabitHeatmapController::class)->whereNumber('habit');
    });

    Route::prefix('circles')->group(function () {
        Route::get('/', ListCirclesController::class);
        Route::post('/', CreateCircleController::class);
        Route::post('/join', JoinCircleController::class)->middleware('throttle:10,1');
        Route::get('/{circle}', ShowCircleController::class)->whereNumber('circle');
        Route::put('/{circle}', RenameCircleController::class)->whereNumber('circle');
        Route::delete('/{circle}', DeleteCircleController::class)->whereNumber('circle');
        Route::post('/{circle}/invite-code', RegenerateInviteCodeController::class)->whereNumber('circle');
        Route::post('/{circle}/leave', LeaveCircleController::class)->whereNumber('circle');
        Route::delete('/{circle}/members/{user}', RemoveMemberController::class)->whereNumber(['circle', 'user']);
        Route::post('/{circle}/habits', ShareHabitController::class)->whereNumber('circle');
        Route::delete('/{circle}/habits/{habit}', UnshareHabitController::class)->whereNumber(['circle', 'habit']);
    });

    Route::get('/today', TodayController::class);
    Route::get('/reports/monthly', MonthlyReportController::class);
});