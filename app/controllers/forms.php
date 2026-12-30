<?php
/* ------------------------------------------------------------------
 *  Pengurusan Borang (Lampiran 2, 3, 4 dan templat lain)
 *  Admin bermodul 'forms' (dan Super Admin) memilih borang dan penerima (staf / intern / vendor)
 *  → penerima isi borang dalam talian → kelulusan berperingkat dalam sistem → cetak.
 *  Templat (form_templates) boleh diedit: medan, tajuk, arahan, akuan, undang-undang,
 *  peringkat kelulusan dan peranan penerima. Borang yang dihantar menyimpan salinan
 *  medan, teks dan peringkat kelulusan semasa ia diisi.
 * ------------------------------------------------------------------ */

/** Jenis fail lampiran lama: sambungan => [MIME, tandatangan bait awal] */
const FORM_FILE_TYPES = [
    'pdf'  => ['application/pdf', '%PDF-'],
    'jpg'  => ['image/jpeg', "\xFF\xD8\xFF"],
    'jpeg' => ['image/jpeg', "\xFF\xD8\xFF"],
    'png'  => ['image/png', "\x89PNG"],
];

/** Jenis medan pembina borang: jenis => [label, ikon] */
const FORM_FIELD_TYPES = [
    'text'     => ['Teks pendek', 'fa-font'],
    'textarea' => ['Teks panjang', 'fa-align-left'],
    'number'   => ['Nombor', 'fa-hashtag'],
    'date'     => ['Tarikh', 'fa-calendar-days'],
    'select'   => ['Pilihan (senarai)', 'fa-list-ul'],
    'ic'       => ['No. kad pengenalan', 'fa-id-card'],
    'tick'     => ['Kotak tanda (Ya / Tidak)', 'fa-square-check'],
    'table'    => ['Jadual (baris berulang)', 'fa-table-list'],
];
const FORM_MAX_FIELDS = 40;
const FORM_MAX_ROWS = 20;
const FORM_MAX_STEPS = 5;
/** Pasangan tarikh mula/tamat yang disemak susunannya. */
const FORM_DATE_PAIRS = [['intern_start', 'intern_end'], ['exempt_start', 'exempt_end']];

function forms_guard_admin(): void
{
    if (!can('forms')) abort(403, t('Anda tidak diberi akses kepada modul "{module}". Sila hubungi Super Admin jika anda memerlukan akses.', ['module' => t('Pengurusan Borang')]));
}

function forms_guard_member(): array
{
    $u = current_user();
    if (!is_member_role($u['role'] ?? '')) abort(403);
    return $u;
}

/* ---------------- Templat ---------------- */
function forms_tpl_norm(array $t): array
{
    $t['roles_list'] = array_values(array_intersect(MEMBER_ROLES, explode(',', (string) $t['roles'])));
    $t['steps_list'] = array_values(array_filter((array) json_decode((string) $t['steps'], true), 'is_string'));
    return $t;
}

function forms_templates(): array
{
    $out = [];
    foreach (rows('SELECT t.*, u.name AS updated_name FROM form_templates t LEFT JOIN users u ON u.id = t.updated_by ORDER BY t.sort_order, t.name') as $t) {
        $out[$t['code']] = forms_tpl_norm($t);
    }
    return $out;
}

function forms_template(string $code): ?array
{
    $t = row('SELECT t.*, u.name AS updated_name FROM form_templates t LEFT JOIN users u ON u.id = t.updated_by WHERE t.code = ?', [$code]);
    return $t ? forms_tpl_norm($t) : null;
}

