<?php
/* ------------------------------------------------------------------
 *  Helper umum
 * ------------------------------------------------------------------ */

function config(string $key, $default = null)
{
    $c = $GLOBALS['config'];
    foreach (explode('.', $key) as $k) {
        if (!is_array($c) || !array_key_exists($k, $c)) return $default;
        $c = $c[$k];
    }
    return $c;
}

/** Escape output HTML (pencegahan XSS). */
function e($v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL aset statik dengan versi (masa fail diubah) supaya pelayar tidak guna salinan cache lama. */
function asset(string $path): string
{
    $file = BASE_PATH . '/' . ltrim($path, '/');
    return $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function url(string $r = '', array $params = []): string
{
    $q = $r !== '' ? ['r' => $r] + $params : $params;
    return 'index.php' . ($q ? '?' . http_build_query($q) : '');
}

function redirect(string $r = '', array $params = []): never
{
    header('Location: ' . url($r, $params));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Ambil input teks (POST diutamakan), dipangkas. Tatasusunan ditolak. */
function input(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function input_int(string $key): int
{
    $v = $_POST[$key] ?? $_GET[$key] ?? 0;
    return is_scalar($v) ? max(0, (int) filter_var($v, FILTER_VALIDATE_INT, ['options' => ['default' => 0]])) : 0;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------------- CSRF ---------------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $t = $_POST['_csrf'] ?? '';
    if (is_string($t) && $t !== '' && hash_equals(csrf_token(), $t)) return;

    $tooBig = empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
    log_activity('CSRF_FAIL', 'security', 'Token CSRF tidak sah pada laluan: ' . ($_GET['r'] ?? '-'));
    http_response_code($tooBig ? 413 : 403);
    view('errors/error', [
        'title'   => $tooBig ? t('Fail terlalu besar') : t('Sesi borang tamat'),
        'code'    => $tooBig ? 413 : 403,
        'message' => $tooBig
            ? t('Saiz data yang dihantar melebihi had pelayan. Sila gunakan fail yang lebih kecil.')
            : t('Token keselamatan borang tidak sah atau telah tamat. Sila muat semula halaman dan cuba lagi.'),
    ], current_user() ? 'app' : 'auth');
    exit;
}

/* ---------------- Paparan ---------------- */
function view(string $__tpl, array $__vars = [], string $__layout = 'app'): void
{
    // Nama pemboleh ubah dalaman berawalan __ supaya tidak bertembung dengan pemboleh ubah view (cth. $data)
    extract($__vars, EXTR_SKIP);
    ob_start();
    require BASE_PATH . "/app/views/{$__tpl}.php";
    $content = ob_get_clean();
    require BASE_PATH . "/app/views/layouts/{$__layout}.php";
}

function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    $titles = [403 => 'Akses Ditolak', 404 => 'Halaman Tidak Dijumpai', 405 => 'Kaedah Tidak Dibenarkan'];
    $msgs = [
        403 => 'Anda tidak mempunyai kebenaran untuk mengakses halaman ini. Percubaan ini telah direkodkan.',
        404 => 'Halaman atau rekod yang diminta tidak wujud.',
        405 => 'Tindakan ini hanya boleh dibuat melalui borang yang sah.',
    ];
    view('errors/error', [
        'code' => $code, 'title' => t($titles[$code] ?? 'Ralat'),
        'message' => $message ?: t($msgs[$code] ?? 'Ralat tidak dijangka.'),
    ], current_user() ? 'app' : 'auth');
    exit;
}

function nav_active(string $prefix): string
{
    return str_starts_with($_GET['r'] ?? '', $prefix) ? 'active' : '';
}

/* ---------------- Tarikh ---------------- */
function fdate(?string $d, string $fmt = 'd/m/Y'): string
{
    return $d ? date($fmt, strtotime($d)) : '—';
}

function fdt(?string $d): string
{
    return fdate($d, 'd/m/Y H:i');
}

function time_ago(?string $d): string
{
    if (!$d) return '';
    $s = time() - strtotime($d);
    if ($s < 60) return t('baru sahaja');
    if ($s < 3600) return t('{n} minit lalu', ['n' => floor($s / 60)]);
    if ($s < 86400) return t('{n} jam lalu', ['n' => floor($s / 3600)]);
    if ($s < 86400 * 30) return t('{n} hari lalu', ['n' => floor($s / 86400)]);
    return fdate($d);
}

function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

/* ---------------- Audit & notifikasi ---------------- */
function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function user_agent(): string
{
    return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'CLI'), 0, 255);
}

function log_activity(string $action, string $module, string $desc = '', ?int $uid = null): void
{
    try {
        $uid ??= isset($_SESSION['uid']) ? (int) $_SESSION['uid'] : null;
        $actor = $uid ? row('SELECT staff_no, name FROM users WHERE id = ?', [$uid]) : null;
        q('INSERT INTO activity_logs (user_id, actor_no, actor_name, action, module, description, ip_address, user_agent) VALUES (?,?,?,?,?,?,?,?)',
          [$actor ? $uid : null, $actor['staff_no'] ?? null, $actor['name'] ?? null, $action, $module, mb_substr($desc, 0, 1000), client_ip(), user_agent()]);
    } catch (Throwable $t) {
        error_log('[ePolisi] log gagal: ' . $t->getMessage());
    }
}

function notify(array $userIds, string $title, string $message, ?string $link = null): int
{
    $st = db()->prepare('INSERT INTO notifications (user_id, title, message, link) VALUES (?,?,?,?)');
    $n = 0;
    foreach (array_unique(array_map('intval', $userIds)) as $uid) {
        $st->execute([$uid, mb_substr($title, 0, 150), $message, $link]);
        $n++;
    }
    return $n;
}

/* ---------------- Integriti rekod pengakuan ---------------- */
function app_key(): string
{
    static $k = null;
    if ($k === null) {
        $f = BASE_PATH . '/storage/app.key';
        if (!is_file($f)) file_put_contents($f, bin2hex(random_bytes(32)));
        $k = trim((string) file_get_contents($f));
    }
    return $k;
}

function ack_hash(int $uid, int $pid, string $ver, string $ts): string
{
    return hash_hmac('sha256', "{$uid}|{$pid}|{$ver}|{$ts}", app_key());
}

/* ---------------- Status & lencana ---------------- */
function ack_status(array $r): string
{
    if (!empty($r['ack_id'])) return 'completed';
    if (!empty($r['due_date']) && $r['due_date'] < date('Y-m-d')) return 'overdue';
    $t = max(strtotime($r['published_at'] ?? '1970-01-01') ?: 0, strtotime($r['assigned_at'] ?? '1970-01-01') ?: 0);
    return $t >= strtotime('-' . config('new_policy_days', 7) . ' days') ? 'new' : 'pending';
}

function badge(string $s): string
{
    $map = [
        'completed' => ['ok', 'Selesai', 'fa-circle-check'],
        'pending'   => ['warn', 'Belum', 'fa-clock'],
        'new'       => ['new', 'Baru', 'fa-star'],
        'overdue'   => ['bad', 'Lewat', 'fa-triangle-exclamation'],
        'active'    => ['ok', 'Aktif', 'fa-circle'],
        'draft'     => ['mute', 'Draf', 'fa-pen'],
        'archived'  => ['dark', 'Arkib', 'fa-box-archive'],
        'inactive'  => ['mute', 'Tidak Aktif', 'fa-ban'],
        'superadmin' => ['gold', 'Super Admin', 'fa-crown'],
        'admin'     => ['new', 'Admin', 'fa-user-shield'],
        'staff'     => ['mute', 'Staf', 'fa-user'],
        'intern'    => ['intern', 'Intern', 'fa-user-graduate'],
        'vendor'    => ['vendor', 'Vendor', 'fa-briefcase'],
        'byod_submitted' => ['ok', 'Telah dihantar', 'fa-paper-plane'],
        'form_pending'   => ['warn', 'Belum diisi', 'fa-hourglass-half'],
        'form_submitted' => ['new', 'Menunggu kelulusan', 'fa-hourglass-half'],
        'form_approved'  => ['ok', 'Diluluskan', 'fa-circle-check'],
        'form_rejected'  => ['bad', 'Ditolak', 'fa-circle-xmark'],
        'mandatory'      => ['bad', 'Wajib', 'fa-asterisk'],
    ];
    [$c, $l, $i] = $map[$s] ?? ['mute', ucfirst($s), 'fa-circle'];
    return '<span class="bdg bdg-' . $c . '"><i class="fa-solid ' . $i . '"></i>' . te($l) . '</span>';
}

function pct($done, $total): float
{
    return $total > 0 ? round($done * 100 / $total, 1) : 0.0;
}

function progress_bar(float $p): string
{
    $cls = $p >= 80 ? 'ok' : ($p >= 50 ? 'warn' : 'bad');
    return '<div class="pbar"><div class="pbar-track"><i class="pb-' . $cls . '" style="width:' . $p . '%"></i></div><span>' . $p . '%</span></div>';
}

/* ---------------- Paginasi ---------------- */
function paginate(string $sql, array $params, int $per = 20): array
{
    $total = (int) val("SELECT COUNT(*) FROM ({$sql}) t", $params);
    $pages = max(1, (int) ceil($total / $per));
    $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
    $off = ($page - 1) * $per;
    $rows = rows("{$sql} LIMIT {$per} OFFSET {$off}", $params);
    return compact('rows', 'total', 'page', 'pages', 'per');
}

function pager(array $pg): string
{
    if ($pg['pages'] <= 1) return '';
    $q = $_GET;
    $link = function (int $p) use ($q) { $q['page'] = $p; return 'index.php?' . http_build_query($q); };
    $h = '<nav class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2"><small class="text-muted">' . te('Jumlah {total} rekod · halaman {page} / {pages}', ['total' => $pg['total'], 'page' => $pg['page'], 'pages' => $pg['pages']]) . '</small><ul class="pagination pagination-sm mb-0">';
    $h .= '<li class="page-item ' . ($pg['page'] <= 1 ? 'disabled' : '') . '"><a class="page-link" href="' . e($link(max(1, $pg['page'] - 1))) . '">&laquo;</a></li>';
    for ($i = max(1, $pg['page'] - 2); $i <= min($pg['pages'], $pg['page'] + 2); $i++) {
        $h .= '<li class="page-item ' . ($i === $pg['page'] ? 'active' : '') . '"><a class="page-link" href="' . e($link($i)) . '">' . $i . '</a></li>';
    }
    $h .= '<li class="page-item ' . ($pg['page'] >= $pg['pages'] ? 'disabled' : '') . '"><a class="page-link" href="' . e($link(min($pg['pages'], $pg['page'] + 1))) . '">&raquo;</a></li>';
    return $h . '</ul></nav>';
}

function options(array $items, $selected, string $vk = 'id', string $lk = 'name', string $empty = ''): string
{
    $h = $empty !== '' ? '<option value="">' . e($empty) . '</option>' : '';
    foreach ($items as $it) {
        $v = (string) $it[$vk];
        $h .= '<option value="' . e($v) . '"' . ((string) $selected === $v ? ' selected' : '') . '>' . e($it[$lk]) . '</option>';
    }
    return $h;
}

/* ---------------- Eksport CSV (dengan pencegahan CSV injection) ---------------- */
function csv_download(string $filename, array $header, array $rows): never
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header);
    foreach ($rows as $r) {
        fputcsv($out, array_map(function ($v) {
            $v = (string) ($v ?? '');
            return ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) ? "'" . $v : $v;
        }, array_values($r)));
    }
    fclose($out);
    exit;
}

