-- =====================================================================
--  ePolisi — Skema pangkalan data (MySQL 8, InnoDB, utf8mb4)
--  Dijalankan oleh install.php. Setiap kenyataan diakhiri ";" + baris baru.
-- =====================================================================

DROP VIEW IF EXISTS v_assigned;
DROP TABLE IF EXISTS byod_forms;
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS acknowledgements;
DROP TABLE IF EXISTS policy_assignments;
DROP TABLE IF EXISTS policy_versions;
DROP TABLE IF EXISTS policies;
DROP TABLE IF EXISTS policy_categories;
DROP TABLE IF EXISTS admin_permissions;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS departments;

CREATE TABLE departments (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(20)  NOT NULL,
    name        VARCHAR(120) NOT NULL,
    status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_dept_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    staff_no              VARCHAR(20)  NOT NULL,
    name                  VARCHAR(120) NOT NULL,
    email                 VARCHAR(150) NOT NULL,
    phone                 VARCHAR(30)  NULL,
    position              VARCHAR(100) NULL,
    password_hash         VARCHAR(255) NOT NULL,
    role                  ENUM('superadmin','admin','staff','intern') NOT NULL DEFAULT 'staff',
    department_id         INT UNSIGNED NULL,
    status                ENUM('active','inactive') NOT NULL DEFAULT 'active',
    locale                VARCHAR(5) NULL,                 -- bahasa pilihan: ms / en
    must_change_password  TINYINT(1) NOT NULL DEFAULT 0,
    failed_attempts       TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until          DATETIME NULL,
    last_login            DATETIME NULL,
    created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_staff_no (staff_no),
    -- Hanya SEORANG Super Admin dibenarkan (NULL untuk peranan lain, jadi tidak bertembung)
    super_slot            TINYINT AS (IF(role = 'superadmin', 1, NULL)) STORED,
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_single_superadmin (super_slot),
    KEY idx_users_role_status (role, status),
    CONSTRAINT fk_users_dept FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kebenaran modul bagi peranan 'admin' (Super Admin mempunyai semua akses)
CREATE TABLE admin_permissions (
    user_id     INT UNSIGNED NOT NULL,
    permission  VARCHAR(30)  NOT NULL,
    granted_by  INT UNSIGNED NULL,
    granted_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, permission),
    CONSTRAINT fk_ap_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ap_granted FOREIGN KEY (granted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE policy_categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    description VARCHAR(255) NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cat_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE policies (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref_no          VARCHAR(40)  NOT NULL,
    title           VARCHAR(200) NOT NULL,
    description     TEXT NULL,
    category_id     INT UNSIGNED NOT NULL,
    version         VARCHAR(10)  NOT NULL,
    effective_date  DATE NOT NULL,
    file_path       VARCHAR(255) NOT NULL,
    file_name       VARCHAR(255) NOT NULL,
    file_size       INT UNSIGNED NOT NULL DEFAULT 0,
    allow_download  TINYINT(1) NOT NULL DEFAULT 1,
    status          ENUM('draft','active','archived') NOT NULL DEFAULT 'draft',
    locked          TINYINT(1) NULL DEFAULT NULL,   -- NULL = automatik (dikunci jika ada pengakuan), 1/0 = ditetapkan Super Admin
    published_at    DATETIME NULL,
    created_by      INT UNSIGNED NULL,
    updated_by      INT UNSIGNED NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      TIMESTAMP NULL DEFAULT NULL,    -- dipadam tetapi rekod pengakuan disimpan
    deleted_by      INT UNSIGNED NULL,
    UNIQUE KEY uq_policies_ref (ref_no),
    KEY idx_policies_status (status),
    CONSTRAINT fk_policies_cat FOREIGN KEY (category_id) REFERENCES policy_categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_policies_created FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_policies_updated FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_pol_deleted_by FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sejarah versi dokumen (setiap muat naik versi baharu)
CREATE TABLE policy_versions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    policy_id       INT UNSIGNED NOT NULL,
    version         VARCHAR(10)  NOT NULL,
    effective_date  DATE NOT NULL,
    file_path       VARCHAR(255) NOT NULL,
    file_name       VARCHAR(255) NOT NULL,
    file_size       INT UNSIGNED NOT NULL DEFAULT 0,
    change_note     VARCHAR(255) NULL,
    created_by      INT UNSIGNED NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_policy_version (policy_id, version),
    CONSTRAINT fk_pv_policy FOREIGN KEY (policy_id) REFERENCES policies(id) ON DELETE CASCADE,
    CONSTRAINT fk_pv_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE policy_assignments (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    policy_id      INT UNSIGNED NOT NULL,
    target_type    ENUM('all','department','intern') NOT NULL,
    department_id  INT UNSIGNED NULL,
    due_date       DATE NULL,
    assigned_by    INT UNSIGNED NULL,
    assigned_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pa_policy (policy_id),
    CONSTRAINT fk_pa_policy FOREIGN KEY (policy_id) REFERENCES policies(id) ON DELETE CASCADE,
    CONSTRAINT fk_pa_dept FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE,
    CONSTRAINT fk_pa_user FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rekod pengakuan: satu rekod bagi setiap staf + polisi + versi (UNIQUE elak pendua)
CREATE TABLE acknowledgements (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    policy_id        INT UNSIGNED NOT NULL,
    policy_version   VARCHAR(10)  NOT NULL,
    status           ENUM('completed') NOT NULL DEFAULT 'completed',
    declaration      VARCHAR(500) NOT NULL,
    acknowledged_at  DATETIME NOT NULL,
    ip_address       VARCHAR(45)  NULL,
    user_agent       VARCHAR(255) NULL,
    record_hash      CHAR(64) NOT NULL,
    UNIQUE KEY uq_ack (user_id, policy_id, policy_version),
    KEY idx_ack_policy (policy_id, policy_version),
    KEY idx_ack_time (acknowledged_at),
    CONSTRAINT fk_ack_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_ack_policy FOREIGN KEY (policy_id) REFERENCES policies(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    title       VARCHAR(150) NOT NULL,
    message     TEXT NOT NULL,
    link        VARCHAR(255) NULL,
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notif_user (user_id, is_read, created_at),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jejak audit
CREATE TABLE activity_logs (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NULL,
    actor_no     VARCHAR(20)  NULL,
    actor_name   VARCHAR(120) NULL,
    action       VARCHAR(50)  NOT NULL,
    module       VARCHAR(50)  NOT NULL,
    description  TEXT NULL,
    ip_address   VARCHAR(45)  NULL,
    user_agent   VARCHAR(255) NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_log_time (created_at),
    KEY idx_log_action (action),
    KEY idx_log_user (user_id),
    CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rekod pengakuan & log audit TIDAK BOLEH diubah atau dipadam (dikuatkuasa di peringkat DB)
CREATE TRIGGER trg_ack_no_update BEFORE UPDATE ON acknowledgements FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rekod pengakuan tidak boleh diubah';

CREATE TRIGGER trg_ack_no_delete BEFORE DELETE ON acknowledgements FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rekod pengakuan tidak boleh dipadam';

CREATE TRIGGER trg_log_no_update BEFORE UPDATE ON activity_logs FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Log audit tidak boleh diubah';

CREATE TRIGGER trg_log_no_delete BEFORE DELETE ON activity_logs FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Log audit tidak boleh dipadam';

-- Setiap pasangan polisi ↔ staf aktif yang diagihkan (semua staf / mengikut jabatan)
CREATE VIEW v_assigned AS
    SELECT pa.policy_id, u.id AS user_id, MIN(pa.due_date) AS due_date, MIN(pa.assigned_at) AS assigned_at
    FROM policy_assignments pa
    JOIN users u ON u.status = 'active' AND (
            (u.role = 'staff' AND (pa.target_type = 'all' OR (pa.target_type = 'department' AND pa.department_id = u.department_id)))
         OR (u.role = 'intern' AND pa.target_type = 'intern'))
    GROUP BY pa.policy_id, u.id;

-- Borang BYOD pelajar intern (HR muat naik borang, intern muat naik borang yang diisi)
CREATE TABLE byod_forms (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    sent_by        INT UNSIGNED NULL,
    sent_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    due_date       DATE NULL,
    note           VARCHAR(500) NULL,
    template_path  VARCHAR(255) NOT NULL,
    template_name  VARCHAR(200) NOT NULL,
    status         ENUM('pending','submitted') NOT NULL DEFAULT 'pending',
    file_path      VARCHAR(255) NULL,
    file_name      VARCHAR(200) NULL,
    file_size      INT UNSIGNED NULL,
    file_mime      VARCHAR(50)  NULL,
    submitted_at   DATETIME NULL,
    ip_address     VARCHAR(45)  NULL,
    KEY idx_byod_user (user_id, status),
    KEY idx_byod_status (status),
    CONSTRAINT fk_byod_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_byod_sender FOREIGN KEY (sent_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
