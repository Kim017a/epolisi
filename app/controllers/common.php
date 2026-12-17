<?php
/* ------------------------------------------------------------------
 *  Fail PDF terlindung · M11 Notifikasi · M12 Profil & Tetapan
 * ------------------------------------------------------------------ */

/**
 * Hidangkan PDF melalui PHP selepas semakan kebenaran.
 * Fail disimpan dalam storage/ yang tidak boleh diakses terus.
 * ?id=POLISI [&vid=VERSI (admin sahaja)] [&dl=1 muat turun]
 */
function file_serve(): void
{
    $u = current_user();
    $pid = input_int('id');
    $vid = input_int('vid');
    $dl = input('dl') === '1';

    if (is_admin($u)) {
        if (!can('policies', $u)) abort(403, t('Anda tidak diberi akses kepada modul "{module}".', ['module' => t('Pengurusan Polisi')]));
        $p = row('SELECT * FROM policies WHERE id = ?', [$pid]);
        if (!$p) abort(404);
        $f = ['file_path' => $p['file_path'], 'file_name' => $p['file_name']];
        if ($vid) {
            $f = row('SELECT file_path, file_name FROM policy_versions WHERE id = ? AND policy_id = ?', [$vid, $pid]);
            if (!$f) abort(404);
        }
    } else {
        $p = staff_policy_row((int) $u['id'], $pid);
        if (!$p) {
            log_activity('ACCESS_DENIED', 'security', "Cubaan akses fail polisi #{$pid} tanpa agihan");
            abort(403);
        }
        if ($dl && !(int) $p['allow_download']) {
            log_activity('ACCESS_DENIED', 'security', "Cubaan muat turun polisi {$p['ref_no']} yang tidak dibenarkan");
            abort(403, t('Muat turun dokumen ini tidak dibenarkan oleh pentadbir.'));
        }
        $f = ['file_path' => $p['file_path'], 'file_name' => $p['file_name']];
    }

    $base = realpath(BASE_PATH . '/storage');
    $path = realpath(BASE_PATH . '/storage/' . $f['file_path']);
    if (!$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) abort(404, t('Fail dokumen tidak dijumpai pada pelayan.'));

    if ($dl) log_activity('DOWNLOAD_POLICY', 'policy', "Muat turun {$p['ref_no']}");
    $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $f['file_name']);
    header_remove('Content-Security-Policy');
    header('Content-Type: application/pdf');
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: ' . ($dl ? 'attachment' : 'inline') . '; filename="' . $name . '"');
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

function notifications_index(): void
{
    $u = current_user();
    $filter = ($_GET['f'] ?? '') === 'unread' ? 'unread' : 'all';
    $pg = paginate('SELECT * FROM notifications WHERE user_id = ?' . ($filter === 'unread' ? ' AND is_read = 0' : '') . ' ORDER BY created_at DESC, id DESC', [$u['id']], 15);
    view('common/notifications', ['title' => t('Notifikasi'), 'subtitle' => t('Makluman dan peringatan untuk anda'), 'pg' => $pg, 'filter' => $filter]);
}

function notifications_open(): void
{
    $u = current_user();
    $n = row('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [input_int('id'), $u['id']]);
    if (!$n) abort(404);
    q('UPDATE notifications SET is_read = 1 WHERE id = ?', [$n['id']]);
    // Hanya pautan dalaman dibenarkan (elak open redirect)
    $link = (string) $n['link'];
    if ($link !== '' && str_starts_with($link, 'index.php?r=')) {
        header('Location: ' . $link);
        exit;
    }
    redirect('notifications');
}

function notifications_readall(): void
{
    q('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [current_user()['id']]);
    flash('success', t('Semua notifikasi ditanda sebagai telah dibaca.'));
    redirect('notifications');
}

function profile(): void
{
    $u = current_user();
    $errors = [];
    if (is_post()) {
        $phone = input('phone');
        if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $phone)) $errors['phone'] = t('Format nombor telefon tidak sah.');
        if (!$errors) {
            q('UPDATE users SET phone = ? WHERE id = ?', [$phone ?: null, $u['id']]);
            log_activity('UPDATE_PROFILE', 'profile', 'Kemas kini profil');
            flash('success', t('Profil dikemas kini.'));
            redirect('profile');
        }
    }
    $stats = row('SELECT COUNT(*) AS n, MAX(acknowledged_at) AS last FROM acknowledgements WHERE user_id = ?', [$u['id']]);
    $logins = rows("SELECT action, ip_address, created_at FROM activity_logs WHERE user_id = ? AND module = 'auth' ORDER BY id DESC LIMIT 6", [$u['id']]);
    view('common/profile', ['title' => t('Profil & Tetapan'), 'subtitle' => t('Maklumat akaun dan keselamatan'), 'u' => $u, 'errors' => $errors, 'stats' => $stats, 'logins' => $logins]);
}

function profile_password(): void
{
    $u = current_user();
    $cur = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
    $new = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
    $conf = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

    if (!password_verify($cur, $u['password_hash'])) {
        log_activity('PASSWORD_CHANGE_FAILED', 'auth', 'Kata laluan semasa salah');
        flash('danger', t('Kata laluan semasa tidak betul.'));
    } elseif ($p = password_problem($new)) {
        flash('danger', $p);
    } elseif (!hash_equals($new, $conf)) {
        flash('danger', t('Pengesahan kata laluan tidak sepadan.'));
    } elseif (password_verify($new, $u['password_hash'])) {
        flash('danger', t('Kata laluan baharu mesti berbeza daripada kata laluan semasa.'));
    } elseif (in_array($new, DEFAULT_PASSWORDS, true)) {
        flash('danger', t('Kata laluan lalai sistem tidak boleh digunakan. Sila pilih kata laluan sendiri.'));
    } else {
        q('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true);
        log_activity('PASSWORD_CHANGED', 'auth', 'Kata laluan ditukar');
        flash('success', t('Kata laluan berjaya ditukar.'));
        redirect(home_route($u));
    }
    redirect('profile');
}

/* ---------------- Tukar bahasa (BM / EN) ---------------- */
function set_language(): void
{
    $to = input('to');
    if (!isset(LOCALES[$to])) abort(404);
    set_lang($to);
    if ($u = current_user()) {
        q('UPDATE users SET locale = ? WHERE id = ?', [$to, $u['id']]);
    }
    // Kembali ke halaman asal — hanya laluan dalaman (elak open redirect)
    $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    $p = $ref !== '' ? parse_url($ref) : [];
    $same = $p && ($p['host'] ?? '') === parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)
        && str_ends_with($p['path'] ?? '', '/index.php');
    parse_str($same ? ($p['query'] ?? '') : '', $q);
    unset($q['to']);
    $r = is_string($q['r'] ?? null) ? $q['r'] : '';
    unset($q['r']);
    $routes = require BASE_PATH . '/app/routes.php';
    // Jangan kembali ke laluan POST sahaja atau ke laluan 'lang' sendiri
    if ($r === 'lang' || ($r !== '' && (!isset($routes[$r]) || ($routes[$r][3] ?? '') === 'POST'))) $r = '';
    redirect($r, array_filter($q, 'is_scalar'));
}
