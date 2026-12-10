<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (!Schema::hasTable('users')) return;

        $email = 'admin@gmail.com';
        $hash  = Hash::make('admin');

        $cols = Schema::getColumnListing('users');

        $data = [
            'name'       => 'Admin',
            'role'       => 'admin',
            'password'   => $hash,
            'is_blocked' => false,
            'updated_at' => now(),
        ];

        if (in_array('deleted_at',   $cols)) $data['deleted_at']   = null;
        if (in_array('position',     $cols)) $data['position']     = 'System Administrator';
        if (in_array('department',   $cols)) $data['department']   = 'Administration';
        if (in_array('employee_id',  $cols)) $data['employee_id']  = 'LC-ADM-000';

        $existing = DB::table('users')->where('email', $email)->first();

        if ($existing) {
            DB::table('users')->where('email', $email)->update($data);
        } else {
            $data['email']      = $email;
            $data['created_at'] = now();
            DB::table('users')->insert($data);
        }
    }

    public function down(): void {}
};
