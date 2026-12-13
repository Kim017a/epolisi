<?php
/* ------------------------------------------------------------------
 *  M1 — Log masuk, lupa kata laluan, log keluar
 * ------------------------------------------------------------------ */

function auth_login(): void
{
    $login = '';
    $error = '';
    if (is_post()) {
        $login = input('login');
        $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

        if ($login === '' || $pw === '') {
            $error = t('Sila masukkan No. Staf / E-mel dan kata laluan.');
        } elseif (mb_strlen($login) > 150 || strlen($pw) > 200) {
            $error = t('Input tidak sah.');
        } else {
            $u = row('SELECT * FROM users WHERE staff_no = ? OR email = ? LIMIT 1', [$login, $login]);
            $max = (int) config('max_login_attempts', 5);
            $lockMin = (int) config('lock_minutes', 15);

            if ($u && $u['locked_until'] && strtotime($u['locked_until']) > time()) {
                $mins = (int) ceil((strtotime($u['locked_until']) - time()) / 60);
                $error = t('Akaun dikunci sementara kerana terlalu banyak percubaan gagal. Cuba lagi dalam {n} minit.', ['n' => $mins]);
                log_activity('LOGIN_LOCKED', 'auth', "Cubaan log masuk semasa akaun dikunci ({$login})", (int) $u['id']);
            } elseif ($u && $u['status'] === 'active' && password_verify($pw, $u['password_hash'])) {
                if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
                }
                q('UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?', [$u['id']]);
                login_user($u);
                log_activity('LOGIN', 'auth', 'Log masuk berjaya', (int) $u['id']);
                flash('success', t('Selamat datang, {name}.', ['name' => $u['name']]));
                redirect(home_route($u));
            } else {
                usleep(random_int(200000, 400000)); // perlahankan serangan teka kata laluan
                if ($u) {
                    $n = (int) $u['failed_attempts'] + 1;
                    if ($n >= $max) {
                        q('UPDATE users SET failed_attempts = 0, locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id = ?', [$lockMin, $u['id']]);
                        log_activity('ACCOUNT_LOCKED', 'auth', "Akaun dikunci {$lockMin} minit selepas {$max} percubaan gagal", (int) $u['id']);
                    } else {
                        q('UPDATE users SET failed_attempts = ? WHERE id = ?', [$n, $u['id']]);
                    }
                }
                log_activity('LOGIN_FAILED', 'auth', 'Log masuk gagal untuk: ' . mb_substr($login, 0, 60), $u ? (int) $u['id'] : null);
                $error = t('No. Staf / E-mel atau kata laluan tidak sah.');
            }
        }
    }
    view('auth/login', ['title' => t('Log Masuk'), 'login' => $login, 'error' => $error], 'auth');
}

function auth_forgot(): void
{
    $sent = false;
    $error = '';
    if (is_post()) {
        $login = input('login');
        $last = (int) ($_SESSION['forgot_at'] ?? 0);
        if ($login === '') {
            $error = t('Sila masukkan No. Staf atau e-mel anda.');
        } elseif (time() - $last < 300) {
            $error = t('Permintaan telah dihantar. Sila tunggu 5 minit sebelum mencuba lagi.');
        } else {
            $_SESSION['forgot_at'] = time();
            $u = row("SELECT id, name, staff_no FROM users WHERE (staff_no = ? OR email = ?) AND status = 'active' LIMIT 1", [$login, $login]);
            if ($u) {
                // Hanya Super Admin & admin yang ada akses Pengurusan Staf
                $admins = array_column(rows("SELECT id FROM users WHERE status = 'active' AND (role = 'superadmin'
                    OR (role = 'admin' AND EXISTS (SELECT 1 FROM admin_permissions ap WHERE ap.user_id = users.id AND ap.permission = 'staff')))"), 'id');
                notify($admins, 'Permintaan reset kata laluan',
                    "{$u['name']} ({$u['staff_no']}) meminta kata laluan ditetapkan semula. Sahkan identiti sebelum menjana kata laluan sementara.",
                    url('admin/staff/form', ['id' => $u['id']]));
                log_activity('PASSWORD_RESET_REQUEST', 'auth', 'Permintaan reset kata laluan', (int) $u['id']);
            }
            $sent = true; // mesej generik — tidak dedahkan sama ada akaun wujud
        }
    }
    view('auth/forgot', ['title' => t('Lupa Kata Laluan'), 'sent' => $sent, 'error' => $error], 'auth');
}

function auth_logout(): void
{
    log_activity('LOGOUT', 'auth', 'Log keluar');
    logout_session();
    session_start();
    flash('success', t('Anda telah berjaya log keluar.'));
    redirect('login');
}
