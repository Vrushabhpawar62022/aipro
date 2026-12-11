-- CampusAI Phase 7 Database Migrations

USE campusai;

-- 1. Notifications Table
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `category` ENUM('Notice', 'Exam', 'Timetable', 'Fee', 'Certificate', 'System') DEFAULT 'System',
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` BOOLEAN DEFAULT FALSE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

-- 2. Student QR ID Security
ALTER TABLE `students` 
ADD COLUMN `qr_token` VARCHAR(64) UNIQUE DEFAULT NULL AFTER `current_semester`,
ADD COLUMN `enrollment_status` ENUM('Active', 'Inactive', 'Graduated') DEFAULT 'Active' AFTER `qr_token`;

-- 3. Certificate Automation Extensions
ALTER TABLE `certificate_applications` 
MODIFY COLUMN `status` ENUM('Submitted', 'Under Review', 'Approved', 'Rejected', 'Issued') DEFAULT 'Submitted',
ADD COLUMN `rejection_reason` TEXT DEFAULT NULL AFTER `status`,
ADD COLUMN `serial_number` VARCHAR(64) UNIQUE DEFAULT NULL AFTER `rejection_reason`,
ADD COLUMN `issued_at` TIMESTAMP NULL DEFAULT NULL AFTER `serial_number`;

-- 4. Chatbot Analytics & Feedback Extensions
ALTER TABLE `chat_messages`
ADD COLUMN `feedback` TINYINT DEFAULT 0 COMMENT '1 for upvote, -1 for downvote, 0 for none',
ADD COLUMN `latency_ms` INT DEFAULT NULL COMMENT 'Time taken by AI provider';