/* ---------------- Borang ---------------- */
function forms_load(int $id): ?array
{
    return row('SELECT f.*, u.staff_no, u.name, u.email, u.role AS user_role, u.company, d.name AS dept, s.name AS sender,
            t.name AS tpl_name, t.ref_prefix, t.icon AS tpl_icon
        FROM form_submissions f JOIN users u ON u.id = f.user_id LEFT JOIN departments d ON d.id = u.department_id
        LEFT JOIN users s ON s.id = f.sent_by JOIN form_templates t ON t.code = f.template_code WHERE f.id = ?', [$id]);
}

function forms_ref(array $f): string
{
    return ($f['ref_prefix'] ?? 'BRG') . '-' . str_pad((string) $f['id'], 5, '0', STR_PAD_LEFT);
}

/** Peringkat kelulusan borang: salinan pada borang, atau peringkat templat semasa (borang belum diisi). */
function forms_steps(array $f): array
{
    $s = json_decode((string) ($f['steps_json'] ?? ''), true);
    if (!is_array($s)) $s = (array) json_decode((string) val('SELECT steps FROM form_templates WHERE code = ?', [$f['template_code']]), true);
    return array_values(array_filter($s, 'is_string'));
}

function forms_approvals(int $id): array
{
    return rows('SELECT a.*, u.name AS actor FROM form_approvals a LEFT JOIN users u ON u.id = a.acted_by WHERE a.form_id = ? ORDER BY a.step_no', [$id]);
}

/** Status paparan: pending / submitted / approved / rejected => kunci badge. */
function forms_badge(string $status): string
{
    return badge('form_' . $status);
}

/** Penerima notifikasi bila borang dihantar: pengirim + semua admin aktif bermodul Pengurusan Borang. */
function forms_admin_recipients(?int $sender): array
{
    $ids = $sender ? [$sender] : [];
    foreach (rows("SELECT u.id FROM users u JOIN admin_permissions p ON p.user_id = u.id AND p.permission = 'forms' WHERE u.role = 'admin' AND u.status = 'active'") as $a) $ids[] = (int) $a['id'];
    return array_values(array_unique($ids));
}

/** Padam fail storan lama jika tiada rekod lain yang masih merujuknya. */
function forms_unlink(?string $rel): void
{
    if (!$rel || val('SELECT COUNT(*) FROM form_submissions WHERE template_path = ? OR file_path = ?', [$rel, $rel])) return;
    $base = realpath(BASE_PATH . '/storage/byod');
    $path = realpath(BASE_PATH . '/storage/' . $rel);
    if ($base && $path && str_starts_with($path, $base . DIRECTORY_SEPARATOR)) @unlink($path);
}

/** Pecah teks berbilang baris kepada senarai perkara (buang nombor / bullet di depan). */
function forms_points(?string $text): array
{
    $out = [];
    foreach (preg_split('/\R/', (string) $text) as $line) {
        $line = trim(preg_replace('/^\s*(?:\d+[.)]|\([a-z]\)|[-•*])\s*/u', '', $line));
        if ($line !== '') $out[] = $line;
    }
    return $out;
}

/* ---------------- Medan ---------------- */
function forms_field_norm(array $x): ?array
{
    $type = isset(FORM_FIELD_TYPES[$x['type'] ?? '']) ? $x['type'] : null;
    $key = (string) ($x['key'] ?? '');
    $label = trim((string) ($x['label'] ?? ''));
    if (!$type || !preg_match('/^[a-z][a-z0-9_]{0,39}$/', $key) || $label === '') return null;
    $opts = array_values(array_filter(array_map(fn($o) => mb_substr(trim((string) $o), 0, 100), (array) ($x['options'] ?? [])), 'strlen'));
    $hasOpts = in_array($type, ['select', 'table'], true);
    return [
        'key' => $key, 'section' => mb_substr(trim((string) ($x['section'] ?? '')) ?: 'Maklumat', 0, 60), 'label' => mb_substr($label, 0, 100),
        'type' => $type, 'required' => !empty($x['required']), 'placeholder' => mb_substr(trim((string) ($x['placeholder'] ?? '')), 0, 100),
        'upper' => $type === 'text' && !empty($x['upper']),
        'options' => $hasOpts ? array_slice(array_values(array_unique($opts)), 0, $type === 'table' ? 6 : 30) : [],
    ];
}

function forms_fields(?string $json): array
{
    $out = [];
    foreach ((array) json_decode((string) $json, true) as $x) {
        if (is_array($x) && ($n = forms_field_norm($x))) $out[$n['key']] = $n;
    }
    return array_values($out);
}

function forms_sections(array $fields): array
{
    $g = [];
    foreach ($fields as $fd) $g[$fd['section']][] = $fd;
    return $g;
}

/** Baca medan daripada pembina borang (POST fields[]). */
function forms_parse_fields(array $rows, array &$errors): array
{
    $out = []; $used = [];
    foreach (array_values($rows) as $i => $r) {
        if (!is_array($r)) continue;
        $n = $i + 1;
        $label = trim(preg_replace('/\s+/u', ' ', (string) ($r['label'] ?? '')));
        $type = (string) ($r['type'] ?? 'text');
        if ($label === '') { $errors["fields.$i"] = t('Medan #{n}: sila isi label soalan.', ['n' => $n]); continue; }
        if (!isset(FORM_FIELD_TYPES[$type])) { $errors["fields.$i"] = t('Medan #{n}: jenis tidak sah.', ['n' => $n]); continue; }
        $opts = in_array($type, ['select', 'table'], true) ? array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/', (string) ($r['options'] ?? ''))), 'strlen'))) : [];
        if ($type === 'select' && count($opts) < 2) $errors["fields.$i"] = t('Medan #{n} ({label}): senarai pilihan perlu sekurang-kurangnya 2 pilihan (satu baris satu pilihan).', ['n' => $n, 'label' => $label]);
        if ($type === 'table' && (count($opts) < 1 || count($opts) > 6)) $errors["fields.$i"] = t('Medan #{n} ({label}): jadual perlu 1 hingga 6 lajur (satu baris satu lajur).', ['n' => $n, 'label' => $label]);
        $key = (string) ($r['key'] ?? '');
        if (!preg_match('/^[a-z][a-z0-9_]{0,39}$/', $key) || isset($used[$key])) {
            $base = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $label) ?: 'medan')), '_') ?: 'medan';
            if (!preg_match('/^[a-z]/', $base)) $base = 'f_' . $base;
            $base = substr($base, 0, 30);
            $key = $base; $k = 2;
            while (isset($used[$key])) $key = $base . '_' . $k++;
        }
        $used[$key] = true;
        $fd = forms_field_norm(['key' => $key, 'section' => $r['section'] ?? '', 'label' => $label, 'type' => $type, 'required' => !empty($r['required']),
            'placeholder' => $r['placeholder'] ?? '', 'upper' => !empty($r['upper']), 'options' => $opts]);
        if ($fd) $out[] = $fd;
    }
    if (!$out && !$errors) $errors['fields'] = t('Borang mesti mempunyai sekurang-kurangnya satu medan.');
    if (count($out) > FORM_MAX_FIELDS) $errors['fields'] = t('Maksimum {n} medan sahaja.', ['n' => FORM_MAX_FIELDS]);
    return $out;
}

/** Nilai jawapan untuk paparan / cetakan (bukan jadual). */
function forms_value_text(array $fd, $v): string
{
    if (is_array($v)) return '';
    $v = (string) ($v ?? '');
    if ($fd['type'] === 'tick') return $v === '1' ? t('Ya') : t('Tidak');
    if ($v === '') return '';
    if ($fd['type'] === 'select') return tc($v);
    return $fd['type'] === 'date' && valid_date($v) ? fdate($v) : $v;
}

