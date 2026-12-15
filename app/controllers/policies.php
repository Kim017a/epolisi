<?php
/* ------------------------------------------------------------------
 *  M4 — Pengurusan Polisi, versi, agihan & kategori
 * ------------------------------------------------------------------ */

function policies_index(): void
{
    $q = input('q');
    $cat = input_int('cat');
    $status = in_array($_GET['status'] ?? '', ['draft', 'active', 'archived'], true) ? $_GET['status'] : '';
    $where = ['p.deleted_at IS NULL'];
    $params = [];
    if ($q !== '') { $where[] = '(p.title LIKE ? OR p.ref_no LIKE ?)'; $params[] = "%{$q}%"; $params[] = "%{$q}%"; }
    if ($cat) { $where[] = 'p.category_id = ?'; $params[] = $cat; }
    if ($status) { $where[] = 'p.status = ?'; $params[] = $status; }

    $sql = "SELECT p.*, c.name AS cat_name,
            (SELECT COUNT(*) FROM v_assigned v WHERE v.policy_id = p.id) AS total,
            (SELECT COUNT(*) FROM acknowledgements a JOIN v_assigned v ON v.user_id = a.user_id AND v.policy_id = a.policy_id
                WHERE a.policy_id = p.id AND a.policy_version = p.version) AS done,
            (SELECT COUNT(*) FROM policy_versions pv WHERE pv.policy_id = p.id) AS versions,
            (SELECT COUNT(*) FROM acknowledgements a2 WHERE a2.policy_id = p.id) AS ack_count,
            (SELECT GROUP_CONCAT(CASE pa.target_type WHEN 'all' THEN '*' WHEN 'intern' THEN '#' ELSE d.name END ORDER BY pa.target_type, d.name SEPARATOR '|')
                FROM policy_assignments pa LEFT JOIN departments d ON d.id = pa.department_id WHERE pa.policy_id = p.id) AS access
        FROM policies p JOIN policy_categories c ON c.id = p.category_id"
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY FIELD(p.status,'active','draft','archived'), p.updated_at DESC";
    view('policies/index', [
        'title' => t('Pengurusan Polisi'), 'subtitle' => t('Tambah, kemas kini, agih dan urus versi dokumen polisi'),
        'pg' => paginate($sql, $params, 12), 'q' => $q, 'cat' => $cat, 'status' => $status, 'cats' => categories_all(),
        'isSuper' => is_super(),
        'counts' => array_column(rows('SELECT status, COUNT(*) n FROM policies WHERE deleted_at IS NULL GROUP BY status'), 'n', 'status') + ['active' => 0, 'draft' => 0, 'archived' => 0],
    ]);
}

