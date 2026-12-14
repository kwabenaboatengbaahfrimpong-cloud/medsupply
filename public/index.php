<?php
declare(strict_types=1);
// AI contribution: Codex generated the HTTP entry point and session configuration.
require dirname(__DIR__) . '/app/bootstrap.php';
header('Content-Security-Policy: default-src \'self\'; base-uri \'none\'; frame-ancestors \'none\'; form-action \'self\' https://checkout.paystack.com');
header('Referrer-Policy: same-origin');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
// The app has query-string routes only. A front-controller fallback must not
// serve the catalogue for unrelated paths or paths that resemble private files.
if (($_SERVER['PATH_INFO'] ?? '') !== '') {
    http_response_code(404);
    exit('Page not found.');
}
ini_set('session.use_strict_mode', '1');
session_name('MEDSUPPLYSESSID');
$mount = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'), '/');
// Allows a user-directory mount such as /~kwame.boateng/medsupply
if (!preg_match('#^(?:/[A-Za-z0-9_~-][A-Za-z0-9._~-]*)*$#D', $mount)) $mount = '';
$publicBase = getenv('MEDSUPPLY_PUBLIC_BASE_URL') ?: (getenv('MEDSUPPLY_PUBLIC_ORIGIN') ?: '');
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || str_starts_with($publicBase, 'https://');
session_set_cookie_params(['path' => $mount . '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $secure]);
session_start();
try {
    $controller = new MedSupply\Controllers\ShopController(new MedSupply\Models\Store(database()));
    $controller->run();
} catch (Throwable $exception) {
    error_log('MedSupply request failed: ' . get_class($exception));
    http_response_code(500);
    echo 'MedSupply couldn’t load. Please try again shortly.';
}
