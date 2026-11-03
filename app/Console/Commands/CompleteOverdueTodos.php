<?php

namespace App\Console\Commands;

use App\Models\Todo;
use App\Models\TodoHistory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CompleteOverdueTodos extends Command
{
    protected $signature = 'todos:complete-overdue';

    protected $description = 'Complete todo tasks whose due dates have passed';

    public function handle(): int
    {
        Todo::query()
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->where(function ($query) {
                $query->where('completed', false)
                    ->orWhere('status', '!=', 'completed')
                    ->orWhereNull('status')
                    ->orWhereExists(function ($assignmentQuery) {
                        $assignmentQuery->selectRaw('1')
                            ->from('todo_user')
                            ->whereColumn('todo_user.todo_id', 'todos.id')
                            ->where(function ($statusQuery) {
                                $statusQuery->where('todo_user.completed', false)
                                    ->orWhere('todo_user.status', '!=', 'completed');
                            });
                    });
            })
            ->with(['users:id,name', 'user:id,name'])
            ->chunkById(100, function ($todos): void {
                foreach ($todos as $todo) {
                    DB::transaction(function () use ($todo): void {
                        $assignments = DB::table('todo_user')
                            ->where('todo_id', $todo->id)
                            ->get();

                        foreach ($assignments as $assignment) {
                            if ($assignment->status === 'completed') {
                                continue;
                            }

                            $user = $todo->users->firstWhere('id', $assignment->user_id);
                            TodoHistory::create([
                                'todo_id' => $todo->id,
                                'actor_id' => null,
                                'actor_name' => 'System',
                                'affected_user_id' => $assignment->user_id,
                                'affected_user_name' => $user?->name ?? 'User',
                                'event_type' => 'status_changed',
                                'from_value' => $assignment->status ?: 'pending',
                                'to_value' => 'completed',
                            ]);
                        }

                        DB::table('todo_user')
                            ->where('todo_id', $todo->id)
                            ->update([
                                'status' => 'completed',
                                'completed' => true,
                                'updated_at' => now(),
                            ]);

                        if ($assignments->isEmpty() && $todo->user_id) {
                            TodoHistory::create([
                                'todo_id' => $todo->id,
                                'actor_id' => null,
                                'actor_name' => 'System',
                                'affected_user_id' => $todo->user_id,
                                'affected_user_name' => $todo->user?->name ?? 'User',
                                'event_type' => 'status_changed',
                                'from_value' => $todo->status ?: 'pending',
                                'to_value' => 'completed',
                            ]);
                        }

                        $todo->status = 'completed';
                        $todo->completed = true;
                        $todo->save();
                    });
                }
            });

        return self::SUCCESS;
    }
}
