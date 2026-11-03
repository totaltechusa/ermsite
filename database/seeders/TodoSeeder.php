<?php

namespace Database\Seeders;

use App\Models\Todo;
use App\Models\User;
use Illuminate\Database\Seeder;

class TodoSeeder extends Seeder
{
    public function run(): void
    {
        Todo::truncate();

        $abcUser = User::where('name', 'like', '%abc%')->first();
        if ($abcUser) {
            $t1 = Todo::create(['user_id' => $abcUser->id, 'title' => 'Verify powder brows certificate', 'completed' => true]);
            $t1->users()->sync([$abcUser->id]);
            $t2 = Todo::create(['user_id' => $abcUser->id, 'title' => 'Check KRWUV diploma submission', 'completed' => false]);
            $t2->users()->sync([$abcUser->id]);
            $t3 = Todo::create(['user_id' => $abcUser->id, 'title' => 'Send welcome message to user', 'completed' => true]);
            $t3->users()->sync([$abcUser->id]);
            $t4 = Todo::create(['user_id' => $abcUser->id, 'title' => 'Review insurance document', 'completed' => false]);
            $t4->users()->sync([$abcUser->id]);
        }

        $allUsers = User::all();
        foreach ($allUsers as $u) {
            if ($abcUser && $u->id === $abcUser->id) continue;

            $t1 = Todo::create(['user_id' => $u->id, 'title' => 'Check new user registrations', 'completed' => false]);
            $t1->users()->sync([$u->id]);
            $t2 = Todo::create(['user_id' => $u->id, 'title' => 'Approve submitted diplomas', 'completed' => true]);
            $t2->users()->sync([$u->id]);
            $t3 = Todo::create(['user_id' => $u->id, 'title' => 'Follow up with consultants', 'completed' => false]);
            $t3->users()->sync([$u->id]);
        }
    }
}

