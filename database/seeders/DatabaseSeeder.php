<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Course;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Database\Seeders\BcaSeeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. admin@gmail.com / admin -> 4-screen Admin Panel Select
        User::updateOrCreate(['email' => 'admin@gmail.com'], [
            'name'        => 'Admin',
            'password'    => Hash::make('admin'),
            'role'        => 'admin',
            'position'    => 'System Administrator',
            'department'  => 'Administration',
            'employee_id' => 'LC-ADM-000',
        ]);

        // 2. adminweb@gmail.com / admin123 -> Main Admin Panel directly
        User::updateOrCreate(['email' => 'adminweb@gmail.com'], [
            'name'        => 'Main Admin',
            'password'    => Hash::make('admin123'),
            'role'        => 'admin',
            'position'    => 'Main Administrator',
            'department'  => 'Administration',
            'employee_id' => 'LC-ADM-001',
        ]);

        // 3. admin@fi.com / admin -> Finance Department directly
        User::updateOrCreate(['email' => 'admin@fi.com'], [
            'name'        => 'Finance Team',
            'password'    => Hash::make('admin'),
            'role'        => 'finance',
            'position'    => 'Finance Officer',
            'department'  => 'Finance & Accounts',
            'employee_id' => 'LC-FIN-001',
        ]);

        $this->call(BcaSeeder::class);
        $this->call(QuestionSeeder::class);
    }
}
