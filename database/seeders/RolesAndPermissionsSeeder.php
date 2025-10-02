<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'attendance.take',
            'attendance.generate-qr',
            'attendance.scan',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $admin = Role::firstOrCreate(['name' => 'admin']);
        $manager = Role::firstOrCreate(['name' => 'manager']);
        $teacher = Role::firstOrCreate(['name' => 'teacher']);
        $reception = Role::firstOrCreate(['name' => 'reception']);
        $student = Role::firstOrCreate(['name' => 'student']);
        $guardian = Role::firstOrCreate(['name' => 'guardian']);

        $admin->givePermissionTo($permissions);
        $manager->givePermissionTo(['attendance.take', 'attendance.generate-qr']);
        $teacher->givePermissionTo(['attendance.take', 'attendance.generate-qr']);
        $reception->givePermissionTo(['attendance.take', 'attendance.generate-qr']);
        $student->givePermissionTo(['attendance.scan']);
        $guardian->syncPermissions([]);
    }
}
