-- =====================================================================
--  Migrasi 001 — Peranan Super Admin & kebenaran modul admin
--  Untuk pangkalan data sedia ada (data TIDAK dipadam).
--  Jalankan: php database/migrate.php
-- =====================================================================

ALTER TABLE users MODIFY role ENUM('superadmin','admin','staff') NOT NULL DEFAULT 'staff';

CREATE TABLE IF NOT EXISTS admin_permissions (
    user_id     INT UNSIGNED NOT NULL,
    permission  VARCHAR(30)  NOT NULL,
    granted_by  INT UNSIGNED NULL,
    granted_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, permission),
    CONSTRAINT fk_ap_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ap_granted FOREIGN KEY (granted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pentadbir sistem asal menjadi Super Admin
UPDATE users SET role = 'superadmin' WHERE staff_no = 'A0001';

-- Admin sedia ada kekalkan akses penuh (Super Admin boleh hadkan kemudian)
INSERT IGNORE INTO admin_permissions (user_id, permission)
    SELECT u.id, p.perm FROM users u
    JOIN (SELECT 'dashboard' AS perm UNION ALL SELECT 'policies' UNION ALL SELECT 'categories' UNION ALL SELECT 'staff'
          UNION ALL SELECT 'departments' UNION ALL SELECT 'records' UNION ALL SELECT 'reports' UNION ALL SELECT 'logs') p
    WHERE u.role = 'admin';
