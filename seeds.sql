-- Seed Script for Mock Data (Library Management System)
-- Run this in phpMyAdmin SQL tab or import it to populate mock data.

USE `library_db`;

-- Turn off foreign key constraints temporarily
SET FOREIGN_KEY_CHECKS = 0;

-- Clear existing locations and books to populate cleanly
DELETE FROM `book`;
DELETE FROM `location`;

-- Insert Organized Physical Locations
INSERT INTO `location` (`location_id`, `floor`, `section`, `shelf_number`, `row_number`) VALUES
(1, '1st Floor', 'General Fiction', 'Shelf A1', 'Row 1'),
(2, '1st Floor', 'Biographies & History', 'Shelf B3', 'Row 2'),
(3, '2nd Floor', 'Tech Section', 'Shelf C2', 'Row 3'),
(4, '2nd Floor', 'Science & Astronomy', 'Shelf D1', 'Row 4'),
(5, '3rd Floor', 'Philosophy & Arts', 'Shelf E4', 'Row 1');

-- Insert Real-World Books
INSERT INTO `book` (`category_id`, `location_id`, `author`, `title`, `published_year`, `description`, `book_image_url`) VALUES
(
  (SELECT `category_id` FROM `category` WHERE `category_name` = 'Technology' LIMIT 1),
  3,
  'Robert C. Martin',
  'Clean Code',
  2008,
  'A handbook of agile software craftsmanship. Clean Code is divided into three parts: description of code design, case studies of cleaning up code, and list of heuristics.',
  'uploads/clean_code.jpg'
),
(
  (SELECT `category_id` FROM `category` WHERE `category_name` = 'Science' LIMIT 1),
  4,
  'Stephen Hawking',
  'A Brief History of Time',
  1988,
  'A landmark volume in science writing by one of the great minds of our time, exploring the origins of the universe, black holes, and the nature of time.',
  'uploads/brief_history.jpg'
),
(
  (SELECT `category_id` FROM `category` WHERE `category_name` = 'History' LIMIT 1),
  2,
  'Yuval Noah Harari',
  'Sapiens: A Brief History of Humankind',
  2011,
  'Explores the history of Earth and humankind from the Stone Age to the modern era, charting the cognitive, agricultural, and scientific revolutions.',
  'uploads/sapiens.jpg'
),
(
  (SELECT `category_id` FROM `category` WHERE `category_name` = 'Fiction' LIMIT 1),
  1,
  'F. Scott Fitzgerald',
  'The Great Gatsby',
  1925,
  'A classic portrait of the Jazz Age in all its decadence and excess, exploring themes of wealth, love, and the disillusionment of the American Dream.',
  'uploads/great_gatsby.jpg'
),
(
  (SELECT `category_id` FROM `category` WHERE `category_name` = 'Biography' LIMIT 1),
  2,
  'Walter Isaacson',
  'Steve Jobs',
  2011,
  'The exclusive biography of the creative entrepreneur whose passion for perfection and ferocious drive revolutionized six industries.',
  'uploads/steve_jobs.jpg'
),
(
  (SELECT `category_id` FROM `category` WHERE `category_name` = 'Philosophy' LIMIT 1),
  5,
  'Marcus Aurelius',
  'Meditations',
  180,
  'Stoic philosophical reflections and personal journals by the Roman Emperor on life, duty, morality, self-discipline, and resilience.',
  'uploads/meditations.jpg'
);

-- Restore foreign key checks
SET FOREIGN_KEY_CHECKS = 1;