/** Validasi & normalkan jawapan. Pulangkan [jawapan, ralat]. */
function forms_read_answers(array $fields, array $in): array
{
    $ans = []; $err = [];
    foreach ($fields as $fd) {
        $k = $fd['key'];
        $label = $fd['label'];
        if ($fd['type'] === 'table') {
            $cols = count($fd['options']);
            $rowsIn = is_array($in[$k] ?? null) ? array_values($in[$k]) : [];
            $v = []; $partial = false;
            foreach (array_slice($rowsIn, 0, FORM_MAX_ROWS) as $r) {
                if (!is_array($r)) continue;
                $cells = [];
                for ($c = 0; $c < $cols; $c++) $cells[] = mb_substr(trim(str_replace("\r\n", "\n", is_string($r[$c] ?? null) ? $r[$c] : '')), 0, 500);
                if (implode('', $cells) === '') continue;
                if (in_array('', $cells, true)) $partial = true;
                $v[] = $cells;
            }
            if ($partial) $err[$k] = t('{f}: sila lengkapkan setiap lajur pada baris yang diisi.', ['f' => $label]);
            elseif (!$v && $fd['required']) $err[$k] = t('{f}: sila isi sekurang-kurangnya satu baris.', ['f' => $label]);
            $ans[$k] = $v;
            continue;
        }
        $raw = is_string($in[$k] ?? null) ? $in[$k] : '';
        switch ($fd['type']) {
            case 'textarea': $v = mb_substr(trim(str_replace("\r\n", "\n", $raw)), 0, 1000); break;
            case 'tick':     $v = $raw === '1' ? '1' : ''; break;
            case 'ic':       $v = preg_replace('/\D/', '', $raw); break;
            default:         $v = mb_substr(trim(preg_replace('/\s+/u', ' ', $raw)), 0, 150);
        }
        if ($fd['upper']) $v = mb_strtoupper($v);
        if ($v === '') {
            if ($fd['required']) $err[$k] = $fd['type'] === 'tick' ? t('Sila tanda: {f}', ['f' => $label]) : t('Sila isi {f}.', ['f' => mb_strtolower($label)]);
        } elseif ($fd['type'] === 'number' && !preg_match('/^-?\d+(?:[.,]\d+)?$/', $v)) {
            $err[$k] = t('{f} mesti nombor.', ['f' => $label]);
        } elseif ($fd['type'] === 'date' && !valid_date($v)) {
            $err[$k] = t('{f}: tarikh tidak sah.', ['f' => $label]);
        } elseif ($fd['type'] === 'select' && !in_array($v, $fd['options'], true)) {
            $err[$k] = t('{f}: sila pilih daripada senarai.', ['f' => $label]);
        } elseif ($fd['type'] === 'ic') {
            if (strlen($v) !== 12) $err[$k] = t('No. kad pengenalan mesti 12 digit.');
            elseif (!checkdate((int) substr($v, 2, 2), (int) substr($v, 4, 2), 2000 + (int) substr($v, 0, 2))) $err[$k] = t('No. kad pengenalan tidak sah: 6 digit pertama mesti tarikh lahir (YYMMDD).');
            else $v = substr($v, 0, 6) . '-' . substr($v, 6, 2) . '-' . substr($v, 8);
        }
        $ans[$k] = $v;
    }
    foreach (FORM_DATE_PAIRS as [$a, $b]) {
        if (empty($ans[$a]) || empty($ans[$b]) || isset($err[$a]) || isset($err[$b]) || !valid_date($ans[$a]) || !valid_date($ans[$b])) continue;
        if ($ans[$b] <= $ans[$a]) $err[$b] = t('Tarikh tamat mesti selepas tarikh mula.');
        elseif ($a === 'exempt_start' && $ans[$b] > date('Y-m-d', strtotime($ans[$a] . ' +6 months'))) $err[$b] = t('Tempoh pengecualian maksimum 6 bulan. Sila mohon semula selepas tempoh tamat.');
    }
    return [$ans, $err];
}

/* ---------------- Fail lampiran lama ---------------- */
function forms_file(): void
{
    $u = current_user();
    $f = forms_load(input_int('id'));
    $kind = input('k') === 'template' ? 'template' : 'submission';
    $dl = input('dl') === '1';
    if (!$f) abort(404);
    $isAdmin = can('forms', $u);
    if (!$isAdmin && (int) $f['user_id'] !== (int) $u['id']) {
        log_activity('ACCESS_DENIED', 'security', "Cubaan akses fail borang #{$f['id']}");
        abort(403);
    }
    if ($kind === 'template') {
        if (!$f['template_path']) abort(404);
        [$rel, $name, $mime] = [$f['template_path'], $f['template_name'], 'application/pdf'];
    } else {
        if ($f['status'] === 'pending' || !$f['file_path']) abort(404);
        [$rel, $name, $mime] = [$f['file_path'], $f['file_name'], $f['file_mime'] ?: 'application/pdf'];
    }
    $base = realpath(BASE_PATH . '/storage');
    $path = realpath(BASE_PATH . '/storage/' . $rel);
    if (!$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) abort(404, t('Fail tidak dijumpai pada pelayan.'));

    header_remove('Content-Security-Policy');
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: ' . ($dl ? 'attachment' : 'inline') . '; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $name) . '"');
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