function policies_form(): void
{
    $id = input_int('id');
    $policy = $id ? row('SELECT * FROM policies WHERE id = ? AND deleted_at IS NULL', [$id]) : null;
    if ($id && !$policy) abort(404);

    $data = $policy ?: ['ref_no' => '', 'title' => '', 'description' => '', 'category_id' => '', 'version' => '1.0',
        'effective_date' => date('Y-m-d'), 'allow_download' => 1, 'status' => 'draft'];
    $data['change_note'] = '';
    $errors = [];
    $depts = departments_with_staff();
    // Capaian (jabatan yang boleh lihat) — ditetapkan semasa polisi baharu dicipta
    $vis = ['target' => 'department', 'departments' => [], 'due_date' => '', 'interns' => false];
    $canIntern = can_assign_interns();

    if (is_post()) {
        $data = [
            'ref_no' => strtoupper(input('ref_no')), 'title' => input('title'), 'description' => input('description'),
            'category_id' => input_int('category_id'), 'version' => input('version'), 'effective_date' => input('effective_date'),
            'allow_download' => isset($_POST['allow_download']) ? 1 : 0, 'status' => input('status'), 'change_note' => input('change_note'),
        ];
        if (!preg_match('#^[A-Z0-9/._-]{3,40}$#', $data['ref_no'])) $errors['ref_no'] = t('No. rujukan 3–40 aksara (huruf, nombor, / . _ -).');
        elseif (val('SELECT id FROM policies WHERE ref_no = ? AND id <> ?', [$data['ref_no'], $id])) $errors['ref_no'] = t('No. rujukan ini telah digunakan.');
        if (mb_strlen($data['title']) < 3 || mb_strlen($data['title']) > 200) $errors['title'] = t('Tajuk mesti 3–200 aksara.');
        if (mb_strlen($data['description']) > 2000) $errors['description'] = t('Ringkasan maksimum 2000 aksara.');
        if (!val('SELECT id FROM policy_categories WHERE id = ?', [$data['category_id']])) $errors['category_id'] = t('Sila pilih kategori.');
        if (!preg_match('/^\d{1,3}(\.\d{1,3}){0,2}$/', $data['version'])) $errors['version'] = t('Format versi tidak sah (cth: 1.0 atau 2.1.3).');
        if (!valid_date($data['effective_date'])) $errors['effective_date'] = t('Tarikh berkuat kuasa tidak sah.');
        if (!in_array($data['status'], ['draft', 'active', 'archived'], true)) $errors['status'] = t('Status tidak sah.');
        if (mb_strlen($data['change_note']) > 255) $errors['change_note'] = t('Catatan maksimum 255 aksara.');

        if (!$policy) {
            $validDepts = array_map('intval', array_column($depts, 'id'));
            $vis = [
                'target' => input('target'),
                'departments' => array_values(array_intersect($validDepts, array_map('intval', is_array($_POST['departments'] ?? null) ? $_POST['departments'] : []))),
                'due_date' => input('due_date'),
                'interns' => $canIntern && !empty($_POST['interns']),
            ];
            if (!in_array($vis['target'], ['all', 'department'], true)) $errors['target'] = t('Sila pilih siapa yang boleh melihat polisi ini.');
            elseif ($vis['target'] === 'department' && !$vis['departments'] && !$vis['interns']) $errors['target'] = $canIntern ? t('Sila pilih sekurang-kurangnya satu jabatan atau intern.') : t('Sila pilih sekurang-kurangnya satu jabatan.');
            if ($vis['due_date'] !== '' && (!valid_date($vis['due_date']) || $vis['due_date'] < date('Y-m-d'))) $errors['due_date'] = t('Tarikh akhir tidak sah.');
        }

        $hasFile = isset($_FILES['pdf']) && is_array($_FILES['pdf']) && ($_FILES['pdf']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $verChanged = $policy && !isset($errors['version']) && $data['version'] !== $policy['version'];
        if (!$policy && !$hasFile) $errors['pdf'] = t('Sila muat naik dokumen polisi (PDF).');
        if ($policy && $hasFile && !$verChanged && !isset($errors['version'])) $errors['version'] = t('Dokumen baharu memerlukan nombor versi baharu.');
        if ($verChanged && !$hasFile) $errors['pdf'] = t('Sila muat naik PDF untuk versi {v}.', ['v' => $data['version']]);
        if ($verChanged && val('SELECT id FROM policy_versions WHERE policy_id = ? AND version = ?', [$id, $data['version']])) $errors['version'] = t('Versi ini pernah digunakan untuk polisi ini.');

        $up = null;
        if (!$errors && $hasFile) {
            $up = handle_pdf_upload($_FILES['pdf'], $err);
            if (!$up) $errors['pdf'] = $err;
        }

        if (!$errors) {
            $uid = (int) current_user()['id'];
            $publish = $data['status'] === 'active' && (!$policy || $policy['status'] !== 'active' || $verChanged);
            try {
                db()->beginTransaction();
                if (!$policy) {
                    q('INSERT INTO policies (ref_no, title, description, category_id, version, effective_date, file_path, file_name, file_size, allow_download, status, published_at, created_by, updated_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                      [$data['ref_no'], $data['title'], $data['description'] ?: null, $data['category_id'], $data['version'], $data['effective_date'],
                       $up['path'], $up['name'], $up['size'], $data['allow_download'], $data['status'], $publish ? date('Y-m-d H:i:s') : null, $uid, $uid]);
                    $id = last_id();
                    q('INSERT INTO policy_versions (policy_id, version, effective_date, file_path, file_name, file_size, change_note, created_by) VALUES (?,?,?,?,?,?,?,?)',
                      [$id, $data['version'], $data['effective_date'], $up['path'], $up['name'], $up['size'], $data['change_note'] ?: 'Versi awal', $uid]);
                    log_activity('CREATE_POLICY', 'policy', "Cipta polisi {$data['ref_no']} v{$data['version']}");
                    $dueVal = $vis['due_date'] ?: null;
                    $descs = [];
                    if ($vis['target'] === 'all') {
                        q("INSERT INTO policy_assignments (policy_id, target_type, due_date, assigned_by) VALUES (?, 'all', ?, ?)", [$id, $dueVal, $uid]);
                        $descs[] = 'semua staf';
                    } elseif ($vis['departments']) {
                        $names = array_column(array_filter($depts, fn($d) => in_array((int) $d['id'], $vis['departments'], true)), 'name');
                        foreach ($vis['departments'] as $did) {
                            q("INSERT INTO policy_assignments (policy_id, target_type, department_id, due_date, assigned_by) VALUES (?, 'department', ?, ?, ?)", [$id, $did, $dueVal, $uid]);
                        }
                        $descs[] = 'jabatan ' . implode(', ', $names);
                    }
                    if ($vis['interns']) {
                        q("INSERT INTO policy_assignments (policy_id, target_type, due_date, assigned_by) VALUES (?, 'intern', ?, ?)", [$id, $dueVal, $uid]);
                        $descs[] = 'pelajar intern';
                    }
                    $desc = implode(' + ', $descs);
                    log_activity('ASSIGN_POLICY', 'policy', "Agih {$data['ref_no']} kepada {$desc}" . ($dueVal ? " (tarikh akhir {$dueVal})" : ''));
                } else {
                    $file = $verChanged ? [$up['path'], $up['name'], $up['size']] : [$policy['file_path'], $policy['file_name'], $policy['file_size']];
                    q('UPDATE policies SET ref_no = ?, title = ?, description = ?, category_id = ?, version = ?, effective_date = ?, file_path = ?, file_name = ?, file_size = ?,
                        allow_download = ?, status = ?, published_at = IF(?, NOW(), published_at), updated_by = ? WHERE id = ?',
                      [$data['ref_no'], $data['title'], $data['description'] ?: null, $data['category_id'], $data['version'], $data['effective_date'],
                       $file[0], $file[1], $file[2], $data['allow_download'], $data['status'], $publish ? 1 : 0, $uid, $id]);
                    if ($verChanged) {
                        q('INSERT INTO policy_versions (policy_id, version, effective_date, file_path, file_name, file_size, change_note, created_by) VALUES (?,?,?,?,?,?,?,?)',
                          [$id, $data['version'], $data['effective_date'], $up['path'], $up['name'], $up['size'], $data['change_note'] ?: null, $uid]);
                        log_activity('NEW_VERSION', 'policy', "Versi baharu {$data['ref_no']}: v{$policy['version']} → v{$data['version']}");
                    } else {
                        q('UPDATE policy_versions SET effective_date = ? WHERE policy_id = ? AND version = ?', [$data['effective_date'], $id, $data['version']]);
                        log_activity('UPDATE_POLICY', 'policy', "Kemas kini maklumat polisi {$data['ref_no']} (status: {$data['status']})");
                    }
                }
                db()->commit();
            } catch (Throwable $t) {
                if (db()->inTransaction()) db()->rollBack();
                if ($up) @unlink(BASE_PATH . '/storage/' . $up['path']);
                throw $t;
            }

            if ($publish) {
                $n = notify(assigned_user_ids($id),
                    ($verChanged ? 'Versi baharu: ' : 'Polisi baharu: ') . $data['title'],
                    "Polisi {$data['ref_no']} versi {$data['version']} " . ($verChanged ? 'telah dikemas kini. Sila baca dan buat pengakuan semula.' : 'telah diterbitkan. Sila baca dan buat pengakuan.'),
                    url('staff/policy', ['id' => $id]));
                if ($n) flash('info', t('Notifikasi dihantar kepada {n} staf.', ['n' => $n]));
            }
            flash('success', $policy ? t('Polisi berjaya dikemas kini.') : t('Polisi berjaya ditambah.'));
            redirect('admin/policy/show', ['id' => $id]);
        }
    }

    view('policies/form', [
        'title' => $policy ? t('Kemas Kini Polisi') : t('Tambah Polisi'),
        'subtitle' => $policy ? t('{ref} · versi semasa {v}', ['ref' => $policy['ref_no'], 'v' => $policy['version']]) : t('Isi maklumat dan muat naik dokumen PDF'),
        'policy' => $policy, 'data' => $data, 'errors' => $errors, 'cats' => categories_all(),
        'depts' => $depts, 'vis' => $vis, 'canIntern' => $canIntern, 'internCount' => active_intern_count(),
        'assignments' => $policy ? rows('SELECT pa.target_type, d.name AS dept_name FROM policy_assignments pa LEFT JOIN departments d ON d.id = pa.department_id WHERE pa.policy_id = ? ORDER BY pa.target_type, d.name', [$policy['id']]) : [],
    ]);
}

