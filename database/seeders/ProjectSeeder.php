<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskLabel;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $admin  = User::where('email', 'admin@taskmanager.com')->first();
        $budi   = User::where('email', 'budi@example.com')->first();
        $sari   = User::where('email', 'sari@example.com')->first();
        $andi   = User::where('email', 'andi@example.com')->first();
        $nina   = User::where('email', 'nina@example.com')->first();

        // Project 1: Website Redesign
        $project1 = Project::create([
            'name'        => 'Website Redesign',
            'description' => 'Redesign website perusahaan dengan tampilan modern dan responsif',
            'color'       => '#3B82F6',
            'status'      => 'active',
            'owner_id'    => $admin->id,
            'deadline'    => now()->addMonths(2)->toDateString(),
        ]);

        $project1->members()->attach([
            $admin->id => ['role' => 'owner', 'joined_at' => now()],
            $budi->id  => ['role' => 'manager', 'joined_at' => now()],
            $sari->id  => ['role' => 'member', 'joined_at' => now()],
            $andi->id  => ['role' => 'member', 'joined_at' => now()],
        ]);

        // Labels untuk project 1
        $labels1 = [
            TaskLabel::create(['name' => 'Frontend', 'color' => '#3B82F6', 'project_id' => $project1->id]),
            TaskLabel::create(['name' => 'Backend',  'color' => '#10B981', 'project_id' => $project1->id]),
            TaskLabel::create(['name' => 'Design',   'color' => '#8B5CF6', 'project_id' => $project1->id]),
            TaskLabel::create(['name' => 'Bug',      'color' => '#EF4444', 'project_id' => $project1->id]),
        ];

        // Tasks untuk project 1
        $tasks1 = [
            ['title' => 'Wireframe halaman utama',     'status' => 'done',        'priority' => 'high',   'assigned_to' => $sari->id,  'position' => 1],
            ['title' => 'Design sistem UI',             'status' => 'done',        'priority' => 'high',   'assigned_to' => $sari->id,  'position' => 2],
            ['title' => 'Implementasi header & navbar', 'status' => 'in_progress', 'priority' => 'medium', 'assigned_to' => $andi->id,  'position' => 1],
            ['title' => 'Halaman produk responsif',     'status' => 'in_progress', 'priority' => 'high',   'assigned_to' => $budi->id,  'position' => 2],
            ['title' => 'Integrasi API produk',         'status' => 'todo',        'priority' => 'medium', 'assigned_to' => $budi->id,  'position' => 1],
            ['title' => 'Halaman about us',             'status' => 'todo',        'priority' => 'low',    'assigned_to' => $andi->id,  'position' => 2],
            ['title' => 'Optimasi performa loading',    'status' => 'review',      'priority' => 'high',   'assigned_to' => $budi->id,  'position' => 1],
            ['title' => 'Testing lintas browser',       'status' => 'todo',        'priority' => 'medium', 'assigned_to' => null,        'position' => 3],
        ];

        foreach ($tasks1 as $taskData) {
            $task = Task::create([
                ...$taskData,
                'project_id' => $project1->id,
                'created_by' => $admin->id,
                'deadline'   => now()->addDays(rand(5, 30))->toDateString(),
                'estimated_hours' => rand(2, 16),
                'completed_at' => $taskData['status'] === 'done' ? now() : null,
            ]);

            // Assign random labels
            if (!empty($labels1)) {
                $task->labels()->attach(
                    collect($labels1)->random(rand(1, 2))->pluck('id')->toArray()
                );
            }
        }

        // Project 2: Mobile App
        $project2 = Project::create([
            'name'        => 'Mobile App Development',
            'description' => 'Pengembangan aplikasi mobile untuk iOS dan Android',
            'color'       => '#10B981',
            'status'      => 'active',
            'owner_id'    => $budi->id,
            'deadline'    => now()->addMonths(3)->toDateString(),
        ]);

        $project2->members()->attach([
            $budi->id  => ['role' => 'owner',   'joined_at' => now()],
            $admin->id => ['role' => 'viewer',   'joined_at' => now()],
            $nina->id  => ['role' => 'member',   'joined_at' => now()],
            $andi->id  => ['role' => 'manager',  'joined_at' => now()],
        ]);

        $labels2 = [
            TaskLabel::create(['name' => 'iOS',      'color' => '#6366F1', 'project_id' => $project2->id]),
            TaskLabel::create(['name' => 'Android',  'color' => '#22C55E', 'project_id' => $project2->id]),
            TaskLabel::create(['name' => 'API',      'color' => '#F59E0B', 'project_id' => $project2->id]),
            TaskLabel::create(['name' => 'Testing',  'color' => '#EC4899', 'project_id' => $project2->id]),
        ];

        $tasks2 = [
            ['title' => 'Setup project React Native',   'status' => 'done',        'priority' => 'high',   'assigned_to' => $andi->id, 'position' => 1],
            ['title' => 'Autentikasi dengan JWT',       'status' => 'in_progress', 'priority' => 'urgent', 'assigned_to' => $budi->id, 'position' => 1],
            ['title' => 'Layar login & registrasi',     'status' => 'done',        'priority' => 'high',   'assigned_to' => $nina->id, 'position' => 2],
            ['title' => 'Dashboard utama',              'status' => 'in_progress', 'priority' => 'high',   'assigned_to' => $nina->id, 'position' => 2],
            ['title' => 'Push notifications',           'status' => 'todo',        'priority' => 'medium', 'assigned_to' => $andi->id, 'position' => 1],
            ['title' => 'Offline mode dengan SQLite',   'status' => 'todo',        'priority' => 'medium', 'assigned_to' => $budi->id, 'position' => 2],
        ];

        foreach ($tasks2 as $taskData) {
            Task::create([
                ...$taskData,
                'project_id'  => $project2->id,
                'created_by'  => $budi->id,
                'deadline'    => now()->addDays(rand(10, 60))->toDateString(),
                'estimated_hours' => rand(4, 24),
                'completed_at' => $taskData['status'] === 'done' ? now() : null,
            ]);
        }

        $this->command->info('Project seeder selesai!');
    }
}
