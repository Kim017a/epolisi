<?php
/* ------------------------------------------------------------------
 *  Borang BYOD pelajar intern
 *  Admin Sumber Manusia muat naik borang rasmi & hantar → intern muat turun,
 *  isi & tandatangan, kemudian muat naik semula → HR lihat / cetak
 * ------------------------------------------------------------------ */

/** Jenis fail yang dibenarkan: sambungan => [MIME, tandatangan bait awal] */
const BYOD_TYPES = [
    'pdf'  => ['application/pdf', '%PDF-'],
    'jpg'  => ['image/jpeg', "\xFF\xD8\xFF"],
    'jpeg' => ['image/jpeg', "\xFF\xD8\xFF"],
    'png'  => ['image/png', "\x89PNG"],
];

function byod_guard_admin(): void
{
    if (!can_assign_interns()) abort(403, t('Hanya Admin Sumber Manusia boleh mengurus borang BYOD intern.'));
}

function byod_guard_intern(): array
{
    $u = current_user();
    if (($u['role'] ?? '') !== 'intern') abort(403, t('Borang BYOD hanya untuk pelajar intern.'));
    return $u;
}

/** Penerima notifikasi bila intern menghantar borang: pengirim + semua Admin HR aktif. */
function byod_hr_recipients(?int $sender): array
{
    $ids = $sender ? [$sender] : [];
    foreach (rows("SELECT u.* FROM users u JOIN departments d ON d.id = u.department_id WHERE u.role = 'admin' AND u.status = 'active' AND d.code = ?", [HR_DEPT_CODE]) as $a) {
        if (can_assign_interns($a)) $ids[] = (int) $a['id'];
    }
    return array_values(array_unique($ids));
}

function byod_load(int $id): ?array
{
    return row('SELECT f.*, u.staff_no, u.name, u.email, d.name AS dept, s.name AS sender
        FROM byod_forms f JOIN users u ON u.id = f.user_id LEFT JOIN departments d ON d.id = u.department_id
        LEFT JOIN users s ON s.id = f.sent_by WHERE f.id = ?', [$id]);
}

/** Validasi & simpan fail dimuat naik ke storage/byod. $allowed = senarai sambungan daripada BYOD_TYPES. */
function byod_store_upload(?array $f, array $allowed, ?string &$err): ?array
{
    $err = null;
    if (!$f || !isset($f['error']) || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) { $err = t('Sila pilih fail untuk dimuat naik.'); return null; }
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) { $err = t('Saiz fail melebihi had pelayan.'); return null; }
    if ($f['error'] !== UPLOAD_ERR_OK) { $err = t('Muat naik gagal (kod {code}). Sila cuba lagi.', ['code' => (int) $f['error']]); return null; }
    $max = (int) config('upload_max_bytes');
    if ($f['size'] > $max) { $err = t('Saiz fail melebihi had {n} MB.', ['n' => round($max / 1048576)]); return null; }
    if ($f['size'] < 100) { $err = t('Fail kosong atau rosak.'); return null; }
    if (!is_uploaded_file($f['tmp_name'])) { $err = t('Muat naik tidak sah.'); return null; }

    $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
    $bad = count($allowed) > 1 ? t('Hanya fail PDF, JPG atau PNG dibenarkan.') : t('Hanya fail berformat PDF (.pdf) dibenarkan.');
    if (!in_array($ext, $allowed, true) || !isset(BYOD_TYPES[$ext])) { $err = $bad; return null; }
    [$mime, $magic] = BYOD_TYPES[$ext];
    if (class_exists('finfo') && (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) !== $mime) { $err = t('Kandungan fail tidak sepadan dengan jenisnya.'); return null; }
    $fh = fopen($f['tmp_name'], 'rb');
    $head = fread($fh, strlen($magic));
    fclose($fh);
    if ($head !== $magic) { $err = t('Kandungan fail tidak sepadan dengan jenisnya.'); return null; }

    $dir = BASE_PATH . '/storage/byod';
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    $stored = bin2hex(random_bytes(16)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $stored)) { $err = t('Gagal menyimpan fail pada pelayan.'); return null; }
    @chmod($dir . '/' . $stored, 0640);
    $orig = preg_replace('/[^A-Za-z0-9 ._()\-]/', '_', basename((string) $f['name']));
    return ['path' => 'byod/' . $stored, 'name' => mb_substr($orig, 0, 200), 'size' => (int) $f['size'], 'mime' => $mime];
}

/** Padam fail storan jika tiada rekod lain yang masih merujuknya. */
function byod_unlink(?string $rel): void
{
    if (!$rel || val('SELECT COUNT(*) FROM byod_forms WHERE template_path = ? OR file_path = ?', [$rel, $rel])) return;
    $base = realpath(BASE_PATH . '/storage/byod');
    $path = realpath(BASE_PATH . '/storage/' . $rel);
    if ($base && $path && str_starts_with($path, $base . DIRECTORY_SEPARATOR)) @unlink($path);
}

