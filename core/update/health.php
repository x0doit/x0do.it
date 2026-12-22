<?php

// Legacy diagnostic entry point; normal updates use the web health probe.

if (PHP_SAPI !== 'cli') exit;
define('UPDATE_HEALTH_PROBE', true);
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
$level = ob_get_level();
ob_start();
require dirname(__DIR__, 2) . '/index.php';
while (ob_get_level() > $level + 1) ob_end_flush();
$result = json_decode(ob_get_clean(), true);
if (!is_array($result) || !is_string($result['content'] ?? null) || trim($result['content']) === '') exit(1);
echo 'OK';
