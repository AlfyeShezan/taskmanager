<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\SprintController;
use App\Http\Controllers\Api\TaskAttachmentController;
use App\Http\Controllers\Api\TaskCommentController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TaskTimeLogController;
use App\Http\Controllers\Api\TaskChecklistItemController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\TaskDependencyController;
use App\Http\Controllers\Api\CustomFieldController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\TaskLabelController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes (no auth required)
Route::prefix('v1')->group(function () {

    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('/register',        [AuthController::class, 'register']);
        Route::post('/login',           [AuthController::class, 'login']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password',  [AuthController::class, 'resetPassword']);
    });

    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {

        // Auth
        Route::prefix('auth')->group(function () {
            Route::post('/logout',          [AuthController::class, 'logout']);
            Route::get('/me',               [AuthController::class, 'me']);
            Route::post('/profile',         [AuthController::class, 'updateProfile']);
            Route::post('/change-password', [AuthController::class, 'changePassword']);
        });

        // Dashboard
        Route::get('/dashboard',             [DashboardController::class, 'index']);
        Route::get('/dashboard/productivity',[DashboardController::class, 'productivity']);

        // Activity Logs
        Route::get('/projects/{project}/activities', [ActivityLogController::class, 'projectActivities']);
        Route::get('/tasks/{task}/activities',       [ActivityLogController::class, 'taskActivities']);

        // Projects
        Route::get('/projects/templates',                 [ProjectController::class, 'templates']);
        Route::apiResource('projects', ProjectController::class);
        Route::get('/projects/{project}/kanban',          [ProjectController::class, 'kanban']);
        Route::get('/projects/{project}/analytics',       [AnalyticsController::class, 'projectAnalytics']);
        Route::post('/projects/{project}/members',        [ProjectController::class, 'addMember']);
        Route::delete('/projects/{project}/members/{user}',[ProjectController::class, 'removeMember']);
        Route::apiResource('projects.sprints', SprintController::class);
        Route::get('/projects/{project}/export/timesheet', [ExportController::class, 'exportTimesheet']);
        Route::post('/projects/{project}/custom-fields', [CustomFieldController::class, 'store']);
        Route::delete('/projects/{project}/custom-fields/{customField}', [CustomFieldController::class, 'destroy']);

        // Tasks (nested under projects)
        Route::apiResource('projects.tasks', TaskController::class)->shallow();
        Route::post('/projects/{project}/tasks/positions', [TaskController::class, 'updatePosition']);

        // Task Comments
        Route::post('/tasks/{task}/comments',                  [TaskCommentController::class, 'store']);
        Route::put('/tasks/{task}/comments/{comment}',         [TaskCommentController::class, 'update']);
        Route::delete('/tasks/{task}/comments/{comment}',      [TaskCommentController::class, 'destroy']);

        // Task Attachments
        Route::post('/tasks/{task}/attachments',                      [TaskAttachmentController::class, 'store']);
        Route::get('/tasks/{task}/attachments/{attachment}/download', [TaskAttachmentController::class, 'download']);
        Route::delete('/tasks/{task}/attachments/{attachment}',       [TaskAttachmentController::class, 'destroy']);

        // Task Time Logs
        Route::get('/tasks/{task}/time-logs',                         [TaskTimeLogController::class, 'index']);
        Route::post('/tasks/{task}/time-logs',                        [TaskTimeLogController::class, 'store']);
        Route::post('/tasks/{task}/time-logs/start',                  [TaskTimeLogController::class, 'startTimer']);
        Route::post('/tasks/{task}/time-logs/stop',                   [TaskTimeLogController::class, 'stopTimer']);
        Route::delete('/tasks/{task}/time-logs/{timeLog}',            [TaskTimeLogController::class, 'destroy']);

        // Task Checklist Items
        Route::get('/tasks/{task}/checklist-items',                            [TaskChecklistItemController::class, 'index']);
        Route::post('/tasks/{task}/checklist-items',                           [TaskChecklistItemController::class, 'store']);
        Route::put('/tasks/{task}/checklist-items/{checklistItem}',            [TaskChecklistItemController::class, 'update']);
        Route::delete('/tasks/{task}/checklist-items/{checklistItem}',         [TaskChecklistItemController::class, 'destroy']);
        Route::post('/tasks/{task}/checklist-items/{checklistItem}/convert',   [TaskChecklistItemController::class, 'convertToTask']);

        // Task Labels
        Route::get('/projects/{project}/labels',                      [TaskLabelController::class, 'index']);
        Route::post('/projects/{project}/labels',                     [TaskLabelController::class, 'store']);
        Route::delete('/projects/{project}/labels/{label}',           [TaskLabelController::class, 'destroy']);
        Route::post('/tasks/{task}/labels',                           [TaskLabelController::class, 'attachLabel']);
        Route::delete('/tasks/{task}/labels/{label}',                 [TaskLabelController::class, 'detachLabel']);

        // Task Dependencies
        Route::post('/tasks/{task}/dependencies', [TaskDependencyController::class, 'store']);
        Route::delete('/tasks/{task}/dependencies/{dependency}', [TaskDependencyController::class, 'destroy']);

        // Task Watchers
        Route::post('/tasks/{task}/watch', [TaskController::class, 'toggleWatch']);

        // Task Custom Field Values
        Route::post('/tasks/{task}/custom-fields', [CustomFieldController::class, 'saveValues']);

        // Users
        Route::get('/users/search',       [UserController::class, 'search']);
        Route::apiResource('users', UserController::class)->except(['store']);

        // Notifications
        Route::get('/notifications',                    [NotificationController::class, 'index']);
        Route::post('/notifications/check-deadlines',   [NotificationController::class, 'checkDeadlines']);
        Route::post('/notifications/{id}/read',         [NotificationController::class, 'markAsRead']);
        Route::post('/notifications/read-all',          [NotificationController::class, 'markAllAsRead']);
        Route::delete('/notifications/{id}',            [NotificationController::class, 'destroy']);
    });
});