/** Validasi & simpan fail PDF yang dimuat naik. */
function handle_pdf_upload(array $f, ?string &$err): ?array
{
    $err = null;
    if (!isset($f['error']) || is_array($f['error'])) { $err = t('Muat naik tidak sah.'); return null; }
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) { $err = t('Saiz fail melebihi had pelayan.'); return null; }
    if ($f['error'] !== UPLOAD_ERR_OK) { $err = t('Muat naik gagal (kod {code}). Sila cuba lagi.', ['code' => (int) $f['error']]); return null; }
    $max = (int) config('upload_max_bytes');
    if ($f['size'] > $max) { $err = t('Saiz fail melebihi had {n} MB.', ['n' => round($max / 1048576)]); return null; }
    if ($f['size'] < 100) { $err = t('Fail kosong atau rosak.'); return null; }
    if (!is_uploaded_file($f['tmp_name'])) { $err = t('Muat naik tidak sah.'); return null; }
    if (strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION)) !== 'pdf') { $err = t('Hanya fail berformat PDF (.pdf) dibenarkan.'); return null; }
    if (class_exists('finfo')) {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if ($mime !== 'application/pdf') { $err = t('Kandungan fail bukan PDF yang sah.'); return null; }
    }
    $fh = fopen($f['tmp_name'], 'rb');
    $magic = fread($fh, 5);
    fclose($fh);
    if ($magic !== '%PDF-') { $err = t('Kandungan fail bukan PDF yang sah.'); return null; }

    $stored = bin2hex(random_bytes(16)) . '.pdf';
    $dir = BASE_PATH . '/storage/policies';
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $stored)) { $err = t('Gagal menyimpan fail pada pelayan.'); return null; }
    @chmod($dir . '/' . $stored, 0640);

    $orig = preg_replace('/[^A-Za-z0-9 ._()\-]/', '_', basename((string) $f['name']));
    return ['path' => 'policies/' . $stored, 'name' => mb_substr($orig, 0, 200), 'size' => (int) $f['size']];
}

