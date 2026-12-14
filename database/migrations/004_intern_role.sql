-- Intern sebagai peranan (bukan jabatan).
-- Intern berkelakuan seperti staf: baca & akui polisi jabatan mereka.

ALTER TABLE users MODIFY role ENUM('superadmin','admin','staff','intern') NOT NULL DEFAULT 'staff';

-- Agihan polisi kini merangkumi staf dan intern
DROP VIEW IF EXISTS v_assigned;
CREATE VIEW v_assigned AS
    SELECT pa.policy_id, u.id AS user_id, MIN(pa.due_date) AS due_date, MIN(pa.assigned_at) AS assigned_at
    FROM policy_assignments pa
    JOIN users u ON u.role IN ('staff','intern') AND u.status = 'active'
        AND (pa.target_type = 'all' OR pa.department_id = u.department_id)
    GROUP BY pa.policy_id, u.id;

-- Pindahkan ahli jabatan INTERN ke peranan Intern (jabatan dikosongkan; tetapkan kemudian)
UPDATE users u JOIN departments d ON d.id = u.department_id
   SET u.role = 'intern', u.department_id = NULL
 WHERE d.code = 'INT' AND u.role = 'staff';

-- Buang agihan polisi ke jabatan INTERN, kemudian jabatan itu sendiri
DELETE pa FROM policy_assignments pa JOIN departments d ON d.id = pa.department_id WHERE d.code = 'INT';
DELETE FROM departments WHERE code = 'INT' AND NOT EXISTS (SELECT 1 FROM users WHERE department_id = departments.id);
