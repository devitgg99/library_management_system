-- Athena Library Management System Database Schema
-- Compatible with phpMyAdmin (MySQL / MariaDB)

CREATE DATABASE IF NOT EXISTS `library_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `library_db`;

-- 1. Category Table
CREATE TABLE IF NOT EXISTS `category` (
  `category_id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_name` VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 2. Book Table
CREATE TABLE IF NOT EXISTS `book` (
  `book_id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT NOT NULL,
  `author` VARCHAR(255) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 0,
  `published_year` INT NOT NULL,
  `description` TEXT,
  `book_image_url` VARCHAR(2083) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `category`(`category_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 3. Book_Location Table
CREATE TABLE IF NOT EXISTS `book_location` (
  `location_id` INT AUTO_INCREMENT PRIMARY KEY,
  `book_id` INT NOT NULL UNIQUE,
  `floor` VARCHAR(50) NOT NULL,
  `section` VARCHAR(50) NOT NULL,
  `shelf_number` VARCHAR(50) NOT NULL,
  `row_number` VARCHAR(50) NOT NULL,
  FOREIGN KEY (`book_id`) REFERENCES `book`(`book_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4. User Table
CREATE TABLE IF NOT EXISTS `user` (
  `user_id` INT AUTO_INCREMENT PRIMARY KEY,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('Admin', 'User') NOT NULL DEFAULT 'User',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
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

-- Seed Default Accounts
-- Default Admin: admin@library.com / Password: Admin123
-- Default User: user@library.com / Password: User123
INSERT INTO `user` (`first_name`, `last_name`, `email`, `password`, `role`) VALUES 
('LMS', 'Admin', 'admin@library.com', '$2y$10$U3534M3gq/92R227xV022uJc19N.jW29gY/n/Uf7K9sZ/t4q.Y3t.', 'Admin'),
('John', 'Doe', 'user@library.com', '$2y$10$tZ2cOqNeq/R7e41Wb816a.t32jYVpP92i6e8P7f8v.o8z1t.K6w.y', 'User')
ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);
