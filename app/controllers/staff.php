<?php
/* ------------------------------------------------------------------
 *  M3 Staff Dashboard · M5 PDF Viewer · M6 Pengakuan · Sejarah
 * ------------------------------------------------------------------ */

function staff_dashboard(): void
{
    $u = current_user();
    $list = staff_policies_list((int) $u['id']);
    $total = count($list);
    $done = count(array_filter($list, fn($p) => $p['ack_id']));
    $pending = array_values(array_filter($list, fn($p) => !$p['ack_id']));
    $newCount = count(array_filter($pending, fn($p) => ack_status($p) === 'new'));
    $latest = $list;
    usort($latest, fn($a, $b) => strcmp((string) $b['published_at'], (string) $a['published_at']));
    $notes = rows('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5', [$u['id']]);

    view('staff/dashboard', [
        'title' => t('Dashboard'), 'subtitle' => t('Ringkasan pengakuan polisi anda'),
        'total' => $total, 'done' => $done, 'pendingCount' => $total - $done, 'newCount' => $newCount,
        'pct' => pct($done, $total), 'pending' => $pending, 'latest' => array_slice($latest, 0, 4), 'notes' => $notes,
    ]);
}

function staff_policies(): void
{
    $u = current_user();
    $tab = in_array($_GET['tab'] ?? '', ['pending', 'completed'], true) ? $_GET['tab'] : 'all';
    $qtxt = mb_strtolower(input('q'));
    $cat = input_int('cat');
    $all = staff_policies_list((int) $u['id']);
    $counts = ['all' => count($all), 'pending' => 0, 'completed' => 0];
    foreach ($all as $p) $counts[$p['ack_id'] ? 'completed' : 'pending']++;

    $list = array_filter($all, function ($p) use ($tab, $qtxt, $cat) {
        if ($tab === 'pending' && $p['ack_id']) return false;
        if ($tab === 'completed' && !$p['ack_id']) return false;
        if ($cat && (int) $p['category_id'] !== $cat) return false;
        if ($qtxt !== '' && !str_contains(mb_strtolower($p['title'] . ' ' . $p['ref_no']), $qtxt)) return false;
        return true;
    });
    view('staff/policies', [
        'title' => t('Polisi Saya'), 'subtitle' => t('Semua polisi yang diagihkan kepada anda'),
        'list' => $list, 'tab' => $tab, 'counts' => $counts, 'q' => input('q'), 'cat' => $cat, 'cats' => categories_all(),
    ]);
}

function staff_policy(): void
{
    $u = current_user();
    $id = input_int('id');
    $p = staff_policy_row((int) $u['id'], $id);
    if (!$p) abort(404, t('Polisi tidak dijumpai atau tidak diagihkan kepada anda.'));

    log_activity('VIEW_POLICY', 'policy', "Buka polisi {$p['ref_no']} v{$p['version']}");
    // Tandakan notifikasi berkaitan sebagai dibaca
    q('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND link = ? AND is_read = 0', [$u['id'], url('staff/policy', ['id' => $id])]);

    $prevAcks = rows('SELECT policy_version, acknowledged_at FROM acknowledgements WHERE user_id = ? AND policy_id = ? ORDER BY acknowledged_at DESC', [$u['id'], $id]);
    view('staff/policy', [
        'title' => $p['title'], 'subtitle' => t('{ref} · Versi {version}', ['ref' => $p['ref_no'], 'version' => $p['version']]),
        'p' => $p, 'status' => ack_status($p), 'prevAcks' => $prevAcks,
        'justDone' => isset($_GET['done']) && $p['ack_id'],
    ]);
}

function staff_acknowledge(): void
{
    $u = current_user();
    $uid = (int) $u['id'];
    $pid = input_int('policy_id');
    $p = staff_policy_row($uid, $pid);
    if (!$p) abort(404, t('Polisi tidak dijumpai atau tidak diagihkan kepada anda.'));

    if (input('version') !== $p['version']) {
        flash('warning', t('Dokumen ini telah dikemas kini ke versi {version}. Sila baca versi terkini sebelum membuat pengakuan.', ['version' => $p['version']]));
        redirect('staff/policy', ['id' => $pid]);
    }
    if (input('agree') !== '1') {
        flash('danger', t('Sila tandakan kotak pengakuan sebelum menghantar.'));
        redirect('staff/policy', ['id' => $pid]);
    }
    if ($p['ack_id']) {
        flash('info', t('Anda telah membuat pengakuan untuk versi {version} polisi ini.', ['version' => $p['version']]));
        redirect('staff/policy', ['id' => $pid]);
    }

    $ts = date('Y-m-d H:i:s');
    try {
        db()->beginTransaction();
        q('INSERT INTO acknowledgements (user_id, policy_id, policy_version, declaration, acknowledged_at, ip_address, user_agent, record_hash) VALUES (?,?,?,?,?,?,?,?)',
          [$uid, $pid, $p['version'], config('declaration'), $ts, client_ip(), user_agent(), ack_hash($uid, $pid, $p['version'], $ts)]);
        $ackId = last_id();
        log_activity('ACKNOWLEDGE', 'acknowledgement', "Pengakuan polisi {$p['ref_no']} versi {$p['version']} (ACK-" . str_pad((string) $ackId, 6, '0', STR_PAD_LEFT) . ')');
        notify([$uid], 'Pengakuan direkodkan', "Pengakuan anda untuk {$p['title']} (v{$p['version']}) telah direkodkan pada " . fdt($ts) . '.', url('staff/history'));
        db()->commit();
    } catch (PDOException $ex) {
        if (db()->inTransaction()) db()->rollBack();
        if (($ex->errorInfo[1] ?? 0) === 1062) { // pendua — dihalang oleh UNIQUE index
            flash('info', t('Pengakuan untuk versi ini telah pun direkodkan.'));
            redirect('staff/policy', ['id' => $pid]);
        }
        throw $ex;
    }
    redirect('staff/policy', ['id' => $pid, 'done' => 1]);
}

function staff_history(): void
{
    $u = current_user();
    $rows = rows('SELECT a.*, p.title, p.ref_no, p.version AS current_version, p.status AS policy_status, c.name AS cat_name
        FROM acknowledgements a JOIN policies p ON p.id = a.policy_id JOIN policy_categories c ON c.id = p.category_id
        WHERE a.user_id = ? ORDER BY a.acknowledged_at DESC', [$u['id']]);
    view('staff/history', ['title' => t('Sejarah Pengakuan'), 'subtitle' => t('Rekod rasmi pengakuan anda (baca sahaja)'), 'rows' => $rows]);
}
