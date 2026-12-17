<?php
/* ------------------------------------------------------------------
 *  M7 Pengurusan Staf · M8 Pengurusan Jabatan
 * ------------------------------------------------------------------ */

function staffadm_index(): void
{
    $q = input('q');
    $dept = input_int('dept');
    $role = in_array($_GET['role'] ?? '', ['superadmin', 'admin', 'staff', 'intern', 'vendor'], true) ? $_GET['role'] : '';
    $status = in_array($_GET['status'] ?? '', ['active', 'inactive', 'locked'], true) ? $_GET['status'] : '';
    $where = [];
    $params = [];
    if ($q !== '') { $where[] = '(u.name LIKE ? OR u.staff_no LIKE ? OR u.email LIKE ?)'; array_push($params, "%{$q}%", "%{$q}%", "%{$q}%"); }
    if ($dept) { $where[] = 'u.department_id = ?'; $params[] = $dept; }
    if ($role) { $where[] = 'u.role = ?'; $params[] = $role; }
    if ($status === 'locked') $where[] = 'u.locked_until > NOW()';
    elseif ($status) { $where[] = 'u.status = ?'; $params[] = $status; }

    $sql = 'SELECT u.*, d.name AS dept_name, COALESCE(s.total, 0) AS total, COALESCE(s.done, 0) AS done
        FROM users u LEFT JOIN departments d ON d.id = u.department_id LEFT JOIN ' . STAFF_SUMMARY . ' s ON s.user_id = u.id'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY FIELD(u.role,'superadmin','admin','staff'), u.status, u.name";
    view('staffadm/index', [
        'title' => t('Pengurusan Staf'), 'subtitle' => t('Akaun pengguna, peranan dan status'),
        'pg' => paginate($sql, $params, 15), 'q' => $q, 'dept' => $dept, 'role' => $role, 'status' => $status, 'depts' => departments_all(),
        'counts' => row("SELECT SUM(role IN ('staff','intern','vendor') AND status='active') AS staff, SUM(role IN ('admin','superadmin') AND status='active') AS admin, SUM(status='inactive') AS inactive, SUM(locked_until > NOW()) AS locked FROM users"),
    ]);
}

