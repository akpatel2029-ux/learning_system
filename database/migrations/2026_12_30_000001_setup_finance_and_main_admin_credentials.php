<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (Schema::hasTable('users')) {
            if (!Schema::hasColumn('users', 'department')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('department', 120)->nullable()->after('position');
                });
            }
            if (!Schema::hasColumn('users', 'employee_id')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('employee_id', 60)->nullable()->after('department');
                });
            }
            if (!Schema::hasColumn('users', 'avatar')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('avatar', 255)->nullable()->after('employee_id');
                });
            }

            // Ensure Main Admin exists with temporary password 'admin123'
            $mainAdminEmail = 'admin@learningcurve.com';
            $mainAdmin = DB::table('users')->where('email', $mainAdminEmail)->first();
            if ($mainAdmin) {
                DB::table('users')->where('email', $mainAdminEmail)->update([
                    'role'       => 'admin',
                    'password'   => Hash::make('admin123'),
                    'is_blocked' => false,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('users')->insert([
                    'name'        => 'Main Admin',
                    'email'       => $mainAdminEmail,
                    'password'    => Hash::make('admin123'),
                    'role'        => 'admin',
                    'is_blocked'  => false,
                    'position'    => 'Main Administrator',
                    'department'  => 'Administration',
                    'employee_id' => 'LC-ADM-001',
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }

            // Ensure Finance Team temporary credentials (admin@gmail.com / admin)
            $financeEmail = 'admin@gmail.com';
            $financeUser = DB::table('users')->where('email', $financeEmail)->first();
            if ($financeUser) {
                DB::table('users')->where('email', $financeEmail)->update([
                    'name'        => 'Finance Team',
                    'role'        => 'finance',
                    'password'    => Hash::make('admin'),
                    'is_blocked'  => false,
                    'position'    => 'Finance Officer',
                    'department'  => 'Finance & Accounts',
                    'employee_id' => $financeUser->employee_id ?? 'LC-FIN-001',
                    'updated_at'  => now(),
                ]);
            } else {
                DB::table('users')->insert([
                    'name'        => 'Finance Team',
                    'email'       => $financeEmail,
                    'password'    => Hash::make('admin'),
                    'role'        => 'finance',
                    'is_blocked'  => false,
                    'position'    => 'Finance Officer',
                    'department'  => 'Finance & Accounts',
                    'employee_id' => 'LC-FIN-001',
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Preserve user accounts on rollback
    }
};
