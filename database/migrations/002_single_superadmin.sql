-- Hadkan sistem kepada SEORANG Super Admin sahaja.
-- Jika lebih daripada seorang wujud, Super Admin pertama (id terkecil) dikekalkan;
-- selebihnya diturunkan kepada Admin dengan akses Dashboard sahaja (Super Admin boleh tambah kemudian).

CREATE TEMPORARY TABLE tmp_extra_super AS
    SELECT id FROM users
    WHERE role = 'superadmin' AND id > (SELECT m.id FROM (SELECT MIN(id) AS id FROM users WHERE role = 'superadmin') m);

UPDATE users SET role = 'admin' WHERE id IN (SELECT id FROM tmp_extra_super);
INSERT IGNORE INTO admin_permissions (user_id, permission) SELECT id, 'dashboard' FROM tmp_extra_super;
DROP TEMPORARY TABLE tmp_extra_super;

ALTER TABLE users
    ADD COLUMN super_slot TINYINT AS (IF(role = 'superadmin', 1, NULL)) STORED AFTER updated_at,
    ADD UNIQUE KEY uq_single_superadmin (super_slot);
