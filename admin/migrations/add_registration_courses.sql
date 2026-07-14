-- Optional: registration courses are also auto-synced via include/student_application.php
-- Run in phpMyAdmin if you prefer SQL-only setup.

UPDATE course SET coursename = 'Primary Health Care (CMS ED)', status = 1 WHERE id = 1;
UPDATE course SET status = 0 WHERE id IN (2, 5);
UPDATE course SET coursename = 'Diploma in Naturopathy & Yoga (DNYS)', status = 1 WHERE id = 3;
UPDATE course SET coursename = 'Emergency Medical Technician (EMT)', status = 1 WHERE id = 4;
UPDATE course SET coursename = 'Bachelor of Naturopathy & Yogic Sciences (BNYS)', status = 1 WHERE id = 6;
UPDATE course SET coursename = 'Diploma in Cupping Therapy', status = 1 WHERE id = 7;
UPDATE course SET coursename = 'Diploma in First Aid Specialist', status = 1 WHERE id = 8;
UPDATE course SET coursename = 'Bachelor of Ayurvedic Medicine (BAMS)', status = 1 WHERE id = 9;

INSERT INTO course (coursename, amount, created, status)
SELECT * FROM (
  SELECT 'Diploma in Yoga / BNYS stream (DBYS)' AS coursename, 0 AS amount, NOW() AS created, 1 AS status
  UNION SELECT 'Bachelor of Physiotherapy (BPT)', 0, NOW(), 1
  UNION SELECT 'Doctor of Physiotherapy (DPT)', 0, NOW(), 1
  UNION SELECT 'D.Pharm (Diploma in Pharmacy)', 0, NOW(), 1
  UNION SELECT 'B.Pharm (Bachelor of Pharmacy)', 0, NOW(), 1
  UNION SELECT 'Community Health Certificate (CCH)', 0, NOW(), 1
  UNION SELECT 'Maternal & Child Health Nursing (MCCHN)', 0, NOW(), 1
  UNION SELECT 'Child / Pediatric Health Care', 0, NOW(), 1
  UNION SELECT 'Bachelor of Electropathy Medicine (BEMS)', 0, NOW(), 1
  UNION SELECT 'SMT (Short medical / skill training)', 0, NOW(), 1
  UNION SELECT 'Certificate in Telemedicine Assistant', 0, NOW(), 1
) AS new_courses
WHERE NOT EXISTS (
  SELECT 1 FROM course c WHERE LOWER(TRIM(c.coursename)) = LOWER(TRIM(new_courses.coursename))
);
