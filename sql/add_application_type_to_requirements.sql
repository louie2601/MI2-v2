-- Add application_type column to requirements table so Registrar announcements target application types
ALTER TABLE `requirements` 
ADD COLUMN `application_type` ENUM('New Student','Returning','Both') NOT NULL DEFAULT 'New Student' AFTER `grade_level`;
