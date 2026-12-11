-- CampusAI Phase 5 Database Migrations

USE campusai;

-- We assume `documents` table exists from Phase 1/2, but we need to ensure it has RAG fields.
-- Let's create it if it doesn't exist, or alter it if it does.
CREATE TABLE IF NOT EXISTS `documents` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `filename` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `category` ENUM('syllabus', 'notice', 'policy', 'other') DEFAULT 'other',
  `department_id` INT DEFAULT NULL,
  `course_id` INT DEFAULT NULL,
  `is_published` BOOLEAN DEFAULT TRUE,
  `indexing_status` ENUM('Pending', 'Processing', 'Indexed', 'Failed', 'Superseded') DEFAULT 'Pending',
  `status_message` TEXT,
  `content_hash` VARCHAR(64),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Full-text searchable chunks for RAG
CREATE TABLE IF NOT EXISTS `document_chunks` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `document_id` INT NOT NULL,
  `chunk_index` INT NOT NULL,
  `page_number` INT DEFAULT NULL,
  `chunk_text` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`document_id`) REFERENCES `documents`(`id`) ON DELETE CASCADE
);

-- MySQL Full-Text index for semantic/keyword search
ALTER TABLE `document_chunks` ADD FULLTEXT INDEX `ft_idx_chunk_text` (`chunk_text`);
