<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        // Make admin@gmail.com a full Main Admin (role=admin)
        // so ALL 4 panels (Main Admin, Staff, Finance, Technical) are accessible
        $email = 'admin@gmail.com';
        $exists = DB::table('users')->where('email', $email)->first();

        if ($exists) {
            DB::table('users')->where('email', $email)->update([
                'name'        => 'Admin',
                'role'        => 'admin',
                'password'    => Hash::make('admin123'),
                'is_blocked'  => false,
                'position'    => 'Main Administrator',
                'department'  => 'Administration',
                'employee_id' => 'LC-ADM-002',
                'updated_at'  => now(),
            ]);
        } else {
            DB::table('users')->insert([
                'name'        => 'Admin',
                'email'       => $email,
                'password'    => Hash::make('admin123'),
                'role'        => 'admin',
                'is_blocked'  => false,
                'position'    => 'Main Administrator',
                'department'  => 'Administration',
                'employee_id' => 'LC-ADM-002',
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }
    }

    public function down(): void {}
};
