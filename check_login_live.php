<?php
$logf = __DIR__ . '/login_test_out.txt';
$ckf  = 'C:/Windows/Temp/lc_test_cookies.txt';
file_put_contents($logf, "START " . date('H:i:s') . "\n");

// Step 1: GET login page — capture cookies + CSRF
$ch = curl_init('https://learning-curve-lj.onrender.com/login');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 25,
    CURLOPT_COOKIEJAR      => $ckf,
    CURLOPT_COOKIEFILE     => $ckf,
    CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
]);
$html = curl_exec($ch);
$err  = curl_error($ch);
curl_close($ch);

if ($err) { file_put_contents($logf, "CURL ERR: $err\n", FILE_APPEND); exit(1); }

preg_match('/name="_token"\s+value="([^"]+)"/', $html, $m);
$csrf = $m[1] ?? '';
file_put_contents($logf, "CSRF: " . ($csrf ? substr($csrf,0,20).'...' : 'NOT FOUND') . "\n", FILE_APPEND);

if (!$csrf) {
    file_put_contents($logf, "HTML snippet: " . substr(strip_tags($html), 0, 500) . "\n", FILE_APPEND);
    exit(1);
}

// Step 2: POST login
$ch2 = curl_init('https://learning-curve-lj.onrender.com/login');
curl_setopt_array($ch2, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query([
        '_token'   => $csrf,
        'email'    => 'admin@gmail.com',
        'password' => 'admin',
    ]),
    CURLOPT_TIMEOUT        => 25,
    CURLOPT_COOKIEJAR      => $ckf,
    CURLOPT_COOKIEFILE     => $ckf,
    CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_HEADER         => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_HTTPHEADER     => [
        'Referer: https://learning-curve-lj.onrender.com/login',
        'Origin: https://learning-curve-lj.onrender.com',
        'Content-Type: application/x-www-form-urlencoded',
        'Accept: text/html,application/xhtml+xml',
        'X-Requested-With: XMLHttpRequest',
    ],
]);
$resp = curl_exec($ch2);
$info = curl_getinfo($ch2);
$err2 = curl_error($ch2);
curl_close($ch2);

if ($err2) { file_put_contents($logf, "CURL ERR2: $err2\n", FILE_APPEND); exit(1); }

$hsize   = $info['header_size'];
$headers = substr($resp, 0, $hsize);
$body    = substr($resp, $hsize);

preg_match('/Location: ([^\r\n]+)/i', $headers, $loc);
preg_match_all('/(Invalid email|Invalid|belongs to|blocked|panel-select|dashboard|welcome|admin)/i', $body, $matches);

file_put_contents($logf, "HTTP: " . $info['http_code'] . "\n", FILE_APPEND);
file_put_contents($logf, "Redirect: " . trim($loc[1] ?? 'none') . "\n", FILE_APPEND);
file_put_contents($logf, "Body matches: " . implode(', ', array_unique($matches[0])) . "\n", FILE_APPEND);
file_put_contents($logf, "Body snippet: " . substr(strip_tags($body), 0, 400) . "\n", FILE_APPEND);
file_put_contents($logf, "DONE\n", FILE_APPEND);
