<?php
/**
 * Trigger Render deploy via API
 * Usage: php render_trigger.php <RENDER_API_KEY>
 * Get API key from: https://dashboard.render.com/u/settings → API Keys
 */
$apiKey = $argv[1] ?? getenv('RENDER_API_KEY') ?? '';
$logf   = __DIR__ . '/render_trigger_out.txt';

file_put_contents($logf, "START " . date('H:i:s') . "\n");

if (!$apiKey) {
    file_put_contents($logf, "ERROR: No API key. Usage: php render_trigger.php YOUR_API_KEY\n", FILE_APPEND);
    exit(1);
}

function renderCall(string $url, string $key, string $method = 'GET', ?array $body = null): array {
    $ch = curl_init($url);
    $headers = ["Authorization: Bearer $key", "Accept: application/json", "Content-Type: application/json"];
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $r = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($err) return ['error' => $err];
    $d = json_decode($r, true);
    return is_array($d) ? $d : ['raw' => $r];
}

// List all services
$svcs = renderCall("https://api.render.com/v1/services?limit=50&type=web_service", $apiKey);
file_put_contents($logf, "Services count: " . count($svcs) . "\n", FILE_APPEND);

$triggered = 0;
foreach ($svcs as $item) {
    $svc = $item['service'] ?? $item;
    $id   = $svc['id']   ?? '';
    $name = $svc['name'] ?? $svc['slug'] ?? '?';
    file_put_contents($logf, "Found: $id | $name\n", FILE_APPEND);

    // Deploy both learning services
    if (str_contains(strtolower($name), 'learning') || str_contains(strtolower($name), 'curve') || str_contains(strtolower($name), 'system')) {
        $deploy = renderCall("https://api.render.com/v1/services/$id/deploys", $apiKey, 'POST', ['clearCache' => 'do_not_clear']);
        file_put_contents($logf, "DEPLOY triggered for $name: " . json_encode($deploy) . "\n", FILE_APPEND);
        $triggered++;
    }
}

if ($triggered === 0) {
    // Deploy all web services if no match found
    foreach ($svcs as $item) {
        $svc = $item['service'] ?? $item;
        $id  = $svc['id'] ?? '';
        if (!$id) continue;
        $deploy = renderCall("https://api.render.com/v1/services/$id/deploys", $apiKey, 'POST', ['clearCache' => 'do_not_clear']);
        file_put_contents($logf, "DEPLOY all: " . ($svc['name'] ?? '?') . " → " . json_encode($deploy) . "\n", FILE_APPEND);
        $triggered++;
    }
}

file_put_contents($logf, "DONE — triggered $triggered deploys\n", FILE_APPEND);
