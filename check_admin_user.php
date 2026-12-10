<?php
// Check/create admin@gmail.com with role=admin in DB
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

$email = 'admin@gmail.com';
$user = DB::table('users')->where('email', $email)->first();

if (!$user) {
    DB::table('users')->insert([
        'name'       => 'Admin',
        'email'      => $email,
        'password'   => Hash::make('admin123'),
        'role'       => 'admin',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    echo "CREATED: admin@gmail.com | role=admin | password=admin123\n";
} else {
    echo "EXISTS: id={$user->id} | email={$user->email} | role={$user->role} | blocked=" . ($user->is_blocked ? 'YES' : 'no') . "\n";
    if ($user->role !== 'admin') {
        DB::table('users')->where('email', $email)->update(['role' => 'admin', 'updated_at' => now()]);
        echo "FIXED: role updated to admin\n";
    }
    if ($user->is_blocked) {
        DB::table('users')->where('email', $email)->update(['is_blocked' => false, 'updated_at' => now()]);
        echo "UNBLOCKED\n";
    }
}

// Also show all admin-access users
$admins = DB::table('users')->whereIn('role', ['admin', 'staff', 'finance'])->get(['id','name','email','role','is_blocked']);
echo "\n--- Admin-access users ---\n";
foreach ($admins as $a) {
    echo "id={$a->id} | {$a->email} | role={$a->role} | blocked=" . ($a->is_blocked ? 'YES' : 'no') . "\n";
}