/* ---------------- Fail (templat & borang diisi) ---------------- */
function byod_file(): void
{
    $u = current_user();
    $f = byod_load(input_int('id'));
    $kind = input('k') === 'template' ? 'template' : 'submission';
    $dl = input('dl') === '1';
    if (!$f) abort(404);
    $isHr = can_assign_interns($u);
    $isOwner = (int) $f['user_id'] === (int) $u['id'];
    if (!$isHr && !$isOwner) {
        log_activity('ACCESS_DENIED', 'security', "Cubaan akses fail borang BYOD #{$f['id']}");
        abort(403);
    }
    if ($kind === 'template') {
        [$rel, $name, $mime] = [$f['template_path'], $f['template_name'], 'application/pdf'];
    } else {
        if ($f['status'] !== 'submitted' || !$f['file_path']) abort(404);
        [$rel, $name, $mime] = [$f['file_path'], $f['file_name'], $f['file_mime'] ?: 'application/pdf'];
    }
    $base = realpath(BASE_PATH . '/storage');
    $path = realpath(BASE_PATH . '/storage/' . $rel);
    if (!$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) abort(404, t('Fail tidak dijumpai pada pelayan.'));
    if ($dl && $kind === 'template' && $isOwner) log_activity('BYOD_DOWNLOAD', 'byod', 'Muat turun borang BYOD');

    header_remove('Content-Security-Policy');
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: ' . ($dl ? 'attachment' : 'inline') . '; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $name) . '"');
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

