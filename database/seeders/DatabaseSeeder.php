<?php

namespace Database\Seeders;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        // Create demo user
        $user = User::create([
            'name' => 'Demo User',
            'email' => 'demo@example.com',
            'password' => Hash::make('password'),
        ]);

        // Create sample tasks
        $tasks = [
            ['title' => 'Design homepage', 'description' => 'Create wireframes for the homepage', 'status' => Task::STATUS_BACKLOG],
            ['title' => 'Setup database', 'description' => 'Create database schema and migrations', 'status' => Task::STATUS_IN_PROGRESS],
            ['title' => 'API authentication', 'description' => 'Implement JWT token authentication', 'status' => Task::STATUS_REVIEW],
            ['title' => 'Deploy to production', 'description' => 'Setup CI/CD pipeline', 'status' => Task::STATUS_DONE],
            ['title' => 'Write documentation', 'description' => 'Create user and API documentation', 'status' => Task::STATUS_BACKLOG],
            ['title' => 'Testing', 'description' => 'Write unit and feature tests', 'status' => Task::STATUS_IN_PROGRESS],
        ];

        foreach ($tasks as $index => $taskData) {
            Task::create(array_merge($taskData, [
                'user_id' => $user->id,
                'order' => $index + 1
            ]));
        }
    }
}