/* ---------------- Kata laluan ---------------- */
function password_problem(string $pw): ?string
{
    if (strlen($pw) < 8) return t('Kata laluan mesti sekurang-kurangnya 8 aksara.');
    if (strlen($pw) > 72) return t('Kata laluan terlalu panjang (maksimum 72 aksara).');
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) return t('Kata laluan mesti mengandungi huruf dan nombor.');
    return null;
}

/** Kata laluan awal lalai untuk akaun baharu / reset: Staf, Intern & Vendor (wajib ditukar semasa log masuk pertama). */
const DEFAULT_PASSWORDS = ['staff' => 'Staff@123', 'intern' => 'Student@123', 'vendor' => 'Vendor@123'];

function default_password(string $role): string
{
    return DEFAULT_PASSWORDS[$role] ?? temp_password(); // Admin: kata laluan rawak
}

function temp_password(): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz';
    $p = '';
    for ($i = 0; $i < 7; $i++) $p .= $chars[random_int(0, strlen($chars) - 1)];
    return $p . random_int(100, 999);
}

/**
 * Padam notifikasi yang lebih lama daripada config('notification_keep_days') hari.
 * Tiada cron diperlukan: dijalankan semasa sistem digunakan, paling kerap sekali sejam
 * (masa terakhir disimpan dalam storage/notif_purge.txt).
 */
function purge_old_notifications(): void
{
    $days = (int) config('notification_keep_days', 0);
    if ($days <= 0) return;
    $stamp = BASE_PATH . '/storage/notif_purge.txt';
    if (is_file($stamp) && time() - (int) @file_get_contents($stamp) < 3600) return;
    @file_put_contents($stamp, (string) time(), LOCK_EX);
    try {
        db()->prepare('DELETE FROM notifications WHERE created_at < (NOW() - INTERVAL ? DAY)')->execute([$days]);
    } catch (PDOException $ex) {
        error_log('[e-Polisi MBAS] Purge notifikasi: ' . $ex->getMessage());
    }
}