/* ---------------- Admin ---------------- */
function forms_admin_index(): void
{
    forms_guard_admin();
    $tpls = forms_templates();
    $tab = in_array($_GET['tab'] ?? '', ['pending', 'submitted', 'approved', 'rejected'], true) ? $_GET['tab'] : 'all';
    $tc = isset($tpls[$_GET['t'] ?? '']) ? $_GET['t'] : '';
    $q = input('q');
    $rl = in_array($_GET['role'] ?? '', MEMBER_ROLES, true) ? $_GET['role'] : '';
    $w = []; $p = [];
    if ($tc !== '') { $w[] = 'f.template_code = ?'; $p[] = $tc; }
    if ($rl !== '') { $w[] = 'u.role = ?'; $p[] = $rl; }
    $base = $w; $bp = $p;
    if ($tab !== 'all') { $w[] = 'f.status = ?'; $p[] = $tab; }
    if ($q !== '') { $w[] = '(u.name LIKE ? OR u.staff_no LIKE ? OR u.company LIKE ?)'; array_push($p, "%{$q}%", "%{$q}%", "%{$q}%"); }
    $sql = 'SELECT f.id, f.template_code, f.status, f.sent_at, f.due_date, f.submitted_at, f.decided_at, f.full_name, f.file_name,
            JSON_LENGTH(f.steps_json) AS n_steps, (SELECT COUNT(*) FROM form_approvals a WHERE a.form_id = f.id) AS done_steps,
            u.staff_no, u.name, u.role AS user_role, u.company, d.name AS dept, s.name AS sender, t.name AS tpl_name, t.ref_prefix, t.icon AS tpl_icon
        FROM form_submissions f JOIN users u ON u.id = f.user_id LEFT JOIN departments d ON d.id = u.department_id
        LEFT JOIN users s ON s.id = f.sent_by JOIN form_templates t ON t.code = f.template_code'
        . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . " ORDER BY FIELD(f.status, 'submitted', 'pending', 'rejected', 'approved'), COALESCE(f.submitted_at, f.sent_at) DESC";
    $counts = array_column(rows('SELECT f.status, COUNT(*) n FROM form_submissions f JOIN users u ON u.id = f.user_id' . ($base ? ' WHERE ' . implode(' AND ', $base) : '') . ' GROUP BY f.status', $bp), 'n', 'status')
        + ['pending' => 0, 'submitted' => 0, 'approved' => 0, 'rejected' => 0];
    $perTpl = [];
    foreach (rows('SELECT template_code, status, COUNT(*) n FROM form_submissions GROUP BY template_code, status') as $r) $perTpl[$r['template_code']][$r['status']] = (int) $r['n'];
    $users = rows("SELECT u.id, u.staff_no, u.name, u.role, u.company, d.name AS dept,
            (SELECT GROUP_CONCAT(DISTINCT f.template_code) FROM form_submissions f WHERE f.user_id = u.id AND f.status = 'pending') AS pending_codes,
            (SELECT GROUP_CONCAT(DISTINCT f.template_code) FROM form_submissions f WHERE f.user_id = u.id AND f.status IN ('submitted','approved')) AS done_codes
        FROM users u LEFT JOIN departments d ON d.id = u.department_id
        WHERE u.role IN ('staff','intern','vendor') AND u.status = 'active' ORDER BY u.name");
    // Borang wajib: bilangan penerima layak yang belum ada borang (selain yang ditolak)
    foreach ($tpls as $code => &$t) {
        $t['missing'] = 0;
        $t['eligible'] = count(array_filter($users, fn($u) => in_array($u['role'], $t['roles_list'], true)));
        if (!$t['mandatory']) continue;
        foreach ($users as $u) {
            if (in_array($u['role'], $t['roles_list'], true) && !in_array($code, explode(',', (string) $u['pending_codes'] . ',' . $u['done_codes']), true)) $t['missing']++;
        }
    }
    unset($t);
    view('forms/admin_index', [
        'title' => t('Pengurusan Borang'), 'subtitle' => t('Hantar borang kepada staf, intern dan vendor, kemudian semak dan luluskan borang yang telah diisi'),
        'pg' => paginate($sql, $p, 15), 'tab' => $tab, 'tc' => $tc, 'rl' => $rl, 'q' => $q, 'counts' => $counts, 'tpls' => $tpls, 'perTpl' => $perTpl, 'users' => $users,
        'sendCode' => isset($tpls[$_GET['send'] ?? '']) ? $_GET['send'] : ($tc ?: array_key_first($tpls)),
    ]);
}

function forms_send(): void
{
    forms_guard_admin();
    $tpl = forms_template(input('template'));
    $back = ['send' => input('template')];
    if (!$tpl) { flash('danger', t('Sila pilih borang yang hendak dihantar.')); redirect('admin/forms'); }
    $ids = array_values(array_unique(array_filter(array_map('intval', is_array($_POST['users'] ?? null) ? $_POST['users'] : []))));
    $due = input('due_date');
    $note = mb_substr(input('note'), 0, 500);
    if (!$ids) { flash('danger', t('Sila pilih sekurang-kurangnya seorang penerima.')); redirect('admin/forms', $back); }
    if ($due !== '' && (!valid_date($due) || $due < date('Y-m-d'))) { flash('danger', t('Tarikh akhir tidak sah.')); redirect('admin/forms', $back); }

    $targets = [];
    foreach ($ids as $id) {
        $u = row("SELECT id, staff_no, role FROM users WHERE id = ? AND status = 'active'", [$id]);
        if (!$u || !in_array($u['role'], $tpl['roles_list'], true)) continue;
        if (val("SELECT id FROM form_submissions WHERE user_id = ? AND template_code = ? AND status = 'pending'", [$id, $tpl['code']])) continue;
        $targets[(int) $u['id']] = $u['staff_no'];
    }
    $skipped = count($ids) - count($targets);
    if (!$targets) { flash('info', t('{n} penerima dilangkau kerana borang yang sama masih belum diisi atau peranan tidak layak.', ['n' => $skipped])); redirect('admin/forms', $back); }

    $uid = (int) current_user()['id'];
    foreach (array_keys($targets) as $id) {
        q('INSERT INTO form_submissions (user_id, template_code, sent_by, due_date, note) VALUES (?,?,?,?,?)', [$id, $tpl['code'], $uid, $due ?: null, $note ?: null]);
    }
    notify(array_keys($targets), 'Borang perlu diisi: ' . $tpl['name'], 'Sila isi borang "' . $tpl['title'] . '" dalam sistem' . ($due ? ' sebelum ' . fdate($due) : '') . '.', url('forms/my'));
    log_activity('FORM_SEND', 'forms', "Hantar borang {$tpl['name']} kepada " . implode(', ', $targets) . ($due ? " (tarikh akhir {$due})" : ''));
    flash('success', t('Borang "{form}" dihantar kepada {n} penerima. Notifikasi telah dihantar.', ['form' => $tpl['name'], 'n' => count($targets)]));
    if ($skipped) flash('info', t('{n} penerima dilangkau kerana borang yang sama masih belum diisi atau peranan tidak layak.', ['n' => $skipped]));
    redirect('admin/forms', $back);
}

function forms_admin_view(): void
{
    forms_guard_admin();
    $f = forms_load(input_int('id'));
    if (!$f) abort(404);
    if ($f['status'] !== 'pending') log_activity('FORM_VIEW', 'forms', 'Lihat borang ' . forms_ref($f) . " ({$f['staff_no']})");
    view('forms/admin_view', ['title' => tc($f['tpl_name']), 'subtitle' => forms_ref($f) . ' · ' . $f['name'], 'f' => $f,
        'steps' => forms_steps($f), 'approvals' => forms_approvals((int) $f['id'])]);
}

/** Keputusan peringkat kelulusan semasa: sokong / lulus atau tolak. */
function forms_decide(): void
{
    forms_guard_admin();
    $f = forms_load(input_int('id'));
    if (!$f) abort(404);
    $back = ['id' => $f['id']];
    $steps = forms_steps($f);
    $done = count(forms_approvals((int) $f['id']));
    $decision = input('decision') === 'reject' ? 'rejected' : (input('decision') === 'approve' ? 'approved' : '');
    $officer = mb_strtoupper(mb_substr(trim(preg_replace('/\s+/u', ' ', input('officer_name'))), 0, 150));
    $remarks = mb_substr(trim(str_replace("\r\n", "\n", input('remarks'))), 0, 1000);
    if ($f['status'] !== 'submitted' || $done >= count($steps)) { flash('info', t('Borang ini tidak menunggu kelulusan.')); redirect('admin/forms/view', $back); }
    if ((int) input('step') !== $done) { flash('info', t('Peringkat kelulusan telah dikemas kini oleh pentadbir lain. Sila semak semula.')); redirect('admin/forms/view', $back); }
    if (!$decision) { flash('danger', t('Sila pilih keputusan.')); redirect('admin/forms/view', $back); }
    if ($decision === 'rejected' && $remarks === '') { flash('danger', t('Sila nyatakan sebab penolakan dalam catatan.')); redirect('admin/forms/view', $back); }

    $me = current_user();
    $label = $steps[$done];
    try {
        q('INSERT INTO form_approvals (form_id, step_no, step_label, decision, officer_name, remarks, acted_by) VALUES (?,?,?,?,?,?,?)',
            [$f['id'], $done, $label, $decision, $officer ?: mb_strtoupper($me['name']), $remarks ?: null, $me['id']]);
    } catch (PDOException $e) {
        flash('info', t('Peringkat kelulusan telah dikemas kini oleh pentadbir lain. Sila semak semula.'));
        redirect('admin/forms/view', $back);
    }
    $last = $done + 1 >= count($steps);
    $ref = forms_ref($f);
    if ($decision === 'rejected' || $last) {
        q("UPDATE form_submissions SET status = ?, decided_at = NOW() WHERE id = ?", [$decision, $f['id']]);
    }
    if ($decision === 'rejected') {
        notify([(int) $f['user_id']], 'Borang ditolak: ' . $f['tpl_name'], "Borang {$ref} ditolak pada peringkat \"{$label}\". Catatan: {$remarks}", url('forms/fill', ['id' => $f['id']]));
        log_activity('FORM_REJECT', 'forms', "Tolak borang {$ref} ({$f['staff_no']}) pada peringkat \"{$label}\"");
        flash('success', t('Borang {ref} ditolak. Pemohon telah dimaklumkan.', ['ref' => $ref]));
    } elseif ($last) {
        notify([(int) $f['user_id']], 'Borang diluluskan: ' . $f['tpl_name'], "Borang {$ref} telah diluluskan sepenuhnya.", url('forms/fill', ['id' => $f['id']]));
        log_activity('FORM_APPROVE', 'forms', "Lulus borang {$ref} ({$f['staff_no']}) - peringkat akhir \"{$label}\"");
        flash('success', t('Borang {ref} diluluskan sepenuhnya. Pemohon telah dimaklumkan.', ['ref' => $ref]));
    } else {
        notify([(int) $f['user_id']], 'Borang disokong: ' . $f['tpl_name'], "Borang {$ref} telah melepasi peringkat \"{$label}\" dan kini menunggu \"{$steps[$done + 1]}\".", url('forms/fill', ['id' => $f['id']]));
        log_activity('FORM_SUPPORT', 'forms', "Sokong borang {$ref} ({$f['staff_no']}) pada peringkat \"{$label}\"");
        flash('success', t('Peringkat "{step}" selesai. Borang kini menunggu "{next}".', ['step' => $label, 'next' => $steps[$done + 1]]));
    }
    redirect('admin/forms/view', $back);
}

/** Cetak borang yang telah diisi (admin borang atau pemilik). */
function forms_print(): void
{
    $u = current_user();
    $f = forms_load(input_int('id'));
    if (!$f) abort(404);
    $isAdmin = can('forms', $u);
    if (!$isAdmin && (int) $f['user_id'] !== (int) $u['id']) {
        log_activity('ACCESS_DENIED', 'security', "Cubaan cetak borang #{$f['id']}");
        abort(403);
    }
    if ($f['status'] === 'pending' || !$f['full_name']) abort(404, t('Borang ini belum diisi dalam talian.'));
    if ($isAdmin) log_activity('FORM_PRINT', 'forms', 'Cetak borang ' . forms_ref($f) . " ({$f['staff_no']})");
    view('forms/print', [
        'title' => tc($f['form_title'] ?: $f['tpl_name']), 'f' => $f, 'steps' => forms_steps($f), 'approvals' => forms_approvals((int) $f['id']),
        'back' => $isAdmin ? url('admin/forms/view', ['id' => $f['id']]) : url('forms/fill', ['id' => $f['id']]),
    ], 'print');
}

/** Edit templat borang: admin bermodul Pengurusan Borang. */
function forms_settings_edit(): void
{
    forms_guard_admin();
    $tpls = forms_templates();
    $code = isset($tpls[$_GET['t'] ?? '']) ? $_GET['t'] : array_key_first($tpls);
    $cur = $tpls[$code];
    $data = ['name' => $cur['name'], 'title' => $cur['title'], 'intro' => (string) $cur['intro'], 'consent_title' => $cur['consent_title'], 'consent' => (string) $cur['consent'],
        'law_title' => $cur['law_title'], 'law' => (string) $cur['law'], 'roles' => $cur['roles_list'], 'mandatory' => (bool) $cur['mandatory'], 'steps' => implode("\n", $cur['steps_list'])];
    $fields = forms_fields($cur['fields']);
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $ml = fn($k, $n) => mb_substr(trim(str_replace("\r\n", "\n", input($k))), 0, $n);
        $one = fn($k, $n) => mb_substr(trim(preg_replace('/\s+/u', ' ', input($k))), 0, $n);
        $data = [
            'name' => $one('name', 120), 'title' => $one('title', 200), 'intro' => $ml('intro', 2000),
            'consent_title' => $one('consent_title', 100) ?: 'Borang Persetujuan', 'consent' => $ml('consent', 5000),
            'law_title' => $one('law_title', 100) ?: 'Undang-undang & Peraturan', 'law' => $ml('law', 5000),
            'roles' => array_values(array_intersect(MEMBER_ROLES, is_array($_POST['roles'] ?? null) ? $_POST['roles'] : [])),
            'mandatory' => !empty($_POST['mandatory']), 'steps' => $ml('steps', 1000),
        ];
        $fields = forms_parse_fields(is_array($_POST['fields'] ?? null) ? $_POST['fields'] : [], $errors);
        $steps = array_values(array_unique(array_map(fn($s) => mb_substr($s, 0, 150), forms_points($data['steps']))));
        if (mb_strlen($data['name']) < 3) $errors['name'] = t('Nama borang terlalu pendek.');
        if (mb_strlen($data['title']) < 5) $errors['title'] = t('Tajuk borang terlalu pendek.');
        if (!$data['roles']) $errors['roles'] = t('Pilih sekurang-kurangnya satu peranan penerima.');
        if (count($steps) > FORM_MAX_STEPS) $errors['steps'] = t('Maksimum {n} peringkat kelulusan.', ['n' => FORM_MAX_STEPS]);
        if (!$errors) {
            $new = ['name' => $data['name'], 'title' => $data['title'], 'intro' => $data['intro'], 'consent_title' => $data['consent_title'], 'consent' => $data['consent'],
                'law_title' => $data['law_title'], 'law' => $data['law'], 'roles' => implode(',', $data['roles']), 'mandatory' => $data['mandatory'] ? 1 : 0,
                'fields' => json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'steps' => json_encode($steps, JSON_UNESCAPED_UNICODE)];
            $old = ['fields' => forms_fields($cur['fields']), 'steps' => $cur['steps_list']];
            $changed = [];
            foreach ($new as $k => $v) {
                $same = match ($k) { 'fields' => $fields === $old['fields'], 'steps' => $steps === $old['steps'], 'mandatory' => (int) $cur['mandatory'] === $v, default => (string) $cur[$k] === (string) $v };
                if (!$same) $changed[] = $k;
            }
            if ($changed) {
                $sets = implode(', ', array_map(fn($k) => "$k = ?", array_keys($new)));
                q("UPDATE form_templates SET {$sets}, updated_by = ? WHERE code = ?", [...array_values($new), current_user()['id'], $code]);
                log_activity('FORM_TEMPLATE_EDIT', 'forms', "Kemas kini templat borang {$data['name']} (" . implode(', ', $changed) . ')');
                flash('success', t('Borang "{form}" dikemas kini. Borang yang diisi selepas ini akan menggunakan kandungan baharu.', ['form' => $data['name']]));
            } else {
                flash('info', t('Tiada perubahan dibuat.'));
            }
            redirect('admin/forms/settings', ['t' => $code]);
        }
    }
    view('forms/settings', [
        'title' => t('Edit Borang'), 'subtitle' => tc($cur['name']),
        'tpls' => $tpls, 'code' => $code, 'cur' => $cur, 'data' => $data, 'fields' => $fields, 'errors' => $errors,
        'used' => (int) val('SELECT COUNT(*) FROM form_submissions WHERE template_code = ?', [$code]),
    ]);
}

