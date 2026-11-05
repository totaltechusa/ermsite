<?php

namespace Tests\Feature;

use App\Models\Todo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TodoHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_history_tracks_assignment_and_status_changes_for_each_assignee(): void
    {
        $admin = User::factory()->create(['name' => 'Admin User', 'role' => 'admin']);
        $userB = User::factory()->create(['name' => 'User B', 'role' => 'user']);
        $userC = User::factory()->create(['name' => 'User C', 'role' => 'user']);

        $created = $this->actingAs($admin)->postJson('/api/todos', [
            'title' => 'Review documents',
            'user_ids' => [$userB->id],
        ])->assertCreated();
        $todoId = $created->json('data.id');

        $this->actingAs($userB)->postJson("/api/todos/{$todoId}/toggle", [
            'status' => 'in_progress',
        ])->assertOk();

        $this->actingAs($admin)->postJson("/api/todos/{$todoId}/assign", [
            'user_ids' => [$userC->id],
        ])->assertOk();

        $this->actingAs($userC)->postJson("/api/todos/{$todoId}/toggle", [
            'status' => 'completed',
        ])->assertOk();

        $historyResponse = $this->actingAs($admin)->getJson("/api/todos/{$todoId}/history?selected_user_id={$userC->id}")->assertOk();
        $history = $historyResponse->json('data.history');

        $this->assertSame(
            ['assigned', 'status_changed'],
            array_column($history, 'event_type')
        );
        $this->assertSame('User C', $history[0]['affected_user_name']);
        $this->assertSame('Admin User', $history[0]['actor_name']);
        $this->assertSame('pending', $history[1]['from_value']);
        $this->assertSame('completed', $history[1]['to_value']);
        $this->assertSame('User C', $history[1]['actor_name']);
        $this->assertSame($history[0]['cycle_id'], $history[1]['cycle_id']);
        $this->assertNotEmpty($history[1]['created_at']);

        $this->actingAs($userC)->getJson("/api/todos/{$todoId}/history")->assertOk();
        $this->actingAs($userB)->getJson("/api/todos/{$todoId}/history")->assertOk()
            ->assertJsonPath('data.history.0.affected_user_name', 'User B')
            ->assertJsonCount(3, 'data.history');
        $this->actingAs($userB)->get('/dashboard')->assertInertia(
            fn (Assert $page) => $page
                ->component('User/Dashboard')
                ->where('previousTasks.0.id', $todoId)
        );

        $outsider = User::factory()->create(['role' => 'user']);
        $this->actingAs($outsider)->getJson("/api/todos/{$todoId}/history")->assertForbidden();
    }

    public function test_history_read_requires_authentication_and_does_not_expose_unassigned_tasks(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $todo = Todo::create([
            'title' => 'Private task',
            'status' => 'pending',
            'completed' => false,
        ]);

        $this->getJson("/api/todos/{$todo->id}/history")->assertUnauthorized();
        $this->actingAs($user)->getJson("/api/todos/{$todo->id}/history")->assertForbidden();

        $this->actingAs($admin)->getJson("/api/todos/{$todo->id}/history")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('selected_user_id');

        $assignedUser = User::factory()->create(['role' => 'user']);
        $todo->users()->attach($assignedUser->id, ['status' => 'pending', 'completed' => false]);
        $this->actingAs($admin)->getJson("/api/todos/{$todo->id}/history?selected_user_id={$user->id}")
            ->assertForbidden();
        $this->actingAs($admin)->getJson("/api/todos/{$todo->id}/history?selected_user_id={$assignedUser->id}")
            ->assertOk()
            ->assertJsonPath('data.history', []);
    }

    public function test_admin_task_history_is_limited_to_the_selected_assignee(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $selectedUser = User::factory()->create(['name' => 'Selected Assignee', 'role' => 'user']);
        $otherUser = User::factory()->create(['name' => 'Other Assignee', 'role' => 'user']);
        $todo = Todo::create([
            'title' => 'Shared task',
            'status' => 'pending',
            'completed' => false,
        ]);
        $todo->users()->attach([
            $selectedUser->id => ['status' => 'pending', 'completed' => false],
            $otherUser->id => ['status' => 'pending', 'completed' => false],
        ]);

        foreach ([$selectedUser, $otherUser] as $user) {
            \App\Models\TodoHistory::create([
                'todo_id' => $todo->id,
                'actor_id' => $admin->id,
                'actor_name' => $admin->name,
                'affected_user_id' => $user->id,
                'affected_user_name' => $user->name,
                'event_type' => 'assigned',
                'from_value' => 'unassigned',
                'to_value' => 'assigned',
            ]);
        }

        $this->actingAs($admin)
            ->getJson("/api/todos/{$todo->id}/history?selected_user_id={$selectedUser->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.history')
            ->assertJsonPath('data.history.0.affected_user_id', $selectedUser->id)
            ->assertJsonPath('data.history.0.affected_user_name', 'Selected Assignee');
    }

    public function test_admin_assignment_to_selected_user_is_recorded_in_task_history(): void
    {
        $admin = User::factory()->create(['name' => 'Admin User', 'role' => 'admin']);
        $selectedUser = User::factory()->create(['name' => 'Selected User', 'role' => 'user']);
        $todo = Todo::create([
            'title' => 'Newly assigned task',
            'status' => 'pending',
            'completed' => false,
        ]);

        $this->actingAs($admin)->postJson("/api/todos/{$todo->id}/assign", [
            'user_ids' => [$selectedUser->id],
        ])->assertOk();

        $this->assertDatabaseHas('todo_histories', [
            'todo_id' => $todo->id,
            'actor_id' => $admin->id,
            'actor_name' => 'Admin User',
            'affected_user_id' => $selectedUser->id,
            'affected_user_name' => 'Selected User',
            'event_type' => 'assigned',
            'from_value' => 'unassigned',
            'to_value' => 'assigned',
        ]);

        $this->actingAs($admin)
            ->getJson("/api/todos/{$todo->id}/history?selected_user_id={$selectedUser->id}")
            ->assertOk()
            ->assertJsonPath('data.history.0.event_type', 'assigned')
            ->assertJsonPath('data.history.0.actor_name', 'Admin User')
            ->assertJsonPath('data.history.0.affected_user_name', 'Selected User');
    }

    public function test_incomplete_task_transfer_shows_both_users_but_completed_task_only_shows_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $fromUser = User::factory()->create(['name' => 'Current User', 'role' => 'user']);
        $toUser = User::factory()->create(['name' => 'Next User', 'role' => 'user']);
        $todo = Todo::create([
            'title' => 'Pending assignment',
            'status' => 'pending',
            'completed' => false,
        ]);
        $todo->users()->attach($fromUser->id, ['status' => 'pending', 'completed' => false]);

        $this->actingAs($admin)->postJson("/api/todos/{$todo->id}/assign", [
            'user_ids' => [$toUser->id],
        ])->assertOk();

        $this->actingAs($admin)
            ->getJson("/api/todos/{$todo->id}/history?selected_user_id={$toUser->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.history')
            ->assertJsonPath('data.history.0.from_user_name', 'Current User')
            ->assertJsonPath('data.history.0.to_user_name', 'Next User');

        $completedFromUser = User::factory()->create(['name' => 'Completed Owner', 'role' => 'user']);
        $completedToUser = User::factory()->create(['name' => 'Completed Recipient', 'role' => 'user']);
        $completedTodo = Todo::create([
            'title' => 'Completed assignment',
            'status' => 'completed',
            'completed' => true,
        ]);
        $completedTodo->users()->attach($completedFromUser->id, ['status' => 'completed', 'completed' => true]);

        $this->actingAs($admin)->postJson("/api/todos/{$completedTodo->id}/assign", [
            'user_ids' => [$completedToUser->id],
        ])->assertOk();

        $this->actingAs($admin)
            ->getJson("/api/todos/{$completedTodo->id}/history?selected_user_id={$completedToUser->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.history')
            ->assertJsonPath('data.history.0.from_user_name', null)
            ->assertJsonPath('data.history.0.to_user_name', null);
    }

    public function test_user_can_only_change_their_own_assignment_on_an_accessible_task(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $todo = Todo::create([
            'title' => 'Assigned task',
            'status' => 'pending',
            'completed' => false,
        ]);
        $todo->users()->attach($user->id, ['status' => 'pending', 'completed' => false]);

        $this->actingAs($user)->postJson("/api/todos/{$todo->id}/users/{$user->id}/assignment", [
            'assigned' => false,
        ])->assertOk();

        $this->assertDatabaseMissing('todo_user', [
            'todo_id' => $todo->id,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)->postJson("/api/todos/{$todo->id}/users/{$otherUser->id}/assignment", [
            'assigned' => true,
        ])->assertForbidden();

        $unassignedTodo = Todo::create([
            'title' => 'Unassigned task',
            'status' => 'pending',
            'completed' => false,
        ]);
        $this->actingAs($user)->postJson("/api/todos/{$unassignedTodo->id}/users/{$user->id}/assignment", [
            'assigned' => true,
        ])->assertForbidden();
    }

    public function test_admin_can_change_another_users_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $todo = Todo::create([
            'title' => 'Admin-managed task',
            'status' => 'pending',
            'completed' => false,
        ]);

        $this->actingAs($admin)->postJson("/api/todos/{$todo->id}/users/{$user->id}/assignment", [
            'assigned' => true,
        ])->assertOk();

        $this->assertDatabaseHas('todo_user', [
            'todo_id' => $todo->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_admin_can_change_pending_task_status_for_selected_assignee(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $selectedUser = User::factory()->create(['name' => 'Selected User', 'role' => 'user']);
        $created = $this->actingAs($admin)->postJson('/api/todos', [
            'title' => 'Selected user task',
            'user_ids' => [$selectedUser->id],
        ])->assertCreated();
        $todoId = $created->json('data.id');

        $this->actingAs($admin)->postJson("/api/todos/{$todoId}/toggle", [
            'user_id' => $selectedUser->id,
            'status' => 'completed',
            'completed' => true,
        ])->assertOk()
            ->assertJsonPath('data.user_statuses.' . $selectedUser->id . '.status', 'completed')
            ->assertJsonPath('data.user_statuses.' . $selectedUser->id . '.completed', true);

        $this->assertDatabaseHas('todo_user', [
            'todo_id' => $todoId,
            'user_id' => $selectedUser->id,
            'status' => 'completed',
            'completed' => true,
        ]);
        $this->assertDatabaseHas('todo_histories', [
            'todo_id' => $todoId,
            'affected_user_id' => $selectedUser->id,
            'event_type' => 'status_changed',
            'from_value' => 'pending',
            'to_value' => 'completed',
        ]);
    }

    public function test_admin_and_assignee_can_reopen_completed_task_status(): void
    {
        $admin = User::factory()->create(['name' => 'Admin User', 'role' => 'admin']);
        $assignee = User::factory()->create(['name' => 'Task Owner', 'role' => 'user']);
        $created = $this->actingAs($admin)->postJson('/api/todos', [
            'title' => 'Reopen task',
            'user_ids' => [$assignee->id],
        ])->assertCreated();
        $todoId = $created->json('data.id');

        $this->actingAs($assignee)->postJson("/api/todos/{$todoId}/toggle", [
            'status' => 'completed',
        ])->assertOk();
        $this->assertDatabaseHas('todo_user', [
            'todo_id' => $todoId,
            'user_id' => $assignee->id,
            'status' => 'completed',
            'completed' => true,
        ]);

        $this->actingAs($admin)->postJson("/api/todos/{$todoId}/toggle", [
            'user_id' => $assignee->id,
            'status' => 'in_progress',
            'completed' => false,
        ])->assertOk()
            ->assertJsonPath('data.user_statuses.' . $assignee->id . '.status', 'in_progress')
            ->assertJsonPath('data.user_statuses.' . $assignee->id . '.completed', false)
            ->assertJsonPath('data.completed', false);
        $this->assertDatabaseHas('todo_histories', [
            'todo_id' => $todoId,
            'affected_user_id' => $assignee->id,
            'from_value' => 'completed',
            'to_value' => 'in_progress',
        ]);

        $this->actingAs($assignee)->postJson("/api/todos/{$todoId}/toggle", [
            'status' => 'completed',
        ])->assertOk();
        $this->actingAs($assignee)->postJson("/api/todos/{$todoId}/toggle", [
            'status' => 'in_progress',
        ])->assertOk()
            ->assertJsonPath('data.user_statuses.' . $assignee->id . '.status', 'in_progress');

        $this->assertDatabaseHas('todo_user', [
            'todo_id' => $todoId,
            'user_id' => $assignee->id,
            'status' => 'in_progress',
            'completed' => false,
        ]);
        $this->assertDatabaseHas('todo_histories', [
            'todo_id' => $todoId,
            'actor_id' => $assignee->id,
            'from_value' => 'completed',
            'to_value' => 'in_progress',
        ]);
    }

    public function test_completed_task_can_be_assigned_to_another_user_as_pending(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $currentAssignee = User::factory()->create(['name' => 'Current Assignee', 'role' => 'user']);
        $selectedUser = User::factory()->create(['name' => 'Selected User', 'role' => 'user']);
        $todo = Todo::create([
            'user_id' => $currentAssignee->id,
            'title' => 'Completed task',
            'status' => 'completed',
            'completed' => true,
        ]);
        $todo->users()->attach($currentAssignee->id, [
            'status' => 'completed',
            'completed' => true,
        ]);

        $response = $this->actingAs($admin)->postJson(
            "/api/todos/{$todo->id}/users/{$selectedUser->id}/assignment",
            ['assigned' => true]
        )->assertOk();

        $response->assertJsonPath('data.user_statuses.' . $currentAssignee->id . '.status', 'completed')
            ->assertJsonPath('data.user_statuses.' . $selectedUser->id . '.status', 'pending')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.completed', false);

        $this->assertDatabaseHas('todo_user', [
            'todo_id' => $todo->id,
            'user_id' => $currentAssignee->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('todo_user', [
            'todo_id' => $todo->id,
            'user_id' => $selectedUser->id,
            'status' => 'pending',
            'completed' => false,
        ]);
        $this->assertDatabaseHas('todo_histories', [
            'todo_id' => $todo->id,
            'affected_user_id' => $selectedUser->id,
            'event_type' => 'assigned',
        ]);

        $this->actingAs($admin)->postJson("/api/todos/{$todo->id}/users/{$selectedUser->id}/assignment", [
            'assigned' => false,
        ])->assertOk()
            ->assertJsonPath('data.user_ids', [$currentAssignee->id])
            ->assertJsonPath('data.status', 'completed');
        $this->assertDatabaseMissing('todo_user', [
            'todo_id' => $todo->id,
            'user_id' => $selectedUser->id,
        ]);

        $this->actingAs($admin)->getJson('/api/todos')
            ->assertOk()
            ->assertJsonPath('data.0.user_statuses.' . $currentAssignee->id . '.status', 'completed')
            ->assertJsonPath('data.0.user_statuses.' . $selectedUser->id, null);
    }

    public function test_admin_status_change_assigns_an_unassigned_task_to_selected_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $selectedUser = User::factory()->create(['name' => 'Selected User', 'role' => 'user']);
        $todo = Todo::create([
            'title' => 'Unassigned task',
            'status' => 'pending',
            'completed' => false,
        ]);

        $this->actingAs($admin)->postJson("/api/todos/{$todo->id}/toggle", [
            'user_id' => $selectedUser->id,
            'status' => 'in_progress',
            'completed' => false,
        ])->assertOk()
            ->assertJsonPath('data.user_statuses.' . $selectedUser->id . '.status', 'in_progress');

        $this->assertDatabaseHas('todo_user', [
            'todo_id' => $todo->id,
            'user_id' => $selectedUser->id,
            'status' => 'in_progress',
            'completed' => false,
        ]);
        $this->assertDatabaseHas('todo_histories', [
            'todo_id' => $todo->id,
            'affected_user_id' => $selectedUser->id,
            'event_type' => 'assigned',
        ]);
        $this->assertDatabaseHas('todo_histories', [
            'todo_id' => $todo->id,
            'affected_user_id' => $selectedUser->id,
            'event_type' => 'status_changed',
            'to_value' => 'in_progress',
        ]);
    }

    public function test_unassigning_one_user_preserves_separate_tracking_cycles(): void
    {
        $admin = User::factory()->create(['name' => 'Admin User', 'role' => 'admin']);
        $userB = User::factory()->create(['name' => 'User B', 'role' => 'user']);
        $userC = User::factory()->create(['name' => 'User C', 'role' => 'user']);

        $created = $this->actingAs($admin)->postJson('/api/todos', [
            'title' => 'Shared task',
            'user_ids' => [$userB->id, $userC->id],
        ])->assertCreated();
        $todoId = $created->json('data.id');

        $this->actingAs($userB)->postJson("/api/todos/{$todoId}/toggle", [
            'status' => 'in_progress',
        ])->assertOk();
        $this->actingAs($userC)->postJson("/api/todos/{$todoId}/toggle", [
            'status' => 'completed',
        ])->assertOk();

        $this->actingAs($admin)->postJson("/api/todos/{$todoId}/assign", [
            'user_ids' => [$userC->id],
        ])->assertOk();

        $this->assertDatabaseHas('todo_histories', [
            'todo_id' => $todoId,
            'affected_user_id' => $userB->id,
            'event_type' => 'assigned',
        ]);
        $this->assertDatabaseHas('todo_histories', [
            'todo_id' => $todoId,
            'affected_user_id' => $userB->id,
            'event_type' => 'unassigned',
        ]);
        $this->assertDatabaseHas('todo_histories', [
            'todo_id' => $todoId,
            'affected_user_id' => $userC->id,
            'event_type' => 'assigned',
        ]);
        $this->assertDatabaseHas('todo_histories', [
            'todo_id' => $todoId,
            'actor_id' => $userC->id,
            'event_type' => 'status_changed',
            'to_value' => 'completed',
        ]);

        $userBCycle = \App\Models\TodoHistory::where('todo_id', $todoId)
            ->where('affected_user_id', $userB->id)
            ->where('event_type', 'assigned')
            ->value('cycle_id');
        $userCCycle = \App\Models\TodoHistory::where('todo_id', $todoId)
            ->where('affected_user_id', $userC->id)
            ->where('event_type', 'assigned')
            ->value('cycle_id');
        $this->assertNotSame($userBCycle, $userCCycle);

        $this->actingAs($admin)
            ->getJson("/api/todos/{$todoId}/history?selected_user_id={$userC->id}")
            ->assertOk()
            ->assertJsonCount(5, 'data.history');
        $this->actingAs($userB)->getJson("/api/todos/{$todoId}/history")
            ->assertOk()
            ->assertJsonCount(3, 'data.history')
            ->assertJsonMissing(['affected_user_name' => 'User C']);
        $this->actingAs($userC)->getJson("/api/todos/{$todoId}/history")
            ->assertOk()
            ->assertJsonCount(2, 'data.history')
            ->assertJsonMissing(['affected_user_name' => 'User B']);
    }

    public function test_assigned_user_can_handoff_task_to_another_user_and_history_is_preserved(): void
    {
        $userB = User::factory()->create(['name' => 'User B', 'role' => 'user']);
        $userC = User::factory()->create(['name' => 'User C', 'role' => 'user']);
        $todo = Todo::create([
            'user_id' => $userB->id,
            'title' => 'Review documents',
            'status' => 'pending',
            'completed' => false,
        ]);
        $todo->users()->attach($userB->id, ['status' => 'pending', 'completed' => false]);

        $this->actingAs($userB)->postJson("/api/todos/{$todo->id}/toggle", [
            'status' => 'in_progress',
        ])->assertOk();

        $this->actingAs($userB)->postJson("/api/todos/{$todo->id}/handoff", [
            'target_user_id' => $userC->id,
        ])->assertOk()->assertJsonPath('data.target_user_id', $userC->id);

        $this->assertDatabaseMissing('todo_user', [
            'todo_id' => $todo->id,
            'user_id' => $userB->id,
        ]);
        $this->assertDatabaseHas('todo_user', [
            'todo_id' => $todo->id,
            'user_id' => $userC->id,
            'status' => 'pending',
            'completed' => false,
        ]);
        $this->assertDatabaseHas('todo_histories', [
            'todo_id' => $todo->id,
            'actor_id' => $userB->id,
            'affected_user_id' => $userB->id,
            'event_type' => 'unassigned',
        ]);
        $this->assertDatabaseHas('todo_histories', [
            'todo_id' => $todo->id,
            'actor_id' => $userB->id,
            'affected_user_id' => $userC->id,
            'event_type' => 'assigned',
            'from_user_name' => 'User B',
            'to_user_name' => 'User C',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->getJson("/api/todos/{$todo->id}/history?selected_user_id={$userC->id}")
            ->assertOk()
            ->assertJsonFragment([
                'event_type' => 'assigned',
                'from_user_name' => 'User B',
                'to_user_name' => 'User C',
            ]);

        $this->actingAs($userC)->postJson("/api/todos/{$todo->id}/toggle", [
            'status' => 'completed',
        ])->assertOk();

        $this->actingAs($userB)->get('/dashboard')->assertInertia(
            fn (Assert $page) => $page
                ->component('User/Dashboard')
                ->where('previousTasks.0.id', $todo->id)
        );
        $this->actingAs($userC)->getJson("/api/todos/{$todo->id}/history")->assertOk()
            ->assertJsonCount(2, 'data.history')
            ->assertJsonFragment([
                'event_type' => 'status_changed',
                'actor_name' => 'User C',
                'affected_user_name' => 'User C',
                'to_value' => 'completed',
            ]);
    }

    public function test_only_assigned_non_admin_users_can_handoff_tasks(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'user']);
        $outsider = User::factory()->create(['role' => 'user']);
        $target = User::factory()->create(['role' => 'user']);
        $todo = Todo::create([
            'user_id' => $owner->id,
            'title' => 'Assigned task',
            'status' => 'pending',
            'completed' => false,
        ]);
        $todo->users()->attach($owner->id, ['status' => 'pending', 'completed' => false]);

        $this->actingAs($outsider)->postJson("/api/todos/{$todo->id}/handoff", [
            'target_user_id' => $target->id,
        ])->assertForbidden();

        $this->actingAs($admin)->postJson("/api/todos/{$todo->id}/handoff", [
            'target_user_id' => $target->id,
        ])->assertForbidden();

        $this->actingAs($owner)->postJson("/api/todos/{$todo->id}/handoff", [
            'target_user_id' => $owner->id,
        ])->assertUnprocessable();
    }
}
