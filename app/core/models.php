<?php
/* ------------------------------------------------------------------
 *  Pertanyaan data dikongsi
 *  v_assigned = paparan (VIEW) setiap pasangan polisi ↔ staf yang diagihkan.
 *  Status "Selesai" = wujud pengakuan untuk VERSI SEMASA polisi.
 * ------------------------------------------------------------------ */

const ASSIGN_BASE = " FROM v_assigned v
    JOIN policies p ON p.id = v.policy_id AND p.status = 'active'
    JOIN users u ON u.id = v.user_id
    LEFT JOIN departments d ON d.id = u.department_id
    JOIN policy_categories c ON c.id = p.category_id
    LEFT JOIN acknowledgements a ON a.user_id = v.user_id AND a.policy_id = p.id AND a.policy_version = p.version ";

/** Semua polisi aktif yang diagihkan kepada seorang staf, beserta status pengakuan versi semasa. */
function staff_policies_list(int $uid): array
{
    return rows("SELECT p.*, c.name AS cat_name, v.due_date, v.assigned_at, a.id AS ack_id, a.acknowledged_at"
        . ASSIGN_BASE . " WHERE v.user_id = ? ORDER BY (a.id IS NULL) DESC, p.published_at DESC", [$uid]);
}

function staff_policy_row(int $uid, int $pid): ?array
{
    return row("SELECT p.*, c.name AS cat_name, v.due_date, v.assigned_at, a.id AS ack_id, a.acknowledged_at, a.record_hash, a.ip_address AS ack_ip"
        . ASSIGN_BASE . " WHERE v.user_id = ? AND p.id = ?", [$uid, $pid]);
}

function overall_stats(): array
{
    $r = row("SELECT COUNT(*) AS total, COUNT(a.id) AS done" . ASSIGN_BASE);
    $total = (int) $r['total'];
    $done = (int) $r['done'];
    return ['total' => $total, 'done' => $done, 'pending' => $total - $done, 'pct' => pct($done, $total)];
}

function policy_progress(): array
{
    return rows("SELECT p.id, p.ref_no, p.title, p.version, p.effective_date, c.name AS cat_name,
            COUNT(v.user_id) AS total, COUNT(a.id) AS done
        FROM policies p
        JOIN policy_categories c ON c.id = p.category_id
        LEFT JOIN v_assigned v ON v.policy_id = p.id
        LEFT JOIN acknowledgements a ON a.user_id = v.user_id AND a.policy_id = p.id AND a.policy_version = p.version
        WHERE p.status = 'active'
        GROUP BY p.id, p.ref_no, p.title, p.version, p.effective_date, c.name
        ORDER BY p.title");
}

function dept_progress(): array
{
    return rows("SELECT d.id, COALESCE(d.name, ?) AS name, COUNT(*) AS total, COUNT(a.id) AS done,
            COUNT(DISTINCT u.id) AS staff"
        . ASSIGN_BASE . " GROUP BY d.id, d.name ORDER BY name", [t('Tiada Jabatan')]);
}

/** Subquery ringkasan pengakuan bagi setiap staf. */
const STAFF_SUMMARY = "(SELECT v.user_id, COUNT(*) AS total, COUNT(a.id) AS done
    FROM v_assigned v
    JOIN policies p ON p.id = v.policy_id AND p.status = 'active'
    LEFT JOIN acknowledgements a ON a.user_id = v.user_id AND a.policy_id = p.id AND a.policy_version = p.version
    GROUP BY v.user_id)";

function unread_count(int $uid): int
{
    return (int) val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$uid]);
}

/** ID staf yang diagihkan polisi tertentu. */
function assigned_user_ids(int $pid): array
{
    return array_map('intval', array_column(rows('SELECT user_id FROM v_assigned WHERE policy_id = ?', [$pid]), 'user_id'));
}

function departments_all(bool $activeOnly = false): array
{
    return rows('SELECT id, code, name, status FROM departments' . ($activeOnly ? " WHERE status = 'active'" : '') . ' ORDER BY name');
}

/** Jabatan aktif berserta bilangan staf aktif (untuk pemilih capaian polisi). */
function active_intern_count(): int
{
    return (int) val("SELECT COUNT(*) FROM users WHERE role = 'intern' AND status = 'active'");
}

function departments_with_staff(): array
{
    return rows("SELECT d.id, d.code, d.name, (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id AND u.role = 'staff' AND u.status = 'active') AS staff
        FROM departments d WHERE d.status = 'active' ORDER BY d.name");
}

function categories_all(): array
{
    return rows('SELECT id, name FROM policy_categories ORDER BY name');
}

/** Kunci berkesan: ditetapkan Super Admin (1/0), atau automatik jika ada rekod pengakuan (NULL). */
function policy_locked(array $p, int $acks): bool
{
    return $p['locked'] === null ? $acks > 0 : (bool) (int) $p['locked'];
}

/** Bilangan borang yang menunggu kelulusan (menu admin Pengurusan Borang). */
function forms_waiting_count(): int
{
    try {
        return (int) val("SELECT COUNT(*) FROM form_submissions WHERE status = 'submitted'");
    } catch (Throwable $t) {
        return 0;
    }
}

/** Bilangan borang belum diisi oleh staf / intern / vendor (untuk menu & dashboard). */
function forms_pending_count(int $uid): int
{
    try {
        return (int) val("SELECT COUNT(*) FROM form_submissions WHERE user_id = ? AND status = 'pending'", [$uid]);
    } catch (Throwable $t) {
        return 0;
    }
}
