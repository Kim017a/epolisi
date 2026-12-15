-- Borang BYOD (Bring Your Own Device) untuk pelajar intern.
-- Admin Sumber Manusia muat naik borang rasmi (PDF) & hantar kepada intern →
-- intern muat turun, isi & tandatangan, kemudian muat naik semula → HR lihat / cetak.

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
