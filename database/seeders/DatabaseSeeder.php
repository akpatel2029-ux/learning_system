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
        // Main Admin user — temporary password 'admin123'
        User::updateOrCreate(['email' => 'admin@learningcurve.com'], [
            'name'        => 'Main Admin',
            'password'    => Hash::make('admin123'),
            'role'        => 'admin',
            'position'    => 'Main Administrator',
            'department'  => 'Administration',
            'employee_id' => 'LC-ADM-001',
        ]);

        // Finance Team user — temporary credentials admin@gmail.com / admin
        User::updateOrCreate(['email' => 'admin@gmail.com'], [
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
