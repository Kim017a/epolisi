-- Benarkan akaun yang tidak digunakan dipadam walaupun ada log audit.
-- Log audit kekal: nama & no. staf pelaku disimpan dalam log itu sendiri,
-- dan user_id dikosongkan (SET NULL) apabila akaun dipadam.
-- Rekod pengakuan polisi kekal melindungi akaun (FK RESTRICT).

ALTER TABLE activity_logs
    ADD COLUMN actor_no   VARCHAR(20)  NULL AFTER user_id,
    ADD COLUMN actor_name VARCHAR(120) NULL AFTER actor_no;

-- Isi nama pelaku untuk log sedia ada (trigger kunci dibuka sementara)
DROP TRIGGER IF EXISTS trg_log_no_update;
UPDATE activity_logs l JOIN users u ON u.id = l.user_id SET l.actor_no = u.staff_no, l.actor_name = u.name;
CREATE TRIGGER trg_log_no_update BEFORE UPDATE ON activity_logs FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Log audit tidak boleh diubah';

ALTER TABLE activity_logs DROP FOREIGN KEY fk_log_user;
ALTER TABLE activity_logs ADD CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;
