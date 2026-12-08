<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TaskController extends Controller
{
    /**
     * Display a listing of the tasks.
     */
    public function index(): AnonymousResourceCollection
    {
        $tasks = Task::with('user')->latest()->get();

        return TaskResource::collection($tasks);
    }

    /**
     * Store a newly created task in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $task = Task::create($this->validateTask($request))
            ->refresh()
            ->load('user');

        return (new TaskResource($task))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified task.
     */
    public function show(Task $task): TaskResource
    {
        $task->load('user');

        return new TaskResource($task);
    }

    /**
     * Update the specified task in storage.
     */
    public function update(Request $request, Task $task): TaskResource
    {
        $task->update($this->validateTask($request, isUpdate: true));
        $task->load('user');

        return new TaskResource($task);
    }

    /**
     * Remove the specified task from storage.
     */
    public function destroy(Task $task): Response
    {
        $task->delete();

        return response()->noContent();
    }

    /**
     * Validate incoming task attributes for store and update requests.
     *
     * @return array<string, mixed>
     */
    private function validateTask(Request $request, bool $isUpdate = false): array
    {
        $presence = $isUpdate ? ['sometimes', 'required'] : ['required'];

        return $request->validate([
            'user_id' => [...$presence, 'integer', 'exists:users,id'],
            'title' => [...$presence, 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', 'string', 'max:255'],
            'priority' => ['sometimes', 'required', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
        ]);
    }
}
