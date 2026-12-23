<?php

use App\Http\Controllers\Api\Pengurus\ApprovalKlaimController;
use App\Http\Controllers\Api\Pengurus\ApprovalLpjController;
use App\Http\Controllers\Api\Pengurus\ApprovalPeralatanController;
use App\Http\Controllers\Api\Pengurus\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('pengurus')->group(function () {
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'role:pengurus'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);

        Route::get('approval-um', [ApprovalPeralatanController::class, 'index']);
        Route::get('approval-um/{id}', [ApprovalPeralatanController::class, 'detail']);
        Route::post('approval-um/{id}/approve', [ApprovalPeralatanController::class, 'approve']);
        Route::post('approval-um/{id}/tolak', [ApprovalPeralatanController::class, 'tolak']);

        Route::get('approval-lpj', [ApprovalLpjController::class, 'index']);
        Route::get('approval-lpj/{id}', [ApprovalLpjController::class, 'detail']);
        Route::post('approval-lpj/{id}/approve', [ApprovalLpjController::class, 'approve']);

        Route::get('approval-klaim', [ApprovalKlaimController::class, 'index']);
        Route::get('approval-klaim/{id}', [ApprovalKlaimController::class, 'detail']);
        Route::post('approval-klaim/{id}/approve', [ApprovalKlaimController::class, 'approve']);
        Route::post('approval-klaim/{id}/tolak', [ApprovalKlaimController::class, 'tolak']);
    });
});
