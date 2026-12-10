<?php
/**
 * Check users via Render PostgreSQL — tries multiple SSL modes
 */
$host = 'dpg-dbv6jn8u01pc73cvlsf0-a.oregon-postgres.render.com';
$port = '5432';
$db   = 'db_mt56';
$user = 'db_mt56_user';
$pass = 'wcDzmgoffuZJTg1exS82NK4DWv5ZhXJZ';
$logf = __DIR__ . '/db_check_out.txt';

file_put_contents($logf, "START " . date('H:i:s') . "\n");

$sslmodes = ['require', 'disable', 'allow', 'prefer'];
$pdo = null;
foreach ($sslmodes as $ssl) {
    try {
        $dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=$ssl";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 10,
        ]);
        file_put_contents($logf, "Connected with sslmode=$ssl\n", FILE_APPEND);
        break;
    } catch (Exception $e) {
        file_put_contents($logf, "sslmode=$ssl FAIL: " . $e->getMessage() . "\n", FILE_APPEND);
        $pdo = null;
    }
}

if (!$pdo) {
    file_put_contents($logf, "ALL SSL MODES FAILED\n", FILE_APPEND);
    exit(1);
}

// List admin users
$rows = $pdo->query("SELECT id, email, role, is_blocked FROM users WHERE role IN ('admin','staff','finance') ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    file_put_contents($logf, "id={$r['id']} email={$r['email']} role={$r['role']} blocked={$r['is_blocked']}\n", FILE_APPEND);
}

// Fix admin@gmail.com
$hash = password_hash('admin', PASSWORD_BCRYPT, ['cost' => 10]);
$exists = $pdo->prepare("SELECT id FROM users WHERE email=?");
$exists->execute(['admin@gmail.com']);
$row = $exists->fetch();
if ($row) {
    $pdo->prepare("UPDATE users SET role='admin', password=?, is_blocked=false, updated_at=NOW() WHERE email=?")->execute([$hash, 'admin@gmail.com']);
    file_put_contents($logf, "UPDATED admin@gmail.com role=admin\n", FILE_APPEND);
} else {
    $pdo->prepare("INSERT INTO users(name,email,password,role,is_blocked,created_at,updated_at) VALUES('Admin','admin@gmail.com',?,'admin',false,NOW(),NOW())")->execute([$hash]);
    file_put_contents($logf, "CREATED admin@gmail.com role=admin\n", FILE_APPEND);
}
file_put_contents($logf, "DONE\n", FILE_APPEND);
