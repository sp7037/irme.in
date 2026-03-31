-- Fix students table: ensure each student has a unique auto-incrementing id
-- Run this ONCE in phpMyAdmin (or: mysql -u root -p irme_web < fix_students_table.sql)
-- Local DB: irme_web | Live DB: irmein_web
--
-- Why: If id is not AUTO_INCREMENT, every new student gets id=0 and edit always shows the first one.

-- Step 1: Fix existing rows that have id=0 (assign unique ids so we can add AUTO_INCREMENT)
-- Only run this block if you have multiple rows with id=0.

CREATE TEMPORARY TABLE IF NOT EXISTS _fix_students_id (
  row_num INT AUTO_INCREMENT PRIMARY KEY,
  s_created DATETIME,
  s_username VARCHAR(255),
  s_phone VARCHAR(50),
  s_name VARCHAR(255)
);

INSERT INTO _fix_students_id (s_created, s_username, s_phone, s_name)
SELECT created, username, phone, name
FROM students
WHERE id = 0
ORDER BY created, id;

SET @maxid = (SELECT COALESCE(MAX(id), 0) FROM students);

UPDATE students s
JOIN _fix_students_id f
  ON s.created = f.s_created
  AND s.username = f.s_username
  AND IFNULL(s.phone,'') = IFNULL(f.s_phone,'')
  AND IFNULL(s.name,'') = IFNULL(f.s_name,'')
SET s.id = @maxid + f.row_num
WHERE s.id = 0;

DROP TEMPORARY TABLE IF EXISTS _fix_students_id;

-- Step 2: Make id AUTO_INCREMENT so new students get unique ids
-- (If id is already PRIMARY KEY, only MODIFY is needed.)

ALTER TABLE students
  MODIFY COLUMN id INT NOT NULL AUTO_INCREMENT;

-- If you get "Duplicate column name 'id'" or key error, the column may already be
-- primary. Try only: ALTER TABLE students MODIFY COLUMN id INT NOT NULL AUTO_INCREMENT;
