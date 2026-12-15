<?php
/* ------------------------------------------------------------------
 *  M9 Rekod Pengakuan · M10 Laporan & Analitik · Log Audit
 * ------------------------------------------------------------------ */

/** Bina penapis rekod berdasarkan parameter GET/POST. */
function records_filters(): array
{
    $f = [
        'policy_id' => input_int('policy_id'),
        'department_id' => input_int('department_id'),
        'status' => in_array(input('status'), ['completed', 'pending', 'overdue'], true) ? input('status') : '',
        'q' => input('q'),
    ];
    $w = [];
    $p = [];
    if ($f['policy_id']) { $w[] = 'p.id = ?'; $p[] = $f['policy_id']; }
    if ($f['department_id']) { $w[] = 'u.department_id = ?'; $p[] = $f['department_id']; }
    if ($f['status'] === 'completed') $w[] = 'a.id IS NOT NULL';
    if ($f['status'] === 'pending') $w[] = 'a.id IS NULL';
    if ($f['status'] === 'overdue') $w[] = 'a.id IS NULL AND v.due_date < CURDATE()';
    if ($f['q'] !== '') { $w[] = '(u.name LIKE ? OR u.staff_no LIKE ?)'; array_push($p, "%{$f['q']}%", "%{$f['q']}%"); }
    return [$f, $w ? ' WHERE ' . implode(' AND ', $w) : '', $p];
}

const RECORD_COLS = 'SELECT u.id AS uid, u.staff_no, u.name, d.name AS dept, p.id AS pid, p.ref_no, p.title, p.version, p.published_at,
    v.due_date, v.assigned_at, a.id AS ack_id, a.acknowledged_at, a.ip_address, a.record_hash, a.policy_version';

function records_index(): void
{
    $view = ($_GET['view'] ?? '') === 'history' ? 'history' : 'status';
    [$f, $where, $params] = records_filters();
    if ($view === 'history') {
        $w = [];
        $p = [];
        if ($f['policy_id']) { $w[] = 'a.policy_id = ?'; $p[] = $f['policy_id']; }
        if ($f['department_id']) { $w[] = 'u.department_id = ?'; $p[] = $f['department_id']; }
        if ($f['q'] !== '') { $w[] = '(u.name LIKE ? OR u.staff_no LIKE ?)'; array_push($p, "%{$f['q']}%", "%{$f['q']}%"); }
        $sql = 'SELECT a.*, u.staff_no, u.name, d.name AS dept, p.ref_no, p.title, p.version AS current_version
            FROM acknowledgements a JOIN users u ON u.id = a.user_id JOIN policies p ON p.id = a.policy_id LEFT JOIN departments d ON d.id = u.department_id'
            . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY a.acknowledged_at DESC';
        $pg = paginate($sql, $p, 25);
    } else {
        $sql = RECORD_COLS . ASSIGN_BASE . $where . ' ORDER BY (a.id IS NULL) DESC, v.due_date IS NULL, v.due_date, p.title, u.name';
        $pg = paginate($sql, $params, 25);
    }
    $sum = row('SELECT COUNT(*) AS total, COUNT(a.id) AS done, SUM(a.id IS NULL AND v.due_date < CURDATE()) AS overdue' . ASSIGN_BASE . $where, $params);
    view('records/index', [
        'title' => t('Rekod Pengakuan'), 'subtitle' => t('Jejak status pengakuan staf bagi setiap polisi aktif'),
        'pg' => $pg, 'f' => $f, 'view' => $view, 'sum' => $sum,
        'policies' => rows("SELECT id, CONCAT(ref_no, ' — ', title) AS name FROM policies WHERE status <> 'draft' ORDER BY title"),
        'depts' => departments_all(),
    ]);
}