/** Ikon yang boleh dipilih untuk jenis borang baharu. */
const FORM_ICONS = ['fa-file-lines', 'fa-file-signature', 'fa-file-contract', 'fa-file-circle-check', 'fa-file-circle-exclamation', 'fa-clipboard-list',
    'fa-laptop', 'fa-mobile-screen', 'fa-key', 'fa-shield-halved', 'fa-user-shield', 'fa-id-card', 'fa-car', 'fa-building', 'fa-handshake', 'fa-briefcase'];

/** Soalan permulaan untuk borang kosong (boleh diubah dalam Edit Borang). */
function forms_starter_fields(): array
{
    return [
        ['key' => 'nama', 'section' => 'Maklumat Pemohon', 'label' => 'Nama', 'type' => 'text', 'required' => true, 'placeholder' => '', 'upper' => true, 'options' => []],
        ['key' => 'no_kp', 'section' => 'Maklumat Pemohon', 'label' => 'No. kad pengenalan', 'type' => 'ic', 'required' => true, 'placeholder' => '', 'upper' => false, 'options' => []],
        ['key' => 'no_telefon', 'section' => 'Maklumat Pemohon', 'label' => 'No. telefon', 'type' => 'text', 'required' => true, 'placeholder' => '012-3456789', 'upper' => false, 'options' => []],
    ];
}

