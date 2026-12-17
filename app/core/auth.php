<?php
/* ------------------------------------------------------------------
 *  Pengesahan & sesi
 * ------------------------------------------------------------------ */

/** Pengguna semasa — dibaca semula dari DB setiap permintaan supaya status/peranan sentiasa terkini. */
function current_user(): ?array
{
    static $loaded = false, $user = null;
    if ($loaded) return $user;
    $loaded = true;
    if (empty($_SESSION['uid'])) return null;
    try {
        $user = row('SELECT u.*, d.name AS dept_name FROM users u LEFT JOIN departments d ON d.id = u.department_id WHERE u.id = ?', [(int) $_SESSION['uid']]);
    } catch (Throwable $t) {
        $user = null;
    }
    if (!$user || $user['status'] !== 'active') {
        $user = null;
        logout_session();
        session_start();
    }
    return $user;
}

function login_user(array $u): void
{
    session_regenerate_id(true);           // elak session fixation
    $_SESSION['uid']  = (int) $u['id'];
    $_SESSION['role'] = $u['role'];
    $_SESSION['last'] = time();
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    // Bahasa pilihan pengguna (jika pernah ditetapkan) diguna semula selepas log masuk
    if (!empty($u['locale']) && isset(LOCALES[$u['locale']])) set_lang($u['locale']);
}

function logout_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
}

/** Tamatkan sesi selepas tempoh tidak aktif. */
function check_idle(): void
{
    if (empty($_SESSION['uid'])) return;
    if (time() - (int) ($_SESSION['last'] ?? 0) > (int) config('session_idle_seconds', 1800)) {
        $uid = (int) $_SESSION['uid'];
        log_activity('SESSION_TIMEOUT', 'auth', 'Sesi tamat kerana tidak aktif', $uid);
        logout_session();
        session_start();
        flash('warning', t('Sesi anda telah tamat kerana tidak aktif. Sila log masuk semula.'));
        redirect('login');
    }
    $_SESSION['last'] = time();
}

/* ------------------------------------------------------------------
 *  Peranan & kebenaran modul
 *  superadmin = semua modul + urus akses admin
 *  admin      = hanya modul yang diberi oleh Super Admin (jadual admin_permissions)
 *  staff      = modul staf sahaja
 * ------------------------------------------------------------------ */
const ADMIN_PERMISSIONS = [
    'dashboard'   => ['Dashboard Pentadbir', 'fa-gauge-high', 'Statistik dan carta pematuhan keseluruhan'],
    'policies'    => ['Pengurusan Polisi', 'fa-file-shield', 'Tambah, edit, versi baharu, agih, terbit & arkib polisi'],
    'categories'  => ['Kategori Polisi', 'fa-tags', 'Urus kategori polisi'],
    'staff'       => ['Pengurusan Staf', 'fa-users', 'Urus akaun staf, reset kata laluan, nyahaktif'],
    'departments' => ['Jabatan', 'fa-sitemap', 'Urus jabatan organisasi'],
    'records'     => ['Rekod Pengakuan', 'fa-clipboard-check', 'Lihat rekod, hantar peringatan, eksport'],
    'reports'     => ['Laporan & Analitik', 'fa-chart-pie', 'Laporan, carta, cetak PDF & eksport'],
    'logs'        => ['Log Audit', 'fa-shield-halved', 'Lihat jejak audit sistem'],
    'forms'       => ['Pengurusan Borang', 'fa-file-pen', 'Hantar borang, edit templat borang & luluskan permohonan'],
];

/** Laluan modul → kebenaran yang diperlukan. Susunan ini juga menentukan halaman utama admin. */
const ROUTE_PERMISSIONS = [
    'admin/dashboard'  => 'dashboard',
    'admin/polic'      => 'policies',
    'admin/categor'    => 'categories',
    'admin/staff'      => 'staff',
    'admin/department' => 'departments',
    'admin/records'    => 'records',
    'admin/reports'    => 'reports',
    'admin/logs'       => 'logs',
    'admin/forms'      => 'forms',
];

const ROLE_LABELS = ['superadmin' => 'Super Admin', 'admin' => 'Admin (Pentadbir)', 'staff' => 'Staf', 'intern' => 'Intern', 'vendor' => 'Vendor / Pembekal'];

/** Kod jabatan Sumber Manusia: hanya Admin jabatan ini (dan Super Admin) boleh agih polisi kepada intern. */
const HR_DEPT_CODE = 'SM';

