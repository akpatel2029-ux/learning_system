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

            // 1. admin@gmail.com / admin -> opens 4-screen Admin Panel Select
            $this->upsertUser('admin@gmail.com', [
                'name'        => 'Admin',
                'password'    => Hash::make('admin'),
                'role'        => 'admin',
                'is_blocked'  => false,
                'position'    => 'System Administrator',
                'department'  => 'Administration',
                'employee_id' => 'LC-ADM-000',
            ]);

            // 2. adminweb@gmail.com / admin123 -> opens Main Admin Panel directly
            $this->upsertUser('adminweb@gmail.com', [
                'name'        => 'Main Admin',
                'password'    => Hash::make('admin123'),
                'role'        => 'admin',
                'is_blocked'  => false,
                'position'    => 'Main Administrator',
                'department'  => 'Administration',
                'employee_id' => 'LC-ADM-001',
            ]);

            // 3. admin@fi.com / admin -> opens Finance Department directly
            $this->upsertUser('admin@fi.com', [
                'name'        => 'Finance Team',
                'password'    => Hash::make('admin'),
                'role'        => 'finance',
                'is_blocked'  => false,
                'position'    => 'Finance Officer',
                'department'  => 'Finance & Accounts',
                'employee_id' => 'LC-FIN-001',
            ]);
        }
    }

    private function upsertUser(string $email, array $attrs): void
    {
        $exists = DB::table('users')->where('email', $email)->first();
        if ($exists) {
            DB::table('users')->where('email', $email)->update(array_merge($attrs, [
                'updated_at' => now(),
            ]));
        } else {
            DB::table('users')->insert(array_merge($attrs, [
                'email'      => $email,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }

    public function down(): void
    {
        // Preserve user accounts on rollback
    }
};