function records_remind(): void
{
    [$f, $where, $params] = records_filters();
    $targets = rows('SELECT u.id AS uid, p.id AS pid, p.title, p.ref_no, v.due_date' . ASSIGN_BASE . $where . ($where ? ' AND' : ' WHERE') . ' a.id IS NULL', $params);
    $n = 0;
    foreach ($targets as $t) {
        notify([(int) $t['uid']], 'Peringatan: ' . $t['title'],
            "Anda belum membuat pengakuan untuk polisi {$t['ref_no']}" . ($t['due_date'] ? ' (tarikh akhir ' . fdate($t['due_date']) . ')' : '') . '. Sila baca dan buat pengakuan dengan segera.',
            url('staff/policy', ['id' => $t['pid']]));
        $n++;
    }
    log_activity('SEND_REMINDER', 'acknowledgement', "Hantar {$n} peringatan pengakuan");
    flash($n ? 'success' : 'info', $n ? t('{n} peringatan telah dihantar kepada staf yang belum membuat pengakuan.', ['n' => $n]) : t('Tiada staf tertunggak untuk penapis ini.'));
    $back = array_filter(['policy_id' => $f['policy_id'], 'department_id' => $f['department_id'], 'status' => $f['status'], 'q' => $f['q']]);
    redirect('admin/records', $back);
}

function records_export(): void
{
    [$f, $where, $params] = records_filters();
    $rows = rows(RECORD_COLS . ASSIGN_BASE . $where . ' ORDER BY p.title, u.name', $params);
    $out = [];
    $statusLabels = ['completed' => t('Selesai'), 'pending' => t('Belum'), 'new' => t('Belum (Baru)'), 'overdue' => t('Lewat')];
    foreach ($rows as $r) {
        $out[] = [$r['staff_no'], $r['name'], $r['dept'], $r['ref_no'], $r['title'], $r['version'], $r['due_date'],
            $statusLabels[ack_status($r)],
            $r['acknowledged_at'], $r['ip_address'],
            $r['ack_id'] ? (hash_equals(ack_hash((int) $r['uid'], (int) $r['pid'], $r['policy_version'], $r['acknowledged_at']), $r['record_hash']) ? t('Sah') : t('TIDAK SAH')) : ''];
    }
    log_activity('EXPORT', 'report', 'Eksport rekod pengakuan (' . count($out) . ' baris)');
    csv_download(t('rekod_pengakuan') . '_' . date('Ymd_His') . '.csv',
        [t('No. Staf'), t('Nama'), t('Jabatan'), t('No. Rujukan'), t('Polisi'), t('Versi'), t('Tarikh Akhir'), t('Status'), t('Tarikh & Masa Pengakuan'), t('Alamat IP'), t('Integriti Rekod')], $out);
}

