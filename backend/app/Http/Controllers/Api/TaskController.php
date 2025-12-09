<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    /**
     * Create a new TaskController instance.
     */
    public function __construct(
        protected TaskService $taskService
    ) {}

    /**
     * Display a listing of the tasks.
     */
    public function index(Request $request): JsonResponse
    {
        // Read pagination / filter params from query string
        $filters = [
            'q' => $request->query('q'),
            'status' => $request->query('status'),
            'per_page' => $request->query('per_page', 10),
            'sort_by' => $request->query('sort_by'),
            'sort_dir' => $request->query('sort_dir'),
        ];

        $paginator = $this->taskService->getUserTasksPaginated($request->user(), $filters);

        // Return a resource collection (it will include pagination meta)
        return TaskResource::collection($paginator)->response();
    }

    /**
     * Store a newly created task.
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = $this->taskService->createTask($request->user(), $request->validated());

        return response()->json([
            'message' => 'Task created successfully',
            'data' => new TaskResource($task),
        ], 201);
    }

    /**
     * Display the specified task.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $task = $this->taskService->getTaskById($request->user(), $id);

        if (!$task) {
            return response()->json([
                'message' => 'Task not found',
            ], 404);
        }

        return response()->json([
            'data' => new TaskResource($task),
        ]);
    }

    /**
     * Update the specified task.
     */
    public function update(UpdateTaskRequest $request, int $id): JsonResponse
    {
        $task = $this->taskService->updateTask($request->user(), $id, $request->validated());

        if (!$task) {
            return response()->json([
                'message' => 'Task not found',
            ], 404);
        }

        return response()->json([
            'message' => 'Task updated successfully',
            'data' => new TaskResource($task),
        ]);
    }

    /**
     * Remove the specified task.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $deleted = $this->taskService->deleteTask($request->user(), $id);

        if (!$deleted) {
            return response()->json([
                'message' => 'Task not found',
            ], 404);
        }

        return response()->json([
            'message' => 'Task deleted successfully',
        ]);
    }
}

