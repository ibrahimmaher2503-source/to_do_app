<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ListMemberController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TaskReorderController;
use App\Http\Controllers\Api\TodoListController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    Route::apiResource('lists', TodoListController::class);

    Route::get('/lists/{list}/members', [ListMemberController::class, 'index']);
    Route::post('/lists/{list}/members', [ListMemberController::class, 'store']);
    Route::delete('/lists/{list}/members/{user}', [ListMemberController::class, 'destroy']);

    // Reorder must be registered before the nested resource to avoid route conflicts
    Route::post('/lists/{list}/tasks/reorder', [TaskReorderController::class, 'reorder']);
    Route::apiResource('lists.tasks', TaskController::class);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);

    Route::get('/lists/{list}/activity', [ActivityLogController::class, 'index']);
});
