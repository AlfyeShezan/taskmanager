<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Project permissions
            'view projects', 'create projects', 'edit projects', 'delete projects',
            'manage project members',
            // Task permissions
            'view tasks', 'create tasks', 'edit tasks', 'delete tasks', 'assign tasks',
            // User permissions
            'view users', 'create users', 'edit users', 'delete users', 'manage roles',
            // Report permissions
            'view reports', 'view all reports',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Admin - akses penuh
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $adminRole->givePermissionTo(Permission::all());

        // Member - akses terbatas
        $memberRole = Role::firstOrCreate(['name' => 'member']);
        $memberRole->givePermissionTo([
            'view projects', 'create projects', 'edit projects',
            'view tasks', 'create tasks', 'edit tasks',
            'view reports',
        ]);
    }
}