/** Tambah jenis borang baharu: kosong atau salinan borang sedia ada. */
function forms_template_new(): void
{
    forms_guard_admin();
    $tpls = forms_templates();
    $data = ['name' => '', 'ref' => '', 'icon' => FORM_ICONS[0], 'roles' => ['staff'], 'mandatory' => false,
        'copy' => isset($tpls[$_GET['copy'] ?? '']) ? $_GET['copy'] : ''];
    if ($data['copy'] !== '') {
        $src = $tpls[$data['copy']];
        $data = array_merge($data, ['icon' => $src['icon'], 'roles' => $src['roles_list'], 'mandatory' => (bool) $src['mandatory']]);
    }
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = [
            'name' => mb_substr(trim(preg_replace('/\s+/u', ' ', input('name'))), 0, 120),
            'ref' => strtoupper(trim(input('ref'))),
            'icon' => in_array(input('icon'), FORM_ICONS, true) ? input('icon') : FORM_ICONS[0],
            'roles' => array_values(array_intersect(MEMBER_ROLES, is_array($_POST['roles'] ?? null) ? $_POST['roles'] : [])),
            'mandatory' => !empty($_POST['mandatory']),
            'copy' => isset($tpls[input('copy')]) ? input('copy') : '',
        ];
        if (mb_strlen($data['name']) < 3) $errors['name'] = t('Nama borang terlalu pendek.');
        elseif (val('SELECT COUNT(*) FROM form_templates WHERE name = ?', [$data['name']])) $errors['name'] = t('Nama borang ini telah digunakan.');
        if (!preg_match('/^[A-Z][A-Z0-9]{1,9}$/', $data['ref'])) $errors['ref'] = t('Kod rujukan mesti 2 hingga 10 huruf atau nombor, bermula dengan huruf (cth: SKP).');
        elseif (val('SELECT COUNT(*) FROM form_templates WHERE ref_prefix = ?', [$data['ref']])) $errors['ref'] = t('Kod rujukan ini telah digunakan oleh borang lain.');
        if (!$data['roles']) $errors['roles'] = t('Pilih sekurang-kurangnya satu peranan penerima.');
        if (!$errors) {
            $base = substr('f_' . strtolower($data['ref']), 0, 26); $code = $base; $k = 2;
            while (val('SELECT COUNT(*) FROM form_templates WHERE code = ?', [$code])) $code = $base . '_' . $k++;
            $src = $data['copy'] !== '' ? $tpls[$data['copy']] : null;
            q('INSERT INTO form_templates (code, ref_prefix, name, icon, roles, mandatory, sort_order, title, intro, consent_title, consent, law_title, law, fields, steps, updated_by)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
                $code, $data['ref'], $data['name'], $data['icon'], implode(',', $data['roles']), $data['mandatory'] ? 1 : 0,
                (int) val('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM form_templates'), $data['name'],
                $src['intro'] ?? null, $src['consent_title'] ?? 'Borang Persetujuan', $src['consent'] ?? null,
                $src['law_title'] ?? 'Undang-undang & Peraturan', $src['law'] ?? null,
                $src ? $src['fields'] : json_encode(forms_starter_fields(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                json_encode($src['steps_list'] ?? [], JSON_UNESCAPED_UNICODE), current_user()['id'],
            ]);
            log_activity('FORM_TEMPLATE_CREATE', 'forms', $src ? "Cipta templat borang {$data['name']} ({$data['ref']}) daripada {$src['name']}" : "Cipta templat borang {$data['name']} ({$data['ref']})");
            flash('success', t('Borang "{form}" dicipta. Tambah atau ubah soalan dan kandungan borang di bawah, kemudian simpan.', ['form' => $data['name']]));
            redirect('admin/forms/settings', ['t' => $code]);
        }
    }
    view('forms/new', [
        'title' => t('Tambah Borang Baharu'), 'subtitle' => t('Cipta jenis borang baharu, kosong atau salinan borang sedia ada'),
        'tpls' => $tpls, 'data' => $data, 'errors' => $errors,
    ]);
}