/* ---------------- Admin HR ---------------- */
function byod_admin_index(): void
{
    byod_guard_admin();
    $tab = in_array($_GET['tab'] ?? '', ['pending', 'submitted'], true) ? $_GET['tab'] : 'all';
    $q = input('q');
    $w = []; $p = [];
    if ($tab !== 'all') { $w[] = 'f.status = ?'; $p[] = $tab; }
    if ($q !== '') { $w[] = '(u.name LIKE ? OR u.staff_no LIKE ?)'; array_push($p, "%{$q}%", "%{$q}%"); }
    $sql = 'SELECT f.id, f.status, f.sent_at, f.due_date, f.submitted_at, f.file_name, f.file_mime, f.template_name, u.staff_no, u.name, d.name AS dept, s.name AS sender
        FROM byod_forms f JOIN users u ON u.id = f.user_id LEFT JOIN departments d ON d.id = u.department_id LEFT JOIN users s ON s.id = f.sent_by'
        . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY f.status = \'submitted\' DESC, COALESCE(f.submitted_at, f.sent_at) DESC';
    $counts = array_column(rows('SELECT status, COUNT(*) n FROM byod_forms GROUP BY status'), 'n', 'status') + ['pending' => 0, 'submitted' => 0];
    $interns = rows("SELECT u.id, u.staff_no, u.name, d.name AS dept,
            (SELECT COUNT(*) FROM byod_forms f WHERE f.user_id = u.id AND f.status = 'pending') AS has_pending,
            (SELECT COUNT(*) FROM byod_forms f WHERE f.user_id = u.id AND f.status = 'submitted') AS has_submitted
        FROM users u LEFT JOIN departments d ON d.id = u.department_id
        WHERE u.role = 'intern' AND u.status = 'active' ORDER BY u.name");
    view('byod/admin_index', [
        'title' => t('Borang BYOD Intern'), 'subtitle' => t('Muat naik borang BYOD, hantar kepada pelajar intern dan semak borang yang telah diisi'),
        'pg' => paginate($sql, $p, 15), 'tab' => $tab, 'q' => $q, 'counts' => $counts, 'interns' => $interns,
    ]);
}

function byod_send(): void
{
    byod_guard_admin();
    $ids = array_values(array_unique(array_filter(array_map('intval', is_array($_POST['interns'] ?? null) ? $_POST['interns'] : []))));
    $due = input('due_date');
    $note = mb_substr(input('note'), 0, 500);
    if (!$ids) { flash('danger', t('Sila pilih sekurang-kurangnya seorang intern.')); redirect('admin/byod'); }
    if ($due !== '' && (!valid_date($due) || $due < date('Y-m-d'))) { flash('danger', t('Tarikh akhir tidak sah.')); redirect('admin/byod'); }

    $targets = [];
    foreach ($ids as $id) {
        $u = row("SELECT id, staff_no FROM users WHERE id = ? AND role = 'intern' AND status = 'active'", [$id]);
        if ($u && !val("SELECT id FROM byod_forms WHERE user_id = ? AND status = 'pending'", [$id])) $targets[(int) $u['id']] = $u['staff_no'];
    }
    $skipped = count($ids) - count($targets);
    if (!$targets) { flash('info', t('{n} intern dilangkau kerana masih ada borang yang belum diisi.', ['n' => $skipped])); redirect('admin/byod'); }

    $tpl = byod_store_upload($_FILES['template'] ?? null, ['pdf'], $err);
    if (!$tpl) { flash('danger', t('Borang BYOD: {err}', ['err' => $err])); redirect('admin/byod'); }

    $uid = (int) current_user()['id'];
    foreach (array_keys($targets) as $id) {
        q('INSERT INTO byod_forms (user_id, sent_by, due_date, note, template_path, template_name) VALUES (?,?,?,?,?,?)',
          [$id, $uid, $due ?: null, $note ?: null, $tpl['path'], $tpl['name']]);
    }
    notify(array_keys($targets), 'Borang BYOD perlu diisi', 'Sila muat turun Borang Pendaftaran Peranti Peribadi (BYOD), isi dan tandatangan, kemudian muat naik semula' . ($due ? ' sebelum ' . fdate($due) : '') . '.', url('staff/byod'));
    log_activity('BYOD_SEND', 'byod', "Hantar borang BYOD ({$tpl['name']}) kepada " . implode(', ', $targets) . ($due ? " (tarikh akhir {$due})" : ''));
    flash('success', t('Borang BYOD dihantar kepada {n} intern. Notifikasi telah dihantar.', ['n' => count($targets)]));
    if ($skipped) flash('info', t('{n} intern dilangkau kerana masih ada borang yang belum diisi.', ['n' => $skipped]));
    redirect('admin/byod');
}

function byod_admin_view(): void
{
    byod_guard_admin();
    $f = byod_load(input_int('id'));
    if (!$f) abort(404);
    if ($f['status'] === 'submitted') log_activity('BYOD_VIEW', 'byod', "Lihat borang BYOD {$f['staff_no']}");
    view('byod/admin_view', ['title' => t('Borang BYOD'), 'subtitle' => $f['name'] . ' · ' . $f['staff_no'], 'f' => $f]);
}

function byod_cancel(): void
{
    byod_guard_admin();
    $f = byod_load(input_int('id'));
    if (!$f) abort(404);
    if ($f['status'] !== 'pending') { flash('danger', t('Borang yang telah dihantar oleh intern tidak boleh dibatalkan.')); redirect('admin/byod/view', ['id' => $f['id']]); }
    q("DELETE FROM byod_forms WHERE id = ? AND status = 'pending'", [$f['id']]);
    byod_unlink($f['template_path']);
    log_activity('BYOD_CANCEL', 'byod', "Batal borang BYOD {$f['staff_no']}");
    flash('success', t('Borang BYOD untuk {name} dibatalkan.', ['name' => $f['name']]));
    redirect('admin/byod');
}

/* ---------------- Intern ---------------- */
function byod_my(): void
{
    $u = byod_guard_intern();
    $forms = rows('SELECT f.*, s.name AS sender FROM byod_forms f LEFT JOIN users s ON s.id = f.sent_by
        WHERE f.user_id = ? ORDER BY f.status = \'pending\' DESC, f.sent_at DESC', [$u['id']]);
    view('byod/my', ['title' => t('Borang BYOD'), 'subtitle' => t('Borang pendaftaran peranti peribadi daripada Admin Sumber Manusia'), 'forms' => $forms]);
}

function byod_fill(): void
{
    $u = byod_guard_intern();
    $f = byod_load(input_int('id'));
    if (!$f || (int) $f['user_id'] !== (int) $u['id']) abort(404);
    $errors = [];
    $agree = false;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($f['status'] !== 'pending') { flash('info', t('Borang ini telah dihantar.')); redirect('staff/byod/form', ['id' => $f['id']]); }
        $agree = !empty($_POST['agree']);
        if (!$agree) $errors['agree'] = t('Sila sahkan bahawa borang telah diisi dengan lengkap dan ditandatangani.');
        $up = null;
        if (!$errors) {
            $up = byod_store_upload($_FILES['file'] ?? null, ['pdf', 'jpg', 'jpeg', 'png'], $err);
            if (!$up) $errors['file'] = $err;
        }
        if (!$errors) {
            q("UPDATE byod_forms SET status = 'submitted', file_path = ?, file_name = ?, file_size = ?, file_mime = ?, submitted_at = NOW(), ip_address = ?
                WHERE id = ? AND status = 'pending'", [$up['path'], $up['name'], $up['size'], $up['mime'], client_ip(), $f['id']]);
            log_activity('BYOD_SUBMIT', 'byod', "Hantar borang BYOD yang telah diisi ({$up['name']})");
            notify(byod_hr_recipients($f['sent_by'] ? (int) $f['sent_by'] : null), 'Borang BYOD diterima: ' . $u['name'],
                "{$u['name']} ({$u['staff_no']}) telah memuat naik borang BYOD yang telah diisi.", url('admin/byod/view', ['id' => $f['id']]));
            flash('success', t('Terima kasih! Borang BYOD anda telah dihantar kepada Admin Sumber Manusia.'));
            redirect('staff/byod/form', ['id' => $f['id']]);
        }
    }

    view('byod/fill', [
        'title' => t('Borang BYOD'), 'subtitle' => t('Muat turun, isi dan muat naik semula borang pendaftaran peranti peribadi'),
        'f' => $f, 'errors' => $errors, 'agree' => $agree,
    ]);
}
