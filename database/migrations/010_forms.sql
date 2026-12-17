-- Sistem borang berbilang: Lampiran 2 (Surat Akuan Pematuhan PKS), Lampiran 3 (BYOD) dan
-- Lampiran 4 (Permohonan Pengecualian Pematuhan PKS). Templat borang dalam form_templates,
-- borang yang dihantar dalam form_submissions (dahulu byod_forms) dan kelulusan berperingkat
-- dalam form_approvals. Peranan baharu 'vendor' (pembekal) dan modul akses 'forms'.


ALTER TABLE users
    MODIFY role ENUM('superadmin','admin','staff','intern','vendor') NOT NULL DEFAULT 'staff',
    ADD COLUMN company VARCHAR(150) NULL AFTER position;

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

INSERT INTO form_templates (code, ref_prefix, name, icon, roles, mandatory, sort_order, title, intro, consent_title, consent, law_title, law, fields, steps) VALUES ('byod', 'BYOD', 'Permohonan Penggunaan Peranti Peribadi (BYOD)', 'fa-laptop', 'staff,intern,vendor', 0, 2, (SELECT svalue FROM byod_settings WHERE skey = 'title'), (SELECT svalue FROM byod_settings WHERE skey = 'intro'), 'Borang Persetujuan', (SELECT svalue FROM byod_settings WHERE skey = 'consent'), 'Undang-undang & Peraturan', (SELECT svalue FROM byod_settings WHERE skey = 'law'), (SELECT svalue FROM byod_settings WHERE skey = 'fields'), '["Disokong oleh","Diluluskan oleh"]');

INSERT INTO form_templates (code, ref_prefix, name, icon, roles, mandatory, sort_order, title, intro, consent_title, consent, law_title, law, fields, steps) VALUES ('pks_kecuali', 'PKP', 'Permohonan Pengecualian Pematuhan PKS', 'fa-file-circle-exclamation', 'staff,intern,vendor', 1, 3, 'Permohonan Pengecualian Pematuhan Polisi Keselamatan Siber Majlis Bandaraya Alor Setar', 'Borang ini diisi oleh pemohon yang memerlukan pengecualian daripada mematuhi mana-mana klausa dalam Polisi Keselamatan Siber Majlis Bandaraya Alor Setar (PKS MBAS).\n* Pengecualian ini hendaklah dimohon semula selepas tempoh 6 bulan daripada permohonan.', 'Borang Persetujuan', '', 'Undang-undang & Peraturan', '', '[{"upper":true,"key":"full_name","section":"Maklumat Pemohon","label":"Nama","type":"text","required":true,"placeholder":"","options":[]},{"upper":true,"key":"position","section":"Maklumat Pemohon","label":"Jawatan","type":"text","required":true,"placeholder":"","options":[]},{"upper":true,"key":"department","section":"Maklumat Pemohon","label":"Bahagian","type":"text","required":true,"placeholder":"","options":[]},{"key":"exempt_start","section":"Tempoh Pengecualian","label":"Tarikh mula pengecualian","type":"date","required":true,"placeholder":"","upper":false,"options":[]},{"key":"exempt_end","section":"Tempoh Pengecualian","label":"Tarikh tamat pengecualian","type":"date","required":true,"placeholder":"","upper":false,"options":[]},{"options":["Pengecualian (Klausa dalam PKS)","Justifikasi"],"key":"exempt_items","section":"Butiran Pengecualian","label":"Butiran pengecualian","type":"table","required":true,"placeholder":"","upper":false}]', '["Disokong oleh","Kelulusan Datuk Bandar MBAS"]');

DROP TABLE byod_settings;

RENAME TABLE byod_forms TO form_submissions;

ALTER TABLE form_submissions
    ADD COLUMN template_code VARCHAR(30) NOT NULL DEFAULT 'byod' AFTER user_id,
    MODIFY status ENUM('pending','submitted','approved','rejected') NOT NULL DEFAULT 'pending',
    ADD COLUMN consent_title VARCHAR(100) NULL AFTER consent_text,
    ADD COLUMN law_title VARCHAR(100) NULL AFTER law_text,
    ADD COLUMN steps_json JSON NULL AFTER law_title,
    ADD COLUMN decided_at DATETIME NULL AFTER submitted_at,
    ADD KEY idx_form_tpl (template_code, status),
    ADD CONSTRAINT fk_form_tpl FOREIGN KEY (template_code) REFERENCES form_templates(code) ON UPDATE CASCADE;

UPDATE form_submissions SET steps_json = (SELECT steps FROM form_templates WHERE code = 'byod') WHERE status = 'submitted';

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

-- Admin Sumber Manusia yang sebelum ini mengurus borang BYOD mengekalkan akses melalui modul baharu
INSERT IGNORE INTO admin_permissions (user_id, permission)
    SELECT u.id, 'forms' FROM users u JOIN departments d ON d.id = u.department_id
    JOIN admin_permissions p ON p.user_id = u.id AND p.permission = 'policies'
    WHERE u.role = 'admin' AND d.code = 'SM';