function policies_show(): void
{
    $id = input_int('id');
    $p = row('SELECT p.*, c.name AS cat_name, cu.name AS creator, uu.name AS updater FROM policies p
        JOIN policy_categories c ON c.id = p.category_id
        LEFT JOIN users cu ON cu.id = p.created_by LEFT JOIN users uu ON uu.id = p.updated_by WHERE p.id = ? AND p.deleted_at IS NULL', [$id]);
    if (!$p) abort(404);

    $versions = rows('SELECT pv.*, u.name AS creator,
        (SELECT COUNT(*) FROM acknowledgements a WHERE a.policy_id = pv.policy_id AND a.policy_version = pv.version) AS acks
        FROM policy_versions pv LEFT JOIN users u ON u.id = pv.created_by WHERE pv.policy_id = ? ORDER BY pv.created_at DESC, pv.id DESC', [$id]);
    $assignments = rows('SELECT pa.*, d.name AS dept_name, u.name AS by_name,
        (SELECT COUNT(*) FROM users x WHERE x.status = \'active\' AND x.role = IF(pa.target_type = \'intern\', \'intern\', \'staff\')
            AND (pa.target_type IN (\'all\', \'intern\') OR x.department_id = pa.department_id)) AS staff_count
        FROM policy_assignments pa LEFT JOIN departments d ON d.id = pa.department_id LEFT JOIN users u ON u.id = pa.assigned_by
        WHERE pa.policy_id = ? ORDER BY pa.target_type, d.name', [$id]);

    $tab = in_array($_GET['tab'] ?? '', ['pending', 'completed'], true) ? $_GET['tab'] : 'all';
    $staffRows = rows('SELECT u.id, u.staff_no, u.name, d.name AS dept, v.due_date, a.acknowledged_at, a.id AS ack_id
        FROM v_assigned v JOIN users u ON u.id = v.user_id LEFT JOIN departments d ON d.id = u.department_id
        LEFT JOIN acknowledgements a ON a.user_id = v.user_id AND a.policy_id = v.policy_id AND a.policy_version = ?
        WHERE v.policy_id = ?' . ($tab === 'pending' ? ' AND a.id IS NULL' : ($tab === 'completed' ? ' AND a.id IS NOT NULL' : ''))
        . ' ORDER BY (a.id IS NULL) DESC, u.name', [$p['version'], $id]);
    $total = (int) val('SELECT COUNT(*) FROM v_assigned WHERE policy_id = ?', [$id]);
    $done = (int) val('SELECT COUNT(*) FROM v_assigned v JOIN acknowledgements a ON a.user_id = v.user_id AND a.policy_id = v.policy_id AND a.policy_version = ? WHERE v.policy_id = ?', [$p['version'], $id]);

    view('policies/show', [
        'title' => $p['title'], 'subtitle' => t('{ref} · Versi {v}', ['ref' => $p['ref_no'], 'v' => $p['version']]),
        'p' => $p, 'versions' => $versions, 'assignments' => $assignments, 'staffRows' => $staffRows, 'tab' => $tab,
        'total' => $total, 'done' => $done, 'depts' => departments_with_staff(),
        'hasAll' => (bool) array_filter($assignments, fn($a) => $a['target_type'] === 'all'),
        'assignedDepts' => array_map('intval', array_column(array_filter($assignments, fn($a) => $a['target_type'] === 'department'), 'department_id')),
        'ackCount' => $ackCount = (int) val('SELECT COUNT(*) FROM acknowledgements WHERE policy_id = ?', [$id]),
        'locked' => policy_locked($p, $ackCount), 'isSuper' => is_super(),
        'hasIntern' => (bool) array_filter($assignments, fn($a) => $a['target_type'] === 'intern'),
        'canIntern' => can_assign_interns(), 'internCount' => active_intern_count(),
    ]);
}

function policies_status(): void
{
    $id = input_int('id');
    $status = input('status');
    $p = row('SELECT * FROM policies WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$p || !in_array($status, ['draft', 'active', 'archived'], true)) abort(404);
    if ($p['status'] === $status) redirect('admin/policy/show', ['id' => $id]);

    $publish = $status === 'active';
    q('UPDATE policies SET status = ?, published_at = IF(?, NOW(), published_at), updated_by = ? WHERE id = ?', [$status, $publish ? 1 : 0, current_user()['id'], $id]);
    log_activity('POLICY_STATUS', 'policy', "Status {$p['ref_no']}: {$p['status']} → {$status}");
    if ($publish) {
        $n = notify(assigned_user_ids($id), 'Polisi baharu: ' . $p['title'], "Polisi {$p['ref_no']} versi {$p['version']} telah diterbitkan. Sila baca dan buat pengakuan.", url('staff/policy', ['id' => $id]));
        flash('success', t('Polisi diterbitkan. Notifikasi dihantar kepada {n} staf.', ['n' => $n]));
    } else {
        flash('success', $status === 'archived' ? t('Polisi diarkibkan dan tidak lagi dipaparkan kepada staf.') : t('Polisi ditukar ke status draf.'));
    }
    redirect('admin/policy/show', ['id' => $id]);
}

function policies_delete(): void
{
    $id = input_int('id');
    $p = row('SELECT * FROM policies WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$p) abort(404);
    $acks = (int) val('SELECT COUNT(*) FROM acknowledgements WHERE policy_id = ?', [$id]);
    if (policy_locked($p, $acks)) {
        flash('danger', t('Polisi ini dikunci dan tidak boleh dipadam. Hanya Super Admin boleh membuka kunci.'));
        redirect('admin/policy/show', ['id' => $id]);
    }
    if ($acks > 0) {
        // Ada rekod pengakuan: sembunyikan polisi, rekod pengakuan kekal sebagai bukti
        db()->beginTransaction();
        q('DELETE FROM policy_assignments WHERE policy_id = ?', [$id]);
        q("UPDATE policies SET status = 'archived', deleted_at = NOW(), deleted_by = ? WHERE id = ?", [current_user()['id'], $id]);
        db()->commit();
        log_activity('DELETE_POLICY', 'policy', "Padam polisi {$p['ref_no']} ({$p['title']}); {$acks} rekod pengakuan disimpan");
        flash('success', t('Polisi dipadam. {n} rekod pengakuan staf kekal tersimpan dalam Rekod Pengakuan.', ['n' => $acks]));
        redirect('admin/policies');
    }
    $files = array_column(rows('SELECT file_path FROM policy_versions WHERE policy_id = ?', [$id]), 'file_path');
    $files[] = $p['file_path'];
    q('DELETE FROM policies WHERE id = ?', [$id]);
    foreach (array_unique($files) as $f) {
        $path = realpath(BASE_PATH . '/storage/' . $f);
        if ($path && str_starts_with($path, realpath(BASE_PATH . '/storage'))) @unlink($path);
    }
    log_activity('DELETE_POLICY', 'policy', "Padam polisi {$p['ref_no']} ({$p['title']})");
    flash('success', t('Polisi berjaya dipadam.'));
    redirect('admin/policies');
}

function policies_lock(): void
{
    if (!is_super()) abort(403);
    $id = input_int('id');
    $p = row('SELECT * FROM policies WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$p) abort(404);
    $lock = input('lock') === '1';
    q('UPDATE policies SET locked = ? WHERE id = ?', [$lock ? 1 : 0, $id]);
    log_activity($lock ? 'LOCK_POLICY' : 'UNLOCK_POLICY', 'policy', ($lock ? 'Kunci' : 'Buka kunci') . " polisi {$p['ref_no']}");
    flash('success', $lock ? t('Polisi {ref} dikunci. Tiada sesiapa boleh memadamnya.', ['ref' => $p['ref_no']]) : t('Kunci polisi {ref} dibuka. Polisi ini kini boleh dipadam.', ['ref' => $p['ref_no']]));
    input('back') === 'list' ? redirect('admin/policies') : redirect('admin/policy/show', ['id' => $id]);
}

function policies_assign(): void
{
    $id = input_int('policy_id');
    $p = row('SELECT * FROM policies WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$p) abort(404);
    $target = input('target');
    $due = input('due_date');
    $deptIds = array_values(array_unique(array_filter(array_map('intval', is_array($_POST['departments'] ?? null) ? $_POST['departments'] : []))));

    if (!in_array($target, ['all', 'department'], true)) { flash('danger', t('Sila pilih sasaran agihan.')); redirect('admin/policy/show', ['id' => $id]); }
    if ($due !== '' && !valid_date($due)) { flash('danger', t('Tarikh akhir tidak sah.')); redirect('admin/policy/show', ['id' => $id]); }
    $canIntern = can_assign_interns();
    $wantIntern = $canIntern && !empty($_POST['interns']);
    if ($deptIds) $deptIds = array_map('intval', array_column(rows("SELECT id FROM departments WHERE status = 'active' AND id IN (" . implode(',', $deptIds) . ')'), 'id'));
    if ($target === 'department' && !$deptIds && !$wantIntern) {
        flash('danger', $canIntern ? t('Sila pilih sekurang-kurangnya satu jabatan atau intern.') : t('Sila pilih sekurang-kurangnya satu jabatan.'));
        redirect('admin/policy/show', ['id' => $id]);
    }

    $before = assigned_user_ids($id);
    $uid = current_user()['id'];
    $dueVal = $due ?: null;
    $descs = [];
    if ($target === 'department' && !$deptIds) {
        // Intern sahaja: buang semua agihan staf
        q("DELETE FROM policy_assignments WHERE policy_id = ? AND target_type IN ('all', 'department')", [$id]);
    } elseif ($target === 'all') {
        q("DELETE FROM policy_assignments WHERE policy_id = ? AND target_type = 'department'", [$id]);
        $ex = val("SELECT id FROM policy_assignments WHERE policy_id = ? AND target_type = 'all'", [$id]);
        if ($ex) q('UPDATE policy_assignments SET due_date = COALESCE(?, due_date), assigned_by = ? WHERE id = ?', [$dueVal, $uid, $ex]);
        else q("INSERT INTO policy_assignments (policy_id, target_type, due_date, assigned_by) VALUES (?, 'all', ?, ?)", [$id, $dueVal, $uid]);
        $descs[] = 'semua staf';
    } else {
        $names = [];
        q("DELETE FROM policy_assignments WHERE policy_id = ? AND (target_type = 'all' OR (target_type = 'department' AND department_id NOT IN (" . implode(',', $deptIds) . ')))', [$id]);
        foreach ($deptIds as $did) {
            $d = row("SELECT id, name FROM departments WHERE id = ? AND status = 'active'", [$did]);
            if (!$d) continue;
            $names[] = $d['name'];
            $ex = val("SELECT id FROM policy_assignments WHERE policy_id = ? AND target_type = 'department' AND department_id = ?", [$id, $did]);
            if ($ex) q('UPDATE policy_assignments SET due_date = COALESCE(?, due_date), assigned_by = ? WHERE id = ?', [$dueVal, $uid, $ex]);
            else q("INSERT INTO policy_assignments (policy_id, target_type, department_id, due_date, assigned_by) VALUES (?, 'department', ?, ?, ?)", [$id, $did, $dueVal, $uid]);
        }
        $descs[] = 'jabatan ' . implode(', ', $names);
    }
    if ($canIntern) {
        $ex = val("SELECT id FROM policy_assignments WHERE policy_id = ? AND target_type = 'intern'", [$id]);
        if ($wantIntern) {
            if ($ex) q('UPDATE policy_assignments SET due_date = COALESCE(?, due_date), assigned_by = ? WHERE id = ?', [$dueVal, $uid, $ex]);
            else q("INSERT INTO policy_assignments (policy_id, target_type, due_date, assigned_by) VALUES (?, 'intern', ?, ?)", [$id, $dueVal, $uid]);
            $descs[] = 'pelajar intern';
        } elseif ($ex) {
            q('DELETE FROM policy_assignments WHERE id = ?', [$ex]);
        }
    }
    $desc = $descs ? implode(' + ', $descs) : 'tiada';
    $newUsers = array_diff(assigned_user_ids($id), $before);
    log_activity('ASSIGN_POLICY', 'policy', "Agih {$p['ref_no']} kepada {$desc}" . ($due ? " (tarikh akhir {$due})" : ''));

    $removed = count(array_diff($before, assigned_user_ids($id)));
    $msg = t('Capaian disimpan. {n} staf baharu menerima polisi ini.', ['n' => count($newUsers)]);
    if ($removed) $msg .= ' ' . t('{n} staf tidak lagi mempunyai capaian.', ['n' => $removed]);
    if ($p['status'] === 'active' && $newUsers) {
        notify($newUsers, 'Polisi baharu: ' . $p['title'], "Polisi {$p['ref_no']} versi {$p['version']} telah diagihkan kepada anda" . ($due ? ' (tarikh akhir ' . fdate($due) . ')' : '') . '. Sila baca dan buat pengakuan.', url('staff/policy', ['id' => $id]));
        $msg .= ' ' . t('Notifikasi telah dihantar.');
    } elseif ($p['status'] !== 'active') {
        $msg .= ' ' . t('Notifikasi akan dihantar apabila polisi diterbitkan (status Aktif).');
    }
    flash('success', $msg);
    redirect('admin/policy/show', ['id' => $id]);
}

function policies_unassign(): void
{
    $a = row('SELECT pa.*, p.ref_no, d.name AS dept FROM policy_assignments pa JOIN policies p ON p.id = pa.policy_id LEFT JOIN departments d ON d.id = pa.department_id WHERE pa.id = ?', [input_int('id')]);
    if (!$a) abort(404);
    if ($a['target_type'] === 'intern' && !can_assign_interns()) {
        flash('danger', t('Hanya Admin Sumber Manusia boleh mengubah agihan polisi kepada intern.'));
        redirect('admin/policy/show', ['id' => $a['policy_id']]);
    }
    q('DELETE FROM policy_assignments WHERE id = ?', [$a['id']]);
    log_activity('UNASSIGN_POLICY', 'policy', "Buang agihan {$a['ref_no']} daripada " . ($a['target_type'] === 'all' ? 'semua staf' : ($a['target_type'] === 'intern' ? 'pelajar intern' : 'jabatan ' . $a['dept'])));
    flash('success', t('Agihan dibuang. Rekod pengakuan sedia ada kekal tersimpan.'));
    redirect('admin/policy/show', ['id' => $a['policy_id']]);
}

/* ---------------- Kategori ---------------- */
function categories_index(): void
{
    $edit = input_int('edit') ? row('SELECT * FROM policy_categories WHERE id = ?', [input_int('edit')]) : null;
    $errors = [];
    $data = $edit ?: ['id' => 0, 'name' => '', 'description' => ''];
    if (is_post()) {
        $data = ['id' => input_int('id'), 'name' => input('name'), 'description' => input('description')];
        if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 100) $errors['name'] = t('Nama kategori 2–100 aksara.');
        elseif (val('SELECT id FROM policy_categories WHERE name = ? AND id <> ?', [$data['name'], $data['id']])) $errors['name'] = t('Kategori ini sudah wujud.');
        if (mb_strlen($data['description']) > 255) $errors['description'] = t('Keterangan maksimum 255 aksara.');
        if (!$errors) {
            if ($data['id']) {
                q('UPDATE policy_categories SET name = ?, description = ? WHERE id = ?', [$data['name'], $data['description'] ?: null, $data['id']]);
                log_activity('UPDATE_CATEGORY', 'category', "Kemas kini kategori {$data['name']}");
            } else {
                q('INSERT INTO policy_categories (name, description) VALUES (?,?)', [$data['name'], $data['description'] ?: null]);
                log_activity('CREATE_CATEGORY', 'category', "Cipta kategori {$data['name']}");
            }
            flash('success', t('Kategori disimpan.'));
            redirect('admin/categories');
        }
        $edit = $data['id'] ? $data : null;
    }
    $list = rows('SELECT c.*, (SELECT COUNT(*) FROM policies p WHERE p.category_id = c.id AND p.deleted_at IS NULL) AS n FROM policy_categories c ORDER BY c.name');
    view('policies/categories', ['title' => t('Kategori Polisi'), 'subtitle' => t('Kumpulan pengelasan dokumen polisi'), 'list' => $list, 'data' => $data, 'edit' => $edit, 'errors' => $errors]);
}

function categories_delete(): void
{
    $c = row('SELECT * FROM policy_categories WHERE id = ?', [input_int('id')]);
    if (!$c) abort(404);
    if (val('SELECT COUNT(*) FROM policies WHERE category_id = ?', [$c['id']])) {
        flash('danger', t('Kategori masih digunakan oleh polisi dan tidak boleh dipadam.'));
    } else {
        q('DELETE FROM policy_categories WHERE id = ?', [$c['id']]);
        log_activity('DELETE_CATEGORY', 'category', "Padam kategori {$c['name']}");
        flash('success', t('Kategori dipadam.'));
    }
    redirect('admin/categories');
}
