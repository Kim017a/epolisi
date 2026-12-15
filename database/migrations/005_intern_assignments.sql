-- Polisi untuk intern hanya diagihkan oleh Admin Sumber Manusia (atau Super Admin).
-- Agihan 'all' dan 'department' kini untuk staf sahaja; intern hanya menerima agihan 'intern'.

ALTER TABLE policy_assignments MODIFY target_type ENUM('all','department','intern') NOT NULL;

DROP VIEW IF EXISTS v_assigned;
CREATE VIEW v_assigned AS
    SELECT pa.policy_id, u.id AS user_id, MIN(pa.due_date) AS due_date, MIN(pa.assigned_at) AS assigned_at
    FROM policy_assignments pa
    JOIN users u ON u.status = 'active' AND (
            (u.role = 'staff' AND (pa.target_type = 'all' OR (pa.target_type = 'department' AND pa.department_id = u.department_id)))
         OR (u.role = 'intern' AND pa.target_type = 'intern'))
    GROUP BY pa.policy_id, u.id;