function staffadm_form(): void
{
    $id = input_int('id');
    $user = $id ? row('SELECT * FROM users WHERE id = ?', [$id]) : null;
    if ($id && !$user) abort(404);
    $me = current_user();
    $super = is_super($me);
    if ($user && !is_member_role($user['role']) && !$super) {
        log_activity('ACCESS_DENIED', 'security', "Admin cuba mengurus akaun {$user['role']} {$user['staff_no']}");
        abort(403, t('Hanya Super Admin boleh mengurus akaun Admin dan Super Admin.'));
    }
    $data = $user ?: ['staff_no' => '', 'name' => '', 'email' => '', 'phone' => '', 'position' => '', 'company' => '', 'department_id' => '', 'role' => 'staff', 'status' => 'active'];
    $perms = $user ? user_permissions((int) $user['id']) : ['dashboard'];
    $errors = [];

    if (is_post()) {
        $data = [
            'staff_no' => strtoupper(input('staff_no')), 'name' => mb_strtoupper(input('name'), 'UTF-8'), 'email' => strtolower(input('email')),
            'phone' => input('phone'), 'position' => input('position'), 'department_id' => input_int('department_id'),
            'role' => input('role'), 'status' => input('status'), 'company' => mb_strtoupper(trim(preg_replace('/\s+/u', ' ', input('company'))), 'UTF-8'),
        ];
        if ($data['role'] !== 'vendor') $data['company'] = '';
        $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

        if (!preg_match('/^[A-Z0-9-]{3,20}$/', $data['staff_no'])) $errors['staff_no'] = t('No. staf 3–20 aksara (huruf, nombor, -).');
        elseif (val('SELECT id FROM users WHERE staff_no = ? AND id <> ?', [$data['staff_no'], $id])) $errors['staff_no'] = t('No. staf telah digunakan.');
        if (mb_strlen($data['name']) < 3 || mb_strlen($data['name']) > 120) $errors['name'] = t('Nama 3–120 aksara.');
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 150) $errors['email'] = t('Alamat e-mel tidak sah.');
        elseif (val('SELECT id FROM users WHERE email = ? AND id <> ?', [$data['email'], $id])) $errors['email'] = t('E-mel telah digunakan.');
        if ($data['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $data['phone'])) $errors['phone'] = t('Format telefon tidak sah.');
        if (mb_strlen($data['position']) > 100) $errors['position'] = t('Jawatan maksimum 100 aksara.');
        if ($data['department_id'] && !val('SELECT id FROM departments WHERE id = ?', [$data['department_id']])) $errors['department_id'] = t('Jabatan tidak sah.');
        if (is_staff_role($data['role']) && !$data['department_id']) $errors['department_id'] = t('Staf mesti mempunyai jabatan untuk agihan polisi.');
        if ($data['role'] === 'vendor' && (mb_strlen($data['company']) < 2 || mb_strlen($data['company']) > 150)) $errors['company'] = t('Sila isi nama syarikat vendor (2–150 aksara).');
        // Admin biasa hanya boleh mencipta / mengurus akaun Staf
        if (!in_array($data['role'], $super ? ['superadmin', 'admin', 'staff', 'intern', 'vendor'] : MEMBER_ROLES, true)) $errors['role'] = t('Peranan tidak sah atau anda tiada kebenaran menetapkan peranan ini.');
        // Sistem hanya membenarkan SEORANG Super Admin
        if (!isset($errors['role']) && $data['role'] === 'superadmin'
            && val("SELECT id FROM users WHERE role = 'superadmin' AND id <> ?", [$id ?: 0])) {
            $errors['role'] = t('Super Admin hanya boleh seorang sahaja. Pilih peranan Admin dan tetapkan akses modulnya.');
        }
        if (!in_array($data['status'], ['active', 'inactive'], true)) $errors['status'] = t('Status tidak sah.');
        if ($user && (int) $user['id'] === (int) $me['id'] && ($data['role'] !== $user['role'] || $data['status'] !== 'active')) {
            $errors['role'] = t('Anda tidak boleh menukar peranan atau menyahaktifkan akaun sendiri.');
        }
        if ($user && $user['role'] === 'superadmin' && ($data['role'] !== 'superadmin' || $data['status'] !== 'active')
            && (int) val("SELECT COUNT(*) FROM users WHERE role = 'superadmin' AND status = 'active'") <= 1) {
            $errors['role'] = t('Sistem mesti mempunyai sekurang-kurangnya seorang Super Admin aktif.');
        }
        if ($super && $data['role'] === 'admin') {
            $perms = array_values(array_intersect(array_keys(ADMIN_PERMISSIONS), is_array($_POST['perms'] ?? null) ? $_POST['perms'] : []));
            if (!$perms) $errors['perms'] = t('Pilih sekurang-kurangnya satu modul yang boleh diakses oleh admin ini.');
        }
        if (!$user && $pw !== '' && ($p = password_problem($pw))) $errors['password'] = $p;

        if (!$errors) {
            if ($user) {
                q('UPDATE users SET staff_no = ?, name = ?, email = ?, phone = ?, position = ?, company = ?, department_id = ?, role = ?, status = ? WHERE id = ?',
                  [$data['staff_no'], $data['name'], $data['email'], $data['phone'] ?: null, $data['position'] ?: null, $data['company'] ?: null, $data['department_id'] ?: null, $data['role'], $data['status'], $id]);
                $changes = [];
                foreach (['role', 'status', 'department_id'] as $k) if ((string) $user[$k] !== (string) $data[$k]) $changes[] = "{$k}: {$user[$k]} → {$data[$k]}";
                log_activity('UPDATE_USER', 'staff', "Kemas kini akaun {$data['staff_no']}" . ($changes ? ' (' . implode('; ', $changes) . ')' : ''));
                flash('success', t('Maklumat akaun dikemas kini.'));
            } else {
                $temp = $pw === '' ? default_password($data['role']) : $pw;
                q('INSERT INTO users (staff_no, name, email, phone, position, company, password_hash, role, department_id, status, must_change_password) VALUES (?,?,?,?,?,?,?,?,?,?,1)',
                  [$data['staff_no'], $data['name'], $data['email'], $data['phone'] ?: null, $data['position'] ?: null, $data['company'] ?: null, password_hash($temp, PASSWORD_DEFAULT), $data['role'], $data['department_id'] ?: null, $data['status']]);
                $id = last_id();
                log_activity('CREATE_USER', 'staff', "Cipta akaun {$data['staff_no']} ({$data['role']})");
                flash('success', $pw === ''
                    ? t('Akaun {staff_no} dicipta. Pengguna wajib menukar kata laluan semasa log masuk pertama. Kata laluan sementara: {password}', ['staff_no' => $data['staff_no'], 'password' => $temp])
                    : t('Akaun {staff_no} dicipta. Pengguna wajib menukar kata laluan semasa log masuk pertama.', ['staff_no' => $data['staff_no']]));
            }
            if ($super) {
                [$add, $del] = save_permissions($id, $data['role'] === 'admin' ? $perms : []);
                if ($add || $del) {
                    log_activity('UPDATE_PERMISSIONS', 'access', "Akses modul {$data['staff_no']}: "
                        . ($add ? '+' . implode(', +', $add) : '') . ($add && $del ? '; ' : '') . ($del ? '-' . implode(', -', $del) : ''));
                }
            }
            redirect('admin/staff/form', ['id' => $id]);
        }
    }

    $summary = $user ? row('SELECT COALESCE(s.total,0) AS total, COALESCE(s.done,0) AS done FROM users u LEFT JOIN ' . STAFF_SUMMARY . ' s ON s.user_id = u.id WHERE u.id = ?', [$id]) : null;
    $acks = $user ? rows('SELECT a.acknowledged_at, a.policy_version, p.title, p.ref_no FROM acknowledgements a JOIN policies p ON p.id = a.policy_id WHERE a.user_id = ? ORDER BY a.acknowledged_at DESC LIMIT 8', [$id]) : [];
    view('staffadm/form', [
        'title' => $user ? t('Kemas Kini Akaun') : ($super ? t('Tambah Pengguna') : t('Tambah Staf')), 'subtitle' => $user ? $user['name'] . ' · ' . $user['staff_no'] : t('Cipta akaun pengguna baharu'),
        'user' => $user, 'data' => $data, 'errors' => $errors, 'depts' => departments_all(), 'summary' => $summary, 'acks' => $acks, 'isSelf' => $user && (int) $user['id'] === (int) $me['id'],
        'super' => $super, 'perms' => $perms,
        // Pilihan "Super Admin" hanya dipaparkan pada akaun Super Admin sedia ada (atau jika belum wujud langsung)
        'roles' => !$super ? array_intersect_key(ROLE_LABELS, array_flip(MEMBER_ROLES))
            : (($user && $user['role'] === 'superadmin') || !val("SELECT id FROM users WHERE role = 'superadmin'")
                ? ROLE_LABELS : array_diff_key(ROLE_LABELS, ['superadmin' => 1])),
    ]);
}

/** Admin biasa tidak boleh mengubah akaun Admin / Super Admin. */
function guard_target(array $u): void
{
    if (!is_member_role($u['role']) && !is_super()) {
        log_activity('ACCESS_DENIED', 'security', "Admin cuba mengubah akaun {$u['role']} {$u['staff_no']}");
        abort(403, t('Hanya Super Admin boleh mengurus akaun Admin dan Super Admin.'));
    }
}

function staffadm_toggle(): void
{
    $u = row('SELECT * FROM users WHERE id = ?', [input_int('id')]);
    if (!$u) abort(404);
    guard_target($u);
    if ((int) $u['id'] === (int) current_user()['id']) {
        flash('danger', t('Anda tidak boleh menyahaktifkan akaun sendiri.'));
    } else {
        $new = $u['status'] === 'active' ? 'inactive' : 'active';
        q('UPDATE users SET status = ? WHERE id = ?', [$new, $u['id']]);
        log_activity($new === 'active' ? 'ACTIVATE_USER' : 'DEACTIVATE_USER', 'staff', "{$u['staff_no']} → {$new}");
        flash('success', $new === 'active'
            ? t('Akaun {name} kini aktif.', ['name' => $u['name']])
            : t('Akaun {name} kini tidak aktif. Pengguna tidak lagi boleh log masuk.', ['name' => $u['name']]));
    }
    redirect('admin/staff/form', ['id' => $u['id']]);
}

function staffadm_reset(): void
{
    $u = row('SELECT * FROM users WHERE id = ?', [input_int('id')]);
    if (!$u) abort(404);
    guard_target($u);
    $temp = default_password($u['role']);
    q('UPDATE users SET password_hash = ?, must_change_password = 1, failed_attempts = 0, locked_until = NULL WHERE id = ?', [password_hash($temp, PASSWORD_DEFAULT), $u['id']]);
    log_activity('RESET_PASSWORD', 'staff', "Tetapan semula kata laluan {$u['staff_no']} (akaun turut dibuka kunci)");
    flash('success', t('Kata laluan sementara untuk {name}: {password} — sampaikan secara selamat. Pengguna wajib menukarnya semasa log masuk.', ['name' => $u['name'], 'password' => $temp]));
    redirect('admin/staff/form', ['id' => $u['id']]);
}

/* ---------------- Jabatan ---------------- */
function dept_index(): void
{
    $edit = input_int('edit') ? row('SELECT * FROM departments WHERE id = ?', [input_int('edit')]) : null;
    $data = $edit ?: ['id' => 0, 'code' => '', 'name' => '', 'status' => 'active'];
    $errors = [];
    if (is_post()) {
        $data = ['id' => input_int('id'), 'code' => strtoupper(input('code')), 'name' => input('name'), 'status' => input('status')];
        if (!preg_match('/^[A-Z0-9]{2,20}$/', $data['code'])) $errors['code'] = t('Kod 2–20 aksara (huruf/nombor).');
        elseif (val('SELECT id FROM departments WHERE code = ? AND id <> ?', [$data['code'], $data['id']])) $errors['code'] = t('Kod telah digunakan.');
        if (mb_strlen($data['name']) < 3 || mb_strlen($data['name']) > 120) $errors['name'] = t('Nama 3–120 aksara.');
        if (!in_array($data['status'], ['active', 'inactive'], true)) $errors['status'] = t('Status tidak sah.');
        if (!$errors) {
            if ($data['id']) {
                q('UPDATE departments SET code = ?, name = ?, status = ? WHERE id = ?', [$data['code'], $data['name'], $data['status'], $data['id']]);
                log_activity('UPDATE_DEPARTMENT', 'department', "Kemas kini jabatan {$data['code']}");
            } else {
                q('INSERT INTO departments (code, name, status) VALUES (?,?,?)', [$data['code'], $data['name'], $data['status']]);
                log_activity('CREATE_DEPARTMENT', 'department', "Cipta jabatan {$data['code']}");
            }
            flash('success', t('Jabatan disimpan.'));
            redirect('admin/departments');
        }
        $edit = $data['id'] ? $data : null;
    }
    $list = rows("SELECT d.*, (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id AND u.status = 'active') AS staff_count,
        (SELECT COUNT(*) FROM policy_assignments pa WHERE pa.department_id = d.id) AS assign_count FROM departments d ORDER BY d.name");
    $prog = [];
    foreach (dept_progress() as $r) $prog[(int) $r['id']] = $r;
    view('staffadm/departments', ['title' => t('Pengurusan Jabatan'), 'subtitle' => t('Struktur organisasi untuk agihan polisi'), 'list' => $list, 'prog' => $prog, 'data' => $data, 'edit' => $edit, 'errors' => $errors]);
}

function dept_delete(): void
{
    $d = row('SELECT * FROM departments WHERE id = ?', [input_int('id')]);
    if (!$d) abort(404);
    if (val('SELECT COUNT(*) FROM users WHERE department_id = ?', [$d['id']])) {
        flash('danger', t('Jabatan masih mempunyai pengguna. Pindahkan pengguna atau tukar status kepada Tidak Aktif.'));
    } else {
        q('DELETE FROM departments WHERE id = ?', [$d['id']]);
        log_activity('DELETE_DEPARTMENT', 'department', "Padam jabatan {$d['code']}");
        flash('success', t('Jabatan dipadam.'));
    }
    redirect('admin/departments');
}

/* ---------------- Kawalan Akses Admin (Super Admin sahaja) ---------------- */
function access_index(): void
{
    $admins = rows("SELECT u.id, u.staff_no, u.name, u.email, u.status, u.last_login, d.name AS dept, d.code AS dept_code
        FROM users u LEFT JOIN departments d ON d.id = u.department_id WHERE u.role = 'admin' ORDER BY u.status, u.name");

    if (is_post()) {
        $posted = is_array($_POST['perm'] ?? null) ? $_POST['perm'] : [];
        $changed = 0;
        foreach ($admins as $a) {
            $want = is_array($posted[$a['id']] ?? null) ? $posted[$a['id']] : [];
            [$add, $del] = save_permissions((int) $a['id'], $want);
            if ($add || $del) {
                $changed++;
                log_activity('UPDATE_PERMISSIONS', 'access', "Akses modul {$a['staff_no']}: "
                    . ($add ? '+' . implode(', +', $add) : '') . ($add && $del ? '; ' : '') . ($del ? '-' . implode(', -', $del) : ''));
            }
        }
        flash('success', $changed ? t('Kebenaran akses dikemas kini untuk {n} admin.', ['n' => $changed]) : t('Tiada perubahan kebenaran.'));
        redirect('admin/access');
    }

    $map = [];
    foreach (rows("SELECT ap.user_id, ap.permission FROM admin_permissions ap JOIN users u ON u.id = ap.user_id WHERE u.role = 'admin'") as $r) {
        $map[(int) $r['user_id']][] = $r['permission'];
    }
    view('staffadm/access', [
        'title' => t('Kawalan Akses Admin'), 'subtitle' => t('Tetapkan modul yang boleh dilihat dan diurus oleh setiap Admin'),
        'admins' => $admins, 'map' => $map,
        'supers' => rows("SELECT id, staff_no, name, status FROM users WHERE role = 'superadmin' ORDER BY name"),
    ]);
}

/** Padam pengguna terpilih secara pukal. Pengguna yang mempunyai rekod pengakuan / log audit
 *  tidak boleh dipadam (jejak audit) — mereka dinyahaktifkan sebaliknya. */
function staffadm_bulk_delete(): void
{
    $ids = is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [];
    $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', $ids)))), 0, 200);
    if (!$ids) { flash('danger', t('Sila pilih sekurang-kurangnya seorang pengguna.')); redirect('admin/staff'); }

    $me = (int) current_user()['id'];
    $super = is_super();
    $deleted = []; $deactivated = []; $skipped = 0;
    db()->beginTransaction();
    try {
        foreach ($ids as $id) {
            $u = row('SELECT id, staff_no, name, role, status FROM users WHERE id = ?', [$id]);
            if (!$u || $id === $me || $u['role'] === 'superadmin' || (!is_member_role($u['role']) && !$super)) { $skipped++; continue; }
            $hasAcks = (int) val('SELECT COUNT(*) FROM acknowledgements WHERE user_id = ?', [$id])
                     + (int) val("SELECT COUNT(*) FROM form_submissions WHERE user_id = ? AND status <> 'pending'", [$id]);
            if ($hasAcks) {
                if ($u['status'] === 'active') {
                    q("UPDATE users SET status = 'inactive' WHERE id = ?", [$id]);
                    log_activity('DEACTIVATE_USER', 'staff', "{$u['staff_no']} → inactive (padam pukal: ada rekod pengakuan)");
                }
                $deactivated[] = $u['staff_no'];
            } else {
                q('DELETE FROM users WHERE id = ?', [$id]);
                log_activity('DELETE_USER', 'staff', "Padam akaun {$u['staff_no']} ({$u['name']})");
                $deleted[] = $u['staff_no'];
            }
        }
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }

    if ($deleted) flash('success', t('{n} pengguna berjaya dipadam.', ['n' => count($deleted)]));
    if ($deactivated) flash('warning', t('{n} pengguna mempunyai rekod pengakuan polisi atau borang BYOD dan tidak boleh dipadam — akaun mereka dinyahaktifkan: {list}', ['n' => count($deactivated), 'list' => implode(', ', $deactivated)]));
    if ($skipped) flash('info', t('{n} pengguna dilangkau (akaun sendiri, Super Admin atau di luar kebenaran anda).', ['n' => $skipped]));
    redirect('admin/staff');
}