/** Padam jenis borang yang belum pernah dihantar kepada sesiapa. */
function forms_template_delete(): void
{
    forms_guard_admin();
    $t = forms_template(input('t'));
    if (!$t) abort(404);
    // Kembali ke halaman asal jika gagal: senarai borang atau Edit Borang
    $back = fn() => input('back') === 'list' ? redirect('admin/forms') : redirect('admin/forms/settings', ['t' => $t['code']]);
    $used = (int) val('SELECT COUNT(*) FROM form_submissions WHERE template_code = ?', [$t['code']]);
    if ($used) {
        flash('danger', t('Borang "{form}" tidak boleh dipadam kerana telah dihantar kepada {n} penerima. Rekod borang tersebut perlu dikekalkan.', ['form' => $t['name'], 'n' => $used]));
        $back();
    }
    if ((int) val('SELECT COUNT(*) FROM form_templates') <= 1) {
        flash('danger', t('Sekurang-kurangnya satu jenis borang perlu ada dalam sistem.'));
        $back();
    }
    q('DELETE FROM form_templates WHERE code = ?', [$t['code']]);
    log_activity('FORM_TEMPLATE_DELETE', 'forms', "Padam templat borang {$t['name']} ({$t['ref_prefix']})");
    flash('success', t('Borang "{form}" telah dipadam.', ['form' => $t['name']]));
    redirect('admin/forms');
}

function forms_cancel(): void
{
    forms_guard_admin();
    $f = forms_load(input_int('id'));
    if (!$f) abort(404);
    if ($f['status'] !== 'pending') { flash('danger', t('Borang yang telah diisi tidak boleh dibatalkan.')); redirect('admin/forms/view', ['id' => $f['id']]); }
    q("DELETE FROM form_submissions WHERE id = ? AND status = 'pending'", [$f['id']]);
    forms_unlink($f['template_path']);
    log_activity('FORM_CANCEL', 'forms', "Batal borang {$f['tpl_name']} untuk {$f['staff_no']}");
    flash('success', t('Borang "{form}" untuk {name} dibatalkan.', ['form' => $f['tpl_name'], 'name' => $f['name']]));
    redirect('admin/forms');
}

