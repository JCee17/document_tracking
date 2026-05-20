-- Fix departments issue in database

-- 1. Drop the unused 'departments' varchar column from users table
ALTER TABLE users DROP COLUMN departments;

-- 2. Update invalid department_id values (e.g., set to 4 for IT Department if 0)
UPDATE users SET department_id = 4 WHERE department_id = 0;

-- 3. Add foreign key constraint to enforce referential integrity
ALTER TABLE users ADD CONSTRAINT fk_users_department_id FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT ON UPDATE CASCADE;

-- 4. Verify the changes
SELECT u.id, u.name, u.username, u.department_id, d.name AS department_name
FROM users u
LEFT JOIN departments d ON u.department_id = d.id
LIMIT 10;
