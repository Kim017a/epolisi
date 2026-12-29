<?php
/**
 * ePolisi — Front controller.
 * Semua permintaan melalui fail ini: index.php?r=<laluan>
 */
require __DIR__ . '/app/core/bootstrap.php';

try {
    db();
} catch (PDOException $ex) {
    error_log('[ePolisi] DB: ' . $ex->getMessage());
    http_response_code(503);
    require BASE_PATH . '/app/views/errors/db.php';
    exit;
}

check_idle();
purge_old_notifications();

$routes = require BASE_PATH . '/app/routes.php';
$r = is_string($_GET['r'] ?? null) ? $_GET['r'] : '';

if ($r === '') redirect(home_route(current_user()));
if (!isset($routes[$r])) abort(404);

[$file, $fn, $access] = $routes[$r];
$method = $routes[$r][3] ?? 'ANY';

// CSRF untuk SEMUA permintaan POST
if (is_post()) csrf_verify();
elseif ($method === 'POST') abort(405);

// Kawalan akses berasaskan peranan (RBAC)
if ($access === 'public') {
    // tiada sekatan (cth. tukar bahasa)
} elseif ($access === 'guest') {
    if (current_user()) redirect(home_route(current_user()));
} else {
    $u = current_user();
    if (!$u) {
        flash('warning', t('Sila log masuk untuk meneruskan.'));
        redirect('login');
    }
    $allowed = match ($access) {
        'any'   => true,
        'staff' => is_staff_role($u['role']),
        'member' => is_member_role($u['role']),
        'super' => is_super($u),
        'admin' => is_admin($u),
        default => false,
    };
    if (!$allowed) {
        log_activity('ACCESS_DENIED', 'security', "Cubaan akses laluan '{$r}' tanpa kebenaran");
        abort(403);
    }
    // Kebenaran modul untuk admin (Super Admin dibenarkan semua)
    if ($access === 'admin' && ($perm = route_permission($r)) && !can($perm, $u)) {
        log_activity('ACCESS_DENIED', 'security', "Admin tiada kebenaran modul '{$perm}' (laluan '{$r}')");
        abort(403, t('Anda tidak diberi akses kepada modul "{module}". Sila hubungi Super Admin jika anda memerlukan akses.', ['module' => t(ADMIN_PERMISSIONS[$perm][0])]));
    }
    // Paksa tukar kata laluan sementara
    if ((int) $u['must_change_password'] === 1 && !in_array($r, ['profile', 'profile/password', 'logout'], true)) {
        flash('warning', t('Anda menggunakan kata laluan sementara. Sila tukar kata laluan sebelum meneruskan.'));
        redirect('profile');
    }
}

require_once BASE_PATH . "/app/controllers/{$file}.php";
$fn();
