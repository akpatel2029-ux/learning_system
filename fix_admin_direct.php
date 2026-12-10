<?php
/**
 * Direct PostgreSQL fix — sets admin@gmail.com role=admin, password=admin
 * Run: php fix_admin_direct.php
 */
$host = 'dpg-dbv6jn8u01pc73cvlsf0-a.oregon-postgres.render.com';
$port = '5432';
$db   = 'db_mt56';
$user = 'db_mt56_user';
$pass = 'wcDzmgoffuZJTg1exS82NK4DWv5ZhXJZ';
$email = 'admin@gmail.com';

$dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=disable";
$logf = __DIR__ . '/admin_fix_out.txt';
file_put_contents($logf, "START " . date('H:i:s') . "\n");

try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    file_put_contents($logf, "DB Connected OK\n", FILE_APPEND);

    // bcrypt hash of 'admin' — rounds 12
    $hash = password_hash('admin', PASSWORD_BCRYPT, ['cost' => 12]);

    // Check if user exists
    $stmt = $pdo->prepare("SELECT id, email, role, is_blocked FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $update = $pdo->prepare("UPDATE users SET name='Admin', role='admin', password=?, is_blocked=false, deleted_at=NULL, updated_at=NOW() WHERE email=?");
        $update->execute([$hash, $email]);
        file_put_contents($logf, "UPDATED: $email role=admin password=admin\nOld role: " . $existing['role'] . "\n", FILE_APPEND);
    } else {
        $insert = $pdo->prepare("INSERT INTO users (name,email,password,role,is_blocked,created_at,updated_at) VALUES ('Admin',?,?,'admin',false,NOW(),NOW())");
        $insert->execute([$email, $hash]);
        file_put_contents($logf, "CREATED: $email role=admin password=admin\n", FILE_APPEND);
    }

    // Show all admin-access users
    $all = $pdo->query("SELECT id, name, email, role, is_blocked FROM users WHERE role IN ('admin','staff','finance') ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    file_put_contents($logf, "\n--- Admin-access users ---\n", FILE_APPEND);
    foreach ($all as $u) {
        file_put_contents($logf, "id={$u['id']} | {$u['email']} | role={$u['role']} | blocked=" . ($u['is_blocked'] ? 'YES' : 'no') . "\n", FILE_APPEND);
    }
    file_put_contents($logf, "\nDONE. Login: admin@gmail.com / admin\n", FILE_APPEND);

} catch (Exception $e) {
    file_put_contents($logf, "ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
}
