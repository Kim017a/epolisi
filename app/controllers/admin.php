<?php
/* ------------------------------------------------------------------
 *  M2 — Admin Dashboard
 * ------------------------------------------------------------------ */

function admin_dashboard(): void
{
    $stats = overall_stats();
    $policyCounts = ['active' => 0, 'draft' => 0, 'archived' => 0];
    foreach (rows('SELECT status, COUNT(*) AS n FROM policies WHERE deleted_at IS NULL GROUP BY status') as $r) $policyCounts[$r['status']] = (int) $r['n'];

    $progress = policy_progress();
    $recent = rows('SELECT a.acknowledged_at, a.policy_version, u.name, u.staff_no, d.name AS dept, p.title, p.id AS pid
        FROM acknowledgements a JOIN users u ON u.id = a.user_id JOIN policies p ON p.id = a.policy_id
        LEFT JOIN departments d ON d.id = u.department_id ORDER BY a.acknowledged_at DESC LIMIT 7');
    $pendingList = rows("SELECT u.name, u.staff_no, d.name AS dept, p.title, p.id AS pid, v.due_date" . ASSIGN_BASE
        . " WHERE a.id IS NULL ORDER BY v.due_date IS NULL, v.due_date, u.name LIMIT 7");
    $staffTable = rows("SELECT u.id, u.name, u.staff_no, d.name AS dept, s.total, s.done
        FROM users u LEFT JOIN departments d ON d.id = u.department_id JOIN " . STAFF_SUMMARY . " s ON s.user_id = u.id
        ORDER BY (s.done / s.total), u.name LIMIT 8");
    $depts = dept_progress();

    $charts = [
        'policy' => [
            'type' => 'bar',
            'data' => [
                'labels' => array_map(fn($p) => mb_strimwidth($p['title'], 0, 26, '…'), $progress),
                'datasets' => [
                    ['label' => t('Selesai'), 'data' => array_map(fn($p) => (int) $p['done'], $progress), 'backgroundColor' => '#1E9E61', 'borderRadius' => 4],
                    ['label' => t('Belum'), 'data' => array_map(fn($p) => (int) $p['total'] - (int) $p['done'], $progress), 'backgroundColor' => '#F2A541', 'borderRadius' => 4],
                ],
            ],
            'options' => ['indexAxis' => 'y', 'scales' => ['x' => ['stacked' => true], 'y' => ['stacked' => true]]],
        ],
        'overall' => [
            'type' => 'doughnut',
            'data' => [
                'labels' => [t('Selesai'), t('Belum')],
                'datasets' => [['data' => [$stats['done'], $stats['pending']], 'backgroundColor' => ['#1E9E61', '#F2A541'], 'borderWidth' => 0]],
            ],
            'options' => ['cutout' => '72%'],
        ],
    ];

    view('admin/dashboard', [
        'title' => t('Dashboard Pentadbir'), 'subtitle' => t('Gambaran keseluruhan pematuhan polisi organisasi'),
        'totalStaff' => (int) val("SELECT COUNT(*) FROM users WHERE role IN ('staff','intern') AND status = 'active'"),
        'stats' => $stats, 'policyCounts' => $policyCounts, 'progress' => $progress, 'recent' => $recent,
        'pendingList' => $pendingList, 'staffTable' => $staffTable, 'depts' => $depts, 'charts' => $charts,
    ]);
}