/* ---------------- Laporan ---------------- */
function report_data(): array
{
    $from = input('from');
    $to = input('to');
    if (!valid_date($from)) $from = date('Y-m-01', strtotime('-5 months'));
    if (!valid_date($to)) $to = date('Y-m-d');
    $trend = rows("SELECT DATE_FORMAT(acknowledged_at, '%Y-%m') AS ym, COUNT(*) AS n FROM acknowledgements
        WHERE acknowledged_at BETWEEN ? AND ? GROUP BY ym ORDER BY ym", [$from . ' 00:00:00', $to . ' 23:59:59']);
    return [
        'from' => $from, 'to' => $to,
        'stats' => overall_stats(), 'policies' => policy_progress(), 'depts' => dept_progress(), 'trend' => $trend,
        'inPeriod' => (int) val('SELECT COUNT(*) FROM acknowledgements WHERE acknowledged_at BETWEEN ? AND ?', [$from . ' 00:00:00', $to . ' 23:59:59']),
        'overdue' => (int) val('SELECT COUNT(*)' . ASSIGN_BASE . ' WHERE a.id IS NULL AND v.due_date < CURDATE()'),
        'staffCount' => (int) val("SELECT COUNT(*) FROM users WHERE role IN ('staff','intern') AND status = 'active'"),
    ];
}

function reports_index(): void
{
    $d = report_data();
    $d['charts'] = [
        'dept' => [
            'type' => 'bar',
            'data' => [
                'labels' => array_column($d['depts'], 'name'),
                'datasets' => [['label' => t('% Selesai'), 'data' => array_map(fn($r) => pct($r['done'], $r['total']), $d['depts']), 'backgroundColor' => '#13315C', 'borderRadius' => 6, 'maxBarThickness' => 44]],
            ],
            'options' => ['scales' => ['y' => ['min' => 0, 'max' => 100]], 'plugins' => ['legend' => ['display' => false]]],
        ],
        'trend' => [
            'type' => 'line',
            'data' => [
                'labels' => array_map(fn($r) => date('M Y', strtotime($r['ym'] . '-01')), $d['trend']),
                'datasets' => [['label' => t('Pengakuan'), 'data' => array_map(fn($r) => (int) $r['n'], $d['trend']), 'borderColor' => '#2F80ED', 'backgroundColor' => 'rgba(47,128,237,.12)', 'fill' => true, 'tension' => .35]],
            ],
            'options' => ['plugins' => ['legend' => ['display' => false]]],
        ],
    ];
    view('records/reports', $d + ['title' => t('Laporan & Analitik'), 'subtitle' => t('Prestasi pematuhan mengikut polisi dan jabatan')]);
}

function reports_export(): void
{
    $type = input('type');
    $d = report_data();
    if ($type === 'department') {
        $rows = array_map(fn($r) => [$r['name'], $r['staff'], $r['total'], $r['done'], $r['total'] - $r['done'], pct($r['done'], $r['total']) . '%'], $d['depts']);
        log_activity('EXPORT', 'report', 'Eksport laporan jabatan');
        csv_download(t('laporan_jabatan') . '_' . date('Ymd') . '.csv', [t('Jabatan'), t('Bil. Staf'), t('Jumlah Agihan'), t('Selesai'), t('Belum'), t('% Selesai')], $rows);
    }
    $rows = array_map(fn($r) => [$r['ref_no'], $r['title'], $r['cat_name'], $r['version'], $r['effective_date'], $r['total'], $r['done'], $r['total'] - $r['done'], pct($r['done'], $r['total']) . '%'], $d['policies']);
    log_activity('EXPORT', 'report', 'Eksport laporan polisi');
    csv_download(t('laporan_polisi') . '_' . date('Ymd') . '.csv', [t('No. Rujukan'), t('Polisi'), t('Kategori'), t('Versi'), t('Berkuat Kuasa'), t('Diagihkan'), t('Selesai'), t('Belum'), t('% Selesai')], $rows);
}

function reports_print(): void
{
    $d = report_data();
    log_activity('PRINT_REPORT', 'report', 'Jana laporan cetak / PDF');
    view('records/print', $d + ['title' => t('Laporan Pematuhan Polisi')], 'print');
}

/* ---------------- Log audit ---------------- */
function logs_index(): void
{
    $f = ['action' => input('action'), 'q' => input('q'), 'from' => input('from'), 'to' => input('to')];
    $w = [];
    $p = [];
    if ($f['action'] !== '') { $w[] = 'l.action = ?'; $p[] = $f['action']; }
    if ($f['q'] !== '') { $w[] = '(COALESCE(u.name, l.actor_name) LIKE ? OR COALESCE(u.staff_no, l.actor_no) LIKE ? OR l.description LIKE ? OR l.ip_address LIKE ?)'; array_push($p, "%{$f['q']}%", "%{$f['q']}%", "%{$f['q']}%", "%{$f['q']}%"); }
    if (valid_date($f['from'])) { $w[] = 'l.created_at >= ?'; $p[] = $f['from'] . ' 00:00:00'; }
    if (valid_date($f['to'])) { $w[] = 'l.created_at <= ?'; $p[] = $f['to'] . ' 23:59:59'; }
    $sql = 'SELECT l.*, COALESCE(u.name, l.actor_name) AS name, COALESCE(u.staff_no, l.actor_no) AS staff_no, (u.id IS NULL AND l.actor_no IS NOT NULL) AS actor_deleted
        FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id'
        . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY l.id DESC';
    view('records/logs', [
        'title' => t('Log Audit'), 'subtitle' => t('Jejak audit semua aktiviti sistem (tidak boleh diubah)'),
        'pg' => paginate($sql, $p, 30), 'f' => $f,
        'actions' => array_column(rows('SELECT DISTINCT action FROM activity_logs ORDER BY action'), 'action'),
    ]);
}
