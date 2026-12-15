-- Kunci polisi ditentukan oleh Super Admin.
--   locked NULL = automatik (dikunci jika ada rekod pengakuan), 1 = dikunci, 0 = dibuka.
-- Polisi yang dipadam selepas ada pengakuan disembunyikan (deleted_at) supaya rekod pengakuan kekal.

ALTER TABLE policies
    ADD COLUMN locked     TINYINT(1)   NULL DEFAULT NULL AFTER status,
    ADD COLUMN deleted_at TIMESTAMP    NULL DEFAULT NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL,
    ADD CONSTRAINT fk_pol_deleted_by FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL;
