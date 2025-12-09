<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TaskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/


Route::prefix('v1')->group(function () {
    // API info route
    Route::get('/', function () {
        return response()->json([
            'message' => 'Laravel Task Management API',
            'version' => '1.0.0',
            'endpoints' => [
                'public' => [
                    'POST /api/register' => 'Register a new user',
                    'POST /api/login' => 'Login user',
                ],
                'protected' => [
                    'GET /api/user' => 'Get authenticated user',
                    'POST /api/logout' => 'Logout user',
                    'GET /api/tasks' => 'Get all tasks',
                    'POST /api/tasks' => 'Create a new task',
                    'GET /api/tasks/{id}' => 'Get a specific task',
                    'PUT/PATCH /api/tasks/{id}' => 'Update a task',
                    'DELETE /api/tasks/{id}' => 'Delete a task',
                ],
            ],
            'authentication' => 'Bearer Token (Sanctum)',
        ]);
    });


    // Protected routes
    Route::middleware(['web', 'auth:sanctum'])->group(function () {
        Route::get('/user', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        // Task routes
        Route::apiResource('tasks', TaskController::class);
    });
});