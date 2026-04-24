<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\Student\AssignmentController;
use App\Http\Controllers\Api\Student\DashboardController;
use App\Http\Controllers\Api\Student\LessonController;
use App\Http\Controllers\Api\Student\QuizController;
use App\Http\Controllers\Api\Student\SubjectController;
use App\Http\Controllers\Api\Student\TaskController;
use App\Http\Controllers\Api\Student\WeaknessAnalysisController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1');

    Route::middleware(['auth.api'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/student/dashboard', [DashboardController::class, 'show']);
        Route::get('/student/assignments', [AssignmentController::class, 'index']);
        Route::post('/student/assignments/submit', [AssignmentController::class, 'submit']);
        Route::get('/student/tasks', [TaskController::class, 'index']);

        Route::get('/student/lessons', [LessonController::class, 'index']);
        Route::get('/student/lessons/{id}', [LessonController::class, 'show'])
            ->whereNumber('id');

        Route::get('/student/quizzes', [QuizController::class, 'index']);
        Route::get('/student/quizzes/{id}', [QuizController::class, 'show'])
            ->whereNumber('id');
        Route::post('/student/quizzes/submit', [QuizController::class, 'submit'])
            ->middleware('throttle:30,1');

        Route::get('/student/subjects', [SubjectController::class, 'index']);
        Route::get('/student/weakness-analysis', [WeaknessAnalysisController::class, 'index']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::put('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::put('/notifications/{id}/read', [NotificationController::class, 'markRead'])
            ->whereNumber('id');

        Route::put('/profile', [ProfileController::class, 'update']);
    });
});
