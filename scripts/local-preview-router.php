<?php
/** Serve the local preview on loopback/LAN, never to public internet peers. */
$peer = $_SERVER['REMOTE_ADDR'] ?? '';
$parts = explode('.', $peer);
$local = $peer === '::1';
if (filter_var($peer, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
    $local = $parts[0] === '127' || $parts[0] === '10'
        || ($parts[0] === '192' && $parts[1] === '168')
        || ($parts[0] === '172' && (int) $parts[1] >= 16 && (int) $parts[1] <= 31)
        || ($parts[0] === '169' && $parts[1] === '254');
}
if (!$local) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'This preview is available on the local network only.';
    return true;
}
chdir(dirname(__DIR__).'/public');
return require dirname(__DIR__).'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