/** Peranan yang menggunakan portal staf (baca & akui polisi). */
const STAFF_ROLES = ['staff', 'intern'];

/** Peranan bukan pentadbir: staf, intern & vendor (pembekal). Vendor hanya menggunakan modul borang. */
const MEMBER_ROLES = ['staff', 'intern', 'vendor'];

function is_member_role(?string $role): bool
{
    return in_array($role, MEMBER_ROLES, true);
}

function is_staff_role(?string $role): bool
{
    return in_array($role, STAFF_ROLES, true);
}

function is_admin(?array $u = null): bool
{
    $u ??= current_user();
    return $u && in_array($u['role'], ['admin', 'superadmin'], true);
}

function is_super(?array $u = null): bool
{
    $u ??= current_user();
    return $u && $u['role'] === 'superadmin';
}

function user_permissions(int $uid): array
{
    static $cache = [];
    if (!isset($cache[$uid])) {
        $cache[$uid] = array_column(rows('SELECT permission FROM admin_permissions WHERE user_id = ?', [$uid]), 'permission');
    }
    return $cache[$uid];
}

/** Adakah pengguna semasa dibenarkan mengakses modul ini? */
function can(string $perm, ?array $u = null): bool
{
    $u ??= current_user();
    if (!$u) return false;
    if ($u['role'] === 'superadmin') return true;
    if ($u['role'] !== 'admin') return false;
    if ($perm === 'staff' && is_hr_admin($u)) return true; // Admin HR sentiasa boleh daftar & urus akaun staf / intern
    return in_array($perm, user_permissions((int) $u['id']), true);
}

/** Admin dalam jabatan Sumber Manusia. */
function is_hr_admin(?array $u = null): bool
{
    $u ??= current_user();
    if (!$u || ($u['role'] ?? '') !== 'admin' || empty($u['department_id'])) return false;
    static $codes = [];
    $d = (int) $u['department_id'];
    $codes[$d] ??= (string) val('SELECT code FROM departments WHERE id = ?', [$d]);
    return $codes[$d] === HR_DEPT_CODE;
}

function route_permission(string $r): ?string
{
    foreach (ROUTE_PERMISSIONS as $prefix => $perm) {
        if (str_starts_with($r, $prefix)) return $perm;
    }
    return null;
}

/** Simpan semula senarai kebenaran seorang admin. Pulangkan [ditambah, dibuang]. */
function save_permissions(int $uid, array $perms): array
{
    $perms = array_values(array_intersect(array_keys(ADMIN_PERMISSIONS), $perms));
    $old = array_column(rows('SELECT permission FROM admin_permissions WHERE user_id = ?', [$uid]), 'permission');
    $add = array_diff($perms, $old);
    $del = array_diff($old, $perms);
    foreach ($del as $p) q('DELETE FROM admin_permissions WHERE user_id = ? AND permission = ?', [$uid, $p]);
    foreach ($add as $p) q('INSERT INTO admin_permissions (user_id, permission, granted_by) VALUES (?,?,?)', [$uid, $p, $_SESSION['uid'] ?? null]);
    return [array_values($add), array_values($del)];
}

function home_route(?array $u): string
{
    if (!$u) return 'login';
    if (is_staff_role($u['role'])) return 'staff/dashboard';
    if ($u['role'] === 'vendor') return 'forms/my';
    if ($u['role'] === 'superadmin') return 'admin/dashboard';
    foreach (ROUTE_PERMISSIONS as $prefix => $perm) {
        if (can($perm, $u)) {
            return ['dashboard' => 'admin/dashboard', 'policies' => 'admin/policies', 'categories' => 'admin/categories', 'staff' => 'admin/staff',
                    'departments' => 'admin/departments', 'records' => 'admin/records', 'reports' => 'admin/reports', 'logs' => 'admin/logs', 'forms' => 'admin/forms'][$perm];
        }
    }
    return 'profile'; // admin tanpa sebarang kebenaran modul
}

/** Boleh agih / buang agihan polisi kepada intern: Super Admin, atau Admin jabatan Sumber Manusia yang ada modul Polisi. */
function can_assign_interns(?array $u = null): bool
{
    $u ??= current_user();
    if (!$u) return false;
    if ($u['role'] === 'superadmin') return true;
    if ($u['role'] !== 'admin' || empty($u['department_id']) || !can('policies', $u)) return false;
    return val('SELECT code FROM departments WHERE id = ?', [(int) $u['department_id']]) === HR_DEPT_CODE;
}
