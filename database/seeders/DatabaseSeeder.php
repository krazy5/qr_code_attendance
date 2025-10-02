<?php

namespace Database\Seeders;

use App\Models\ClassGroup;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;


class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // First, run the seeder that creates all the necessary roles
        $this->call(RolesAndPermissionsSeeder::class);

        // Common password for all demo users
        $password = Hash::make('password');

        // --- Create Staff Users ---
        $adminUser = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => $password,
        ]);
        $adminUser->assignRole('admin');
        
        $managerUser = User::factory()->create([
            'name' => 'Manager User',
            'email' => 'manager@example.com',
            'password' => $password,
        ]);
        $managerUser->assignRole('manager');

        $teacherUser = User::factory()->create([
            'name' => 'Teacher User',
            'email' => 'teacher@example.com',
            'password' => $password,
        ]);
        $teacherUser->assignRole('teacher');
        
        $receptionUser = User::factory()->create([
            'name' => 'Reception User',
            'email' => 'reception@example.com',
            'password' => $password,
        ]);
        $receptionUser->assignRole('reception');

        // --- Create a Class Group for the Student ---
        $classGroup = ClassGroup::factory()->create(['name' => 'Grade 10 - A']);

        // Attach the teacher to the class group
        $teacherUser->classGroups()->attach($classGroup->id, [
            'staff_role' => 'teacher',
            'assigned_at' => now(),
        ]);

        // --- Create Student User and Link to Student Profile ---
        $studentUser = User::factory()->create([
            'name' => 'Test Student',
            'email' => 'student@example.com',
            'password' => $password,
        ]);
        $studentUser->assignRole('student');
        
        $studentProfile = Student::factory()->create([
            'user_id' => $studentUser->id,
            'name' => $studentUser->name,
            'email' => $studentUser->email,
            'class_group_id' => $classGroup->id,
        ]);

        // --- Create Guardian User and Link to Guardian Profile ---
        $guardianUser = User::factory()->create([
            'name' => 'Test Guardian',
            'email' => 'guardian@example.com',
            'password' => $password,
        ]);
        $guardianUser->assignRole('guardian');

        $guardianProfile = Guardian::factory()->create([
            'user_id' => $guardianUser->id,
            'name' => $guardianUser->name,
            'email' => $guardianUser->email,
        ]);
        
        // --- Link the Student and Guardian together ---
        $studentProfile->guardians()->attach($guardianProfile->id, ['relation' => 'Father']);
    }
}
