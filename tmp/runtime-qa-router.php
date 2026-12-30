<?php
if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/__runtime_qa') {
    header('Content-Type: application/json');
    $status = function_exists('opcache_get_status') ? opcache_get_status(false) : false;
    echo json_encode(['enabled' => (bool) ($status['opcache_enabled'] ?? false), 'cached_scripts' => $status['opcache_statistics']['num_cached_scripts'] ?? 0]);
    return true;
}
require __DIR__.'/../server.php';
