<?php
/**
 * Find Render service and trigger deploy via Render API
 * Needs RENDER_API_KEY — get from Render Dashboard > Account Settings > API Keys
 *
 * Usage: php trigger_render_deploy.php YOUR_API_KEY
 */
$logf = __DIR__ . '/render_deploy_out.txt';
file_put_contents($logf, "START " . date('H:i:s') . "\n");

$apiKey = $argv[1] ?? '';
if (!$apiKey) {
    file_put_contents($logf, "Usage: php trigger_render_deploy.php YOUR_RENDER_API_KEY\n", FILE_APPEND);
    exit(1);
}

function renderApi(string $url, string $apiKey, string $method = 'GET', ?array $body = null): array {
    $ch = curl_init($url);
    $headers = ["Authorization: Bearer $apiKey", "Accept: application/json"];
    if ($body !== null) {
        $headers[] = "Content-Type: application/json";
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $r = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($err) return ['error' => $err];
    return json_decode($r, true) ?? ['raw' => $r];
}

// List services
$services = renderApi("https://api.render.com/v1/services?limit=20", $apiKey);
file_put_contents($logf, "Services response:\n", FILE_APPEND);

$targetId = null;
if (isset($services['services']) || is_array($services)) {
    $list = $services['services'] ?? $services;
    foreach ($list as $svc) {
        $s = $svc['service'] ?? $svc;
        $name = $s['name'] ?? $s['slug'] ?? '?';
        $id   = $s['id'] ?? '?';
        file_put_contents($logf, "  id=$id name=$name\n", FILE_APPEND);
        if (str_contains(strtolower($name), 'learning') || str_contains(strtolower($name), 'curve') || str_contains(strtolower($id), 'lj')) {
            $targetId = $id;
        }
    }
}

if (!$targetId) {
    file_put_contents($logf, "No matching service found. Full response: " . substr(json_encode($services), 0, 500) . "\n", FILE_APPEND);
    exit(1);
}

file_put_contents($logf, "Triggering deploy for: $targetId\n", FILE_APPEND);
$deploy = renderApi("https://api.render.com/v1/services/$targetId/deploys", $apiKey, 'POST', []);
file_put_contents($logf, "Deploy result: " . json_encode($deploy) . "\n", FILE_APPEND);
file_put_contents($logf, "DONE\n", FILE_APPEND);
