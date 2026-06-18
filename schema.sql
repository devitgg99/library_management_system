-- Athena Library Management System Database Schema
-- Compatible with phpMyAdmin (MySQL / MariaDB)

CREATE DATABASE IF NOT EXISTS `library_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `library_db`;

-- 1. Category Table
CREATE TABLE IF NOT EXISTS `category` (
  `category_id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_name` VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 2. Location Table
CREATE TABLE IF NOT EXISTS `location` (
  `location_id` INT AUTO_INCREMENT PRIMARY KEY,
  `floor` VARCHAR(20) NOT NULL,
  `section` VARCHAR(50) NOT NULL,
  `shelf_number` VARCHAR(20) NOT NULL,
  `row_number` VARCHAR(20) NOT NULL,
  UNIQUE KEY `unique_loc` (`floor`, `section`, `shelf_number`, `row_number`)
) ENGINE=InnoDB;

-- 3. Book Table
CREATE TABLE IF NOT EXISTS `book` (
  `book_id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT NOT NULL,
  `location_id` INT DEFAULT NULL,
  `author` VARCHAR(100) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `published_year` INT NOT NULL,
  `description` VARCHAR(500) NOT NULL,
  `book_image_url` VARCHAR(2083) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `category`(`category_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (`location_id`) REFERENCES `location`(`location_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4. Role Table
CREATE TABLE IF NOT EXISTS `role` (
  `role_id` INT AUTO_INCREMENT PRIMARY KEY,
  `role_name` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 5. User Table
CREATE TABLE IF NOT EXISTS `user` (
  `user_id` INT AUTO_INCREMENT PRIMARY KEY,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(200) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `role`(`role_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Seed Default Categories
INSERT INTO `category` (`category_name`) VALUES 
('Fiction'), 
('Science'), 
('History'), 
('Technology'), 
('Biography'), 
('Philosophy'), 
('Art')
ON DUPLICATE KEY UPDATE `category_name` = VALUES(`category_name`);

-- Seed Default Roles
INSERT INTO `role` (`role_id`, `role_name`) VALUES 
(1, 'Admin'), 
(2, 'User')
ON DUPLICATE KEY UPDATE `role_name` = VALUES(`role_name`);

-- Seed Default Accounts
-- Default Admin: admin@library.com / Password: Admin123 (role_id: 1)
-- Default User: user@library.com / Password: User123 (role_id: 2)
INSERT INTO `user` (`first_name`, `last_name`, `email`, `password`, `role_id`) VALUES 
('LMS', 'Admin', 'admin@library.com', '$2y$10$U3534M3gq/92R227xV022uJc19N.jW29gY/n/Uf7K9sZ/t4q.Y3t.', 1),
('John', 'Doe', 'user@library.com', '$2y$10$tZ2cOqNeq/R7e41Wb816a.t32jYVpP92i6e8P7f8v.o8z1t.K6w.y', 2)
ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);
