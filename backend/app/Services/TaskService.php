<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class TaskService
{
    /**
     * Get all tasks for a user.
     */
    public function getUserTasks(User $user): Collection
    {
        return Task::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get paginated tasks for a user with optional filters.
     *
     * Supported filters:
     * - q: search query (title, description, status, priority)
     * - sort_by: column name
     * - sort_dir: asc|desc
     * - per_page: items per page
     */
    public function getUserTasksPaginated(User $user, array $filters = []): LengthAwarePaginator
    {
        $perPage = isset($filters['per_page']) ? (int) $filters['per_page'] : 10;
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDir = strtolower($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        /** @var Builder $query */
        $query = Task::query()->where('user_id', $user->id);

        if (!empty($filters['q'])) {
            $q = trim($filters['q']);
            $query->where(function (Builder $qbuilder) use ($q) {
                $qbuilder->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('status', 'like', "%{$q}%")
                    ->orWhere('priority', 'like', "%{$q}%");
            });
        }

        // Optional exact status filter (pending, in_progress, completed)
        if (!empty($filters['status'])) {
            $status = trim($filters['status']);
            $query->where('status', $status);
        }

        // Protect against invalid sort columns
        $allowedSorts = ['title', 'status', 'priority', 'due_date', 'created_at', 'updated_at'];
        if (!in_array($sortBy, $allowedSorts)) {
            $sortBy = 'created_at';
        }

        $query->orderBy($sortBy, $sortDir);

        return $query->paginate($perPage);
    }

    /**
     * Get a task by ID for a user.
     */
    public function getTaskById(User $user, int $id): ?Task
    {
        return Task::where('user_id', $user->id)
            ->where('id', $id)
            ->first();
    }

    /**
     * Create a new task.
     */
    public function createTask(User $user, array $data): Task
    {
        return Task::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? 'pending',
            'priority' => $data['priority'] ?? 'medium',
            'due_date' => $data['due_date'] ?? null,
            'user_id' => $user->id,
        ]);
    }

    /**
     * Update a task.
     */
    public function updateTask(User $user, int $id, array $data): ?Task
    {
        $task = $this->getTaskById($user, $id);

        if (!$task) {
            return null;
        }

        $task->update($data);

        return $task->fresh();
    }

    /**
     * Delete a task.
     */
    public function deleteTask(User $user, int $id): bool
    {
        $task = $this->getTaskById($user, $id);

        if (!$task) {
            return false;
        }

        return $task->delete();
    }
}

