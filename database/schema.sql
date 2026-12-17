-- =====================================================================
--  ePolisi — Skema pangkalan data (MySQL 8, InnoDB, utf8mb4)
--  Dijalankan oleh install.php. Setiap kenyataan diakhiri ";" + baris baru.
-- =====================================================================

DROP VIEW IF EXISTS v_assigned;
DROP TABLE IF EXISTS byod_settings;
DROP TABLE IF EXISTS byod_forms;
DROP TABLE IF EXISTS form_approvals;
DROP TABLE IF EXISTS form_submissions;
DROP TABLE IF EXISTS form_templates;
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
    company               VARCHAR(150) NULL,
    password_hash         VARCHAR(255) NOT NULL,
    role                  ENUM('superadmin','admin','staff','intern','vendor') NOT NULL DEFAULT 'staff',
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

-- Borang (Lampiran 2, 3, 4): templat yang boleh diedit oleh admin bermodul 'forms'
CREATE TABLE form_templates (
    code          VARCHAR(30) PRIMARY KEY,
    ref_prefix    VARCHAR(10) NOT NULL,
    name          VARCHAR(120) NOT NULL,
    icon          VARCHAR(40) NOT NULL DEFAULT 'fa-file-lines',
    roles         VARCHAR(60) NOT NULL DEFAULT 'staff,intern,vendor',
    mandatory     TINYINT(1) NOT NULL DEFAULT 0,
    sort_order    INT NOT NULL DEFAULT 0,
    title         VARCHAR(200) NOT NULL,
    intro         TEXT NULL,
    consent_title VARCHAR(100) NOT NULL DEFAULT 'Borang Persetujuan',
    consent       TEXT NULL,
    law_title     VARCHAR(100) NOT NULL DEFAULT 'Undang-undang & Peraturan',
    law           TEXT NULL,
    fields        JSON NOT NULL,
    steps         JSON NOT NULL,
    updated_by    INT UNSIGNED NULL,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_ftpl_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO form_templates (code, ref_prefix, name, icon, roles, mandatory, sort_order, title, intro, consent_title, consent, law_title, law, fields, steps) VALUES ('pks_akuan', 'AKP', 'Surat Akuan Pematuhan PKS', 'fa-file-signature', 'staff,intern,vendor', 1, 1, 'Surat Akuan Pematuhan Polisi Keselamatan Siber Majlis Bandaraya Alor Setar', 'Surat akuan ini wajib diisi oleh semua staf, pelajar latihan industri dan pembekal yang menggunakan perkhidmatan ICT Majlis Bandaraya Alor Setar (MBAS).\n* Polisi Keselamatan Siber MBAS boleh diperolehi di laman web rasmi Majlis Bandaraya Alor Setar.', 'Akuan Pematuhan', 'Saya telah menerima, membaca, memahami dan akur akan peruntukan-peruntukan yang terkandung di dalam Polisi Keselamatan Siber Majlis Bandaraya Alor Setar versi terkini.\nSaya bertanggungjawab untuk memastikan pematuhan PKS MBAS ini dan jika saya ingkar kepada peruntukan-peruntukan yang ditetapkan, maka tindakan sewajarnya boleh diambil ke atas diri saya.\nSaya juga bertanggungjawab untuk memastikan pematuhan PKS ini ke atas wakil syarikat, serta subkontraktor dan mana-mana rakan kongsi syarikat dalam memberi perkhidmatan di MBAS. (Pembekal sahaja)', 'Undang-undang & Peraturan', '', '[{"upper":true,"key":"full_name","section":"Maklumat Pengisytihar","label":"Nama (huruf besar)","type":"text","required":true,"placeholder":"","options":[]},{"placeholder":"900101-02-1234","key":"ic_no","section":"Maklumat Pengisytihar","label":"No. kad pengenalan","type":"ic","required":true,"upper":false,"options":[]},{"upper":true,"key":"position","section":"Maklumat Pengisytihar","label":"Jawatan","type":"text","required":true,"placeholder":"","options":[]},{"upper":true,"key":"department","section":"Maklumat Pengisytihar","label":"Bahagian / Nama syarikat","type":"text","required":true,"placeholder":"","options":[]}]', '["Pengesahan Pegawai Keselamatan ICT / Pengurus ICT"]');
INSERT INTO form_templates (code, ref_prefix, name, icon, roles, mandatory, sort_order, title, intro, consent_title, consent, law_title, law, fields, steps) VALUES ('byod', 'BYOD', 'Permohonan Penggunaan Peranti Peribadi (BYOD)', 'fa-laptop', 'staff,intern,vendor', 0, 2, 'Borang Permohonan Penggunaan Peranti Peribadi (BYOD)', 'Borang ini perlu dilengkapkan oleh pelajar latihan industri yang ingin menggunakan peranti peribadi semasa tempoh latihan di Majlis Bandaraya Alor Setar.\n*Permohonan ini tidak terpakai bagi penggunaan telefon bimbit peribadi.', 'Borang Persetujuan', 'Saya memahami bahawa saya bertanggungjawab ke atas penjagaan dan keselamatan peranti saya dan sebarang data MBAS yang disimpan di dalamnya.\nSaya bersetuju untuk melaporkan sebarang kehilangan data atau kerosakan kepada Bahagian Teknologi Maklumat dengan segera.', 'Undang-undang & Peraturan', 'Akta Rahsia Rasmi 1972 [Akta 88]: maklumat rasmi tidak boleh didedahkan kepada pihak yang tidak berkenaan.\nAkta Jenayah Komputer 1997 [Akta 563]: capaian tanpa kebenaran ke atas sistem atau bahan komputer adalah satu kesalahan.\nDasar Keselamatan ICT organisasi: semua pengguna wajib mematuhi dasar dan peraturan keselamatan ICT yang berkuat kuasa.\nPelanggaran mana-mana akta atau peraturan di atas boleh menyebabkan tindakan undang-undang dan latihan industri ditamatkan.', '[{"key":"full_name","section":"Maklumat Pemohon","label":"Nama","type":"text","required":true,"placeholder":"","upper":true,"options":[]},{"key":"position","section":"Maklumat Pemohon","label":"Jawatan","type":"text","required":true,"placeholder":"cth: PELAJAR LATIHAN INDUSTRI","upper":true,"options":[]},{"key":"department","section":"Maklumat Pemohon","label":"Bahagian","type":"text","required":true,"placeholder":"cth: TEKNOLOGI MAKLUMAT","upper":true,"options":[]},{"key":"phone","section":"Maklumat Pemohon","label":"No. telefon","type":"text","required":true,"placeholder":"cth: 012-3456789","upper":false,"options":[]},{"key":"email","section":"Maklumat Pemohon","label":"Emel","type":"text","required":true,"placeholder":"cth: nama@contoh.com","upper":false,"options":[]},{"key":"device_type","section":"Maklumat Peranti","label":"Jenis peranti","type":"select","required":true,"placeholder":"","upper":false,"options":["Komputer riba (laptop)","Tablet","Lain-lain"]},{"key":"laptop_brand","section":"Maklumat Peranti","label":"Jenama","type":"text","required":true,"placeholder":"cth: DELL","upper":true,"options":[]},{"key":"laptop_model","section":"Maklumat Peranti","label":"Model","type":"text","required":true,"placeholder":"cth: LATITUDE 5440","upper":true,"options":[]},{"key":"laptop_serial","section":"Maklumat Peranti","label":"No. siri","type":"text","required":true,"placeholder":"cth: 5CD1234XYZ","upper":true,"options":[]},{"key":"laptop_os","section":"Maklumat Peranti","label":"Sistem pengoperasian (OS)","type":"text","required":true,"placeholder":"cth: WINDOWS 11 PRO","upper":true,"options":[]},{"key":"intern_start","section":"Maklumat Peranti","label":"Tempoh penggunaan: dari","type":"date","required":true,"placeholder":"","upper":false,"options":[]},{"key":"intern_end","section":"Maklumat Peranti","label":"Tempoh penggunaan: hingga","type":"date","required":true,"placeholder":"","upper":false,"options":[]},{"key":"purpose","section":"Tujuan","label":"Tujuan penggunaan peranti","type":"textarea","required":true,"placeholder":"cth: Digunakan untuk tugasan latihan industri di Bahagian Teknologi Maklumat.","upper":false,"options":[]},{"key":"sec_auth","section":"Kawalan Keselamatan","label":"Pengesahan peranti (cth.: kata laluan, biometrik, dll.)","type":"select","required":true,"placeholder":"","upper":false,"options":["Ada","Tiada"]},{"key":"sec_antivirus","section":"Kawalan Keselamatan","label":"Perisian antivirus / perlindungan malware","type":"select","required":true,"placeholder":"","upper":false,"options":["Ada","Tiada"]},{"key":"sec_lost","section":"Kawalan Keselamatan","label":"Pengurusan peranti hilang / dicuri (cth.: Find My Device app)","type":"select","required":true,"placeholder":"","upper":false,"options":["Ada","Tiada"]}]', '["Disokong oleh","Diluluskan oleh"]');
INSERT INTO form_templates (code, ref_prefix, name, icon, roles, mandatory, sort_order, title, intro, consent_title, consent, law_title, law, fields, steps) VALUES ('pks_kecuali', 'PKP', 'Permohonan Pengecualian Pematuhan PKS', 'fa-file-circle-exclamation', 'staff,intern,vendor', 1, 3, 'Permohonan Pengecualian Pematuhan Polisi Keselamatan Siber Majlis Bandaraya Alor Setar', 'Borang ini diisi oleh pemohon yang memerlukan pengecualian daripada mematuhi mana-mana klausa dalam Polisi Keselamatan Siber Majlis Bandaraya Alor Setar (PKS MBAS).\n* Pengecualian ini hendaklah dimohon semula selepas tempoh 6 bulan daripada permohonan.', 'Borang Persetujuan', '', 'Undang-undang & Peraturan', '', '[{"upper":true,"key":"full_name","section":"Maklumat Pemohon","label":"Nama","type":"text","required":true,"placeholder":"","options":[]},{"upper":true,"key":"position","section":"Maklumat Pemohon","label":"Jawatan","type":"text","required":true,"placeholder":"","options":[]},{"upper":true,"key":"department","section":"Maklumat Pemohon","label":"Bahagian","type":"text","required":true,"placeholder":"","options":[]},{"key":"exempt_start","section":"Tempoh Pengecualian","label":"Tarikh mula pengecualian","type":"date","required":true,"placeholder":"","upper":false,"options":[]},{"key":"exempt_end","section":"Tempoh Pengecualian","label":"Tarikh tamat pengecualian","type":"date","required":true,"placeholder":"","upper":false,"options":[]},{"options":["Pengecualian (Klausa dalam PKS)","Justifikasi"],"key":"exempt_items","section":"Butiran Pengecualian","label":"Butiran pengecualian","type":"table","required":true,"placeholder":"","upper":false}]', '["Disokong oleh","Kelulusan Datuk Bandar MBAS"]');

-- Borang yang dihantar kepada staf / intern / vendor: diisi dalam talian, kemudian diluluskan berperingkat
CREATE TABLE form_submissions (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    template_code  VARCHAR(30) NOT NULL DEFAULT 'byod',
    sent_by        INT UNSIGNED NULL,
    sent_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    due_date       DATE NULL,
    note           VARCHAR(500) NULL,
    template_path  VARCHAR(255) NULL,
    template_name  VARCHAR(200) NULL,
    status         ENUM('pending','submitted','approved','rejected') NOT NULL DEFAULT 'pending',
    full_name      VARCHAR(150) NULL,
    answers        JSON NULL,
    fields_json    JSON NULL,
    form_title     VARCHAR(200) NULL,
    consent_text   TEXT NULL,
    consent_title  VARCHAR(100) NULL,
    law_text       TEXT NULL,
    law_title      VARCHAR(100) NULL,
    steps_json     JSON NULL,
    file_path      VARCHAR(255) NULL,
    file_name      VARCHAR(200) NULL,
    file_size      INT UNSIGNED NULL,
    file_mime      VARCHAR(50)  NULL,
    submitted_at   DATETIME NULL,
    decided_at     DATETIME NULL,
    ip_address     VARCHAR(45)  NULL,
    KEY idx_byod_user (user_id, status),
    KEY idx_byod_status (status),
    KEY idx_form_tpl (template_code, status),
    CONSTRAINT fk_byod_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_byod_sender FOREIGN KEY (sent_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_form_tpl FOREIGN KEY (template_code) REFERENCES form_templates(code) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE form_approvals (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    form_id      INT UNSIGNED NOT NULL,
    step_no      TINYINT UNSIGNED NOT NULL,
    step_label   VARCHAR(150) NOT NULL,
    decision     ENUM('approved','rejected') NOT NULL,
    officer_name VARCHAR(150) NULL,
    remarks      VARCHAR(1000) NULL,
    acted_by     INT UNSIGNED NULL,
    acted_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_fa_step (form_id, step_no),
    CONSTRAINT fk_fa_form FOREIGN KEY (form_id) REFERENCES form_submissions(id) ON DELETE CASCADE,
    CONSTRAINT fk_fa_user FOREIGN KEY (acted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
