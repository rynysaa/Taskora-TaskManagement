<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_tasks_with_user_relation(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create([
            'title' => 'First Task',
            'description' => 'Task description',
            'due_date' => '2026-12-31',
        ]);

        $response = $this->getJson('/api/tasks');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $task->id)
            ->assertJsonPath('data.0.title', 'First Task')
            ->assertJsonPath('data.0.status', 'pending')
            ->assertJsonPath('data.0.priority', 'medium')
            ->assertJsonPath('data.0.due_date', '2026-12-31')
            ->assertJsonPath('data.0.user.id', $user->id)
            ->assertJsonPath('data.0.user.email', $user->email);
    }

    public function test_can_create_task(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/tasks', [
            'title' => 'New Task',
            'description' => 'Create via API',
            'status' => 'in_progress',
            'priority' => 'high',
            'due_date' => '2026-12-25',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.title', 'New Task')
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.due_date', '2026-12-25')
            ->assertJsonPath('data.user.id', $user->id);

        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id,
            'title' => 'New Task',
            'status' => 'in_progress',
            'priority' => 'high',
        ]);
    }

    public function test_can_show_task_and_returns_404_when_missing(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create([
            'title' => 'Detail Task',
        ]);

        $this->getJson("/api/tasks/{$task->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $task->id)
            ->assertJsonPath('data.title', 'Detail Task')
            ->assertJsonPath('data.user.id', $user->id);

        $this->getJson('/api/tasks/999999')
            ->assertStatus(404);
    }

    public function test_can_update_task_and_returns_404_when_missing(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create([
            'title' => 'Old Title',
        ]);

        $this->putJson("/api/tasks/{$task->id}", [
            'title' => 'Updated Title',
            'status' => 'completed',
            'priority' => 'low',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.title', 'Updated Title')
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.priority', 'low')
            ->assertJsonPath('data.user.id', $user->id);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated Title',
            'status' => 'completed',
            'priority' => 'low',
        ]);

        $this->putJson('/api/tasks/999999', [
            'title' => 'Missing',
        ])->assertStatus(404);
    }

    public function test_can_delete_task_and_returns_404_when_missing(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create([
            'title' => 'Delete Me',
        ]);

        $this->deleteJson("/api/tasks/{$task->id}")
            ->assertStatus(204)
            ->assertNoContent();

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
        ]);

        $this->deleteJson('/api/tasks/999999')
            ->assertStatus(404);
    }

    public function test_store_fails_when_title_is_empty(): void
    {
        User::factory()->create();

        $this->postJson('/api/tasks', [
            'title' => '',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    public function test_store_fails_when_title_exceeds_255_characters(): void
    {
        User::factory()->create();

        $this->postJson('/api/tasks', [
            'title' => str_repeat('a', 256),
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    public function test_store_fails_when_status_is_invalid(): void
    {
        User::factory()->create();

        $this->postJson('/api/tasks', [
            'title' => 'Valid Title',
            'status' => 'archived',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_store_fails_when_priority_is_invalid(): void
    {
        User::factory()->create();

        $this->postJson('/api/tasks', [
            'title' => 'Valid Title',
            'priority' => 'urgent',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['priority']);
    }

    public function test_store_fails_when_due_date_is_invalid(): void
    {
        User::factory()->create();

        $this->postJson('/api/tasks', [
            'title' => 'Valid Title',
            'due_date' => 'not-a-valid-date',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['due_date']);
    }

    public function test_update_fails_with_invalid_data(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create([
            'title' => 'Initial Title',
        ]);

        $this->putJson("/api/tasks/{$task->id}", [
            'title' => '',
            'status' => 'invalid_status',
            'priority' => 'invalid_priority',
            'due_date' => 'invalid-date',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'status', 'priority', 'due_date']);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Initial Title',
        ]);
    }

    public function test_client_cannot_set_or_change_task_ownership_via_user_id(): void
    {
        $serverUser = User::factory()->create();
        $otherUser = User::factory()->create();

        $createResponse = $this->postJson('/api/tasks', [
            'user_id' => $otherUser->id,
            'title' => 'Ownership Check',
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('data.user_id', $serverUser->id)
            ->assertJsonPath('data.user.id', $serverUser->id);

        $taskId = $createResponse->json('data.id');

        $this->putJson("/api/tasks/{$taskId}", [
            'user_id' => $otherUser->id,
            'title' => 'Updated Ownership Check',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.user_id', $serverUser->id)
            ->assertJsonPath('data.user.id', $serverUser->id);

        $this->assertDatabaseHas('tasks', [
            'id' => $taskId,
            'user_id' => $serverUser->id,
            'title' => 'Updated Ownership Check',
        ]);
    }
}