function forms_bulk_delete(): void
{
    forms_guard_admin();
    $ids = is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [];
    $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', $ids)))), 0, 200);
    $back = array_filter(['tab' => input('tab'), 't' => input('t'), 'role' => input('role'), 'q' => input('q')], fn($v) => $v !== '');
    if (!$ids) { flash('danger', t('Sila pilih sekurang-kurangnya satu borang.')); redirect('admin/forms', $back); }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $list = rows("SELECT f.id, f.template_code, f.file_path, f.template_path, u.staff_no, t.ref_prefix
        FROM form_submissions f JOIN users u ON u.id = f.user_id JOIN form_templates t ON t.code = f.template_code WHERE f.id IN ($in)", $ids);
    if (!$list) { flash('danger', t('Borang tidak ditemui.')); redirect('admin/forms', $back); }
    db()->beginTransaction();
    try {
        q("DELETE FROM form_submissions WHERE id IN ($in)", $ids);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
    foreach ($list as $f) { forms_unlink($f['file_path']); forms_unlink($f['template_path']); }
    log_activity('FORM_DELETE', 'forms', 'Padam borang: ' . implode(', ', array_map(fn($f) => forms_ref($f) . " ({$f['staff_no']})", $list)));
    flash('success', t('{n} borang berjaya dipadam.', ['n' => count($list)]));
    redirect('admin/forms', $back);
}

/* ---------------- Staf / Intern / Vendor ---------------- */
function forms_my(): void
{
    $u = forms_guard_member();
    $forms = rows("SELECT f.*, s.name AS sender, t.name AS tpl_name, t.ref_prefix, t.icon AS tpl_icon, t.mandatory
        FROM form_submissions f JOIN form_templates t ON t.code = f.template_code LEFT JOIN users s ON s.id = f.sent_by
        WHERE f.user_id = ? ORDER BY f.status = 'pending' DESC, f.sent_at DESC", [$u['id']]);
    view('forms/my', ['title' => t('Borang Saya'), 'subtitle' => t('Borang yang perlu diisi dan status kelulusan borang anda'), 'forms' => $forms]);
}

function forms_fill(): void
{
    $u = forms_guard_member();
    $f = forms_load(input_int('id'));
    if (!$f || (int) $f['user_id'] !== (int) $u['id']) abort(404);
    $errors = [];
    $tpl = forms_template($f['template_code']);
    $fields = forms_fields($tpl['fields']);
    $consent = forms_points($tpl['consent']);
    $law = forms_points($tpl['law']);
    $ans = [];
    foreach ($fields as $fd) $ans[$fd['key']] = $fd['type'] === 'table' ? [] : '';
    // Isian awal daripada akaun pengguna (boleh diubah)
    $org = $u['role'] === 'vendor' ? (string) ($u['company'] ?? '') : (string) ($f['dept'] ?? '');
    $pre = ['full_name' => mb_strtoupper($u['name']), 'position' => mb_strtoupper((string) ($u['position'] ?? '')), 'department' => mb_strtoupper($org),
        'company' => mb_strtoupper((string) ($u['company'] ?? '')), 'phone' => (string) ($u['phone'] ?? ''), 'email' => (string) ($u['email'] ?? '')];
    foreach ($pre as $k => $v) if (array_key_exists($k, $ans) && $v !== '' && !is_array($ans[$k])) $ans[$k] = $v;
    $agree = ['consent' => false, 'law' => false];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($f['status'] !== 'pending') { flash('info', t('Borang ini telah dihantar.')); redirect('forms/fill', ['id' => $f['id']]); }
        [$ans, $errors] = forms_read_answers($fields, is_array($_POST['a'] ?? null) ? $_POST['a'] : []);
        $agree = ['consent' => !empty($_POST['agree_consent']), 'law' => !empty($_POST['agree_law'])];
        if ($consent && !$agree['consent']) $errors['agree_consent'] = t('Sila tanda akuan untuk meneruskan.');
        if ($law && !$agree['law']) $errors['agree_law'] = t('Sila tanda pengakuan undang-undang untuk meneruskan.');

        if (!$errors) {
            $steps = $tpl['steps_list'];
            $cols = [
                'full_name' => mb_substr((is_string($ans['full_name'] ?? null) ? $ans['full_name'] : '') ?: mb_strtoupper($u['name']), 0, 150),
                'answers' => json_encode($ans, JSON_UNESCAPED_UNICODE), 'fields_json' => json_encode($fields, JSON_UNESCAPED_UNICODE),
                'form_title' => $tpl['title'], 'consent_title' => $tpl['consent_title'], 'consent_text' => $tpl['consent'] ?: null,
                'law_title' => $tpl['law_title'], 'law_text' => $tpl['law'] ?: null, 'steps_json' => json_encode($steps, JSON_UNESCAPED_UNICODE),
                'ip_address' => client_ip(),
            ];
            $sets = implode(', ', array_map(fn($k) => "$k = ?", array_keys($cols)));
            $status = $steps ? 'submitted' : 'approved';
            $n = q("UPDATE form_submissions SET status = ?, submitted_at = NOW(), decided_at = " . ($steps ? 'NULL' : 'NOW()') . ", {$sets} WHERE id = ? AND status = 'pending'",
                [$status, ...array_values($cols), $f['id']])->rowCount();
            if (!$n) { flash('info', t('Borang ini telah dihantar.')); redirect('forms/fill', ['id' => $f['id']]); }
            $ref = forms_ref($f);
            log_activity('FORM_SUBMIT', 'forms', "Hantar borang {$ref} ({$tpl['name']})");
            notify(forms_admin_recipients($f['sent_by'] ? (int) $f['sent_by'] : null), 'Borang diterima: ' . $u['name'],
                "{$u['name']} ({$u['staff_no']}) telah mengisi borang {$tpl['name']} ({$ref})" . ($steps ? " dan menunggu \"{$steps[0]}\"." : '.'), url('admin/forms/view', ['id' => $f['id']]));
            flash('success', t('Terima kasih! Borang anda telah dihantar untuk semakan dan kelulusan.'));
            redirect('forms/fill', ['id' => $f['id']]);
        }
    }
    $f = forms_load((int) $f['id']);
    view('forms/fill', [
        'title' => tc($f['tpl_name']), 'subtitle' => forms_ref($f),
        'f' => $f, 'tpl' => $tpl, 'errors' => $errors, 'ans' => $ans, 'agree' => $agree, 'fields' => $fields, 'consent' => $consent, 'law' => $law,
        'steps' => forms_steps($f), 'approvals' => forms_approvals((int) $f['id']),
    ]);
}

/** Pautan lama (notifikasi BYOD sebelum ini) → laluan baharu. */
function forms_legacy(): void
{
    $r = $_GET['r'] ?? '';
    $id = input_int('id');
    $map = ['staff/byod' => 'forms/my', 'staff/byod/form' => 'forms/fill', 'admin/byod' => 'admin/forms', 'admin/byod/view' => 'admin/forms/view', 'byod/print' => 'forms/print'];
    $to = $map[$r] ?? home_route(current_user());
    redirect($to, $id ? ['id' => $id] : []);
}
