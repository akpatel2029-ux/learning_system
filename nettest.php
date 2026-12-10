<?php
$c = curl_init('https://api.github.com/rate_limit');
curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 10]);
$r = curl_exec($c);
file_put_contents(__DIR__ . '/nettest.txt',
    "errno=" . curl_errno($c) . " err=" . curl_error($c) . "\nresp=" . substr((string)$r, 0, 200) . "\n");
