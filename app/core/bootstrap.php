<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__, 2));
$GLOBALS['config'] = require BASE_PATH . '/config/config.php';

require __DIR__ . '/helpers.php';
require __DIR__ . '/i18n.php';
require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/models.php';

date_default_timezone_set(config('timezone', 'Asia/Kuala_Lumpur'));
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

if (PHP_SAPI !== 'cli') {
    // Pengepala keselamatan
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; frame-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");

    // Sesi selamat
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_name('EPOLISI_SID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();

    set_exception_handler(function (Throwable $t) {
        error_log('[ePolisi] ' . $t);
        if (!headers_sent()) http_response_code(500);
        echo '<!DOCTYPE html><html lang="' . lang() . '"><meta charset="utf-8"><title>' . te('Ralat') . '</title>'
           . '<body style="font-family:Segoe UI,sans-serif;background:#EEF1F5;display:grid;place-items:center;height:100vh;margin:0">'
           . '<div style="background:#fff;padding:32px 40px;border-radius:14px;max-width:520px;box-shadow:0 8px 30px rgba(0,0,0,.08)">'
           . '<h2 style="color:#0B2545;margin-top:0">' . te('Ralat sistem') . '</h2><p>' . te('Maaf, berlaku ralat yang tidak dijangka. Sila cuba lagi atau hubungi pentadbir sistem.') . '</p>'
           . '<a href="index.php" style="color:#2F80ED">' . te('Kembali ke laman utama') . '</a></div></body></html>';
    });
}
