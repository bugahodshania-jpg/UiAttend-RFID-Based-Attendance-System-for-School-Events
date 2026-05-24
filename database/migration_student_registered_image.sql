ALTER TABLE student_data
ADD COLUMN student_image LONGTEXT DEFAULT NULL
AFTER profile_image;
