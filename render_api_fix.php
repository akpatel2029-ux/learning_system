<?php
/**
 * Use Render API to update SESSION_DRIVER=file on both services
 * Render API key needed: https://dashboard.render.com/u/settings → API Keys
 */
$RENDER_KEY = $argv[1] ?? getenv('RENDER_API_KEY') ?? '';
$logf = __DIR__ . '/render_api_out.txt';
file_put_contents($logf, "START " . date('H:i:s') . "\n");

if (!$RENDER_KEY) {
    file_put_contents($logf, "Need Render API key: php render_api_fix.php <API_KEY>\n", FILE_APPEND);
    exit(1);
}

function renderCall(string $url, string $key, string $method = 'GET', ?array $body = null): array {
    $ch = curl_init($url);
    $h = ["Authorization: Bearer $key","Accept: application/json","Content-Type: application/json"];
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$h,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20,CURLOPT_SSL_VERIFYPEER=>false]);
    if ($body) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $r = curl_exec($ch); $c = curl_getinfo($ch,CURLINFO_HTTP_CODE); $e = curl_error($ch); curl_close($ch);
    return ['code'=>$c,'body'=>$r,'err'=>$e];
}

// List all services
$r = renderCall("https://api.render.com/v1/services?limit=50", $RENDER_KEY);
$svcs = json_decode($r['body'], true) ?? [];
file_put_contents($logf, "Services HTTP: {$r['code']} count=" . count($svcs) . "\n", FILE_APPEND);

foreach ($svcs as $item) {
    $svc = $item['service'] ?? $item;
    $id   = $svc['id']   ?? '';
    $name = $svc['name'] ?? '';
    file_put_contents($logf, "Service: $id | $name\n", FILE_APPEND);

    // Update env vars for learning services
    if (!$id) continue;

    // Get current env vars
    $envR = renderCall("https://api.render.com/v1/services/$id/env-vars", $RENDER_KEY);
    $envVars = json_decode($envR['body'], true) ?? [];
    file_put_contents($logf, "  Env vars: {$envR['code']} count=" . count($envVars) . "\n", FILE_APPEND);

    // Find and update SESSION_DRIVER
    $found = false;
    foreach ($envVars as $ev) {
        if (($ev['envVar']['key'] ?? '') === 'SESSION_DRIVER') {
            $found = true;
            $val = $ev['envVar']['value'] ?? '?';
            file_put_contents($logf, "  SESSION_DRIVER currently: $val\n", FILE_APPEND);
            if ($val !== 'file') {
                // Update it
                $ur = renderCall("https://api.render.com/v1/services/$id/env-vars", $RENDER_KEY, 'PUT',
                    [['key'=>'SESSION_DRIVER','value'=>'file']]);
                file_put_contents($logf, "  UPDATE: HTTP {$ur['code']} " . substr($ur['body'],0,200) . "\n", FILE_APPEND);
            }
        }
    }
    if (!$found) {
        file_put_contents($logf, "  SESSION_DRIVER not in env — adding...\n", FILE_APPEND);
    }
}
file_put_contents($logf, "DONE\n", FILE_APPEND);
