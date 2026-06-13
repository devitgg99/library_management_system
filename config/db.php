<?php
// Database Configuration
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'library_db');

// Establish Connection
try {
    // Connect to MySQL server first (without database to ensure it exists)
    $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    // Connect to the specific database
    $db = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Auto-create tables if they do not exist
    create_tables_if_not_exist($db);

} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// Function to automatically create tables
function create_tables_if_not_exist($db) {
    // 1. Category Table
    $db->exec("CREATE TABLE IF NOT EXISTS `category` (
        `category_id` INT AUTO_INCREMENT PRIMARY KEY,
        `category_name` VARCHAR(100) NOT NULL UNIQUE
    ) ENGINE=InnoDB;");

    // 2. Book Table
    $db->exec("CREATE TABLE IF NOT EXISTS `book` (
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
    ) ENGINE=InnoDB;");

    // 3. Book_Location Table
    $db->exec("CREATE TABLE IF NOT EXISTS `book_location` (
        `location_id` INT AUTO_INCREMENT PRIMARY KEY,
        `book_id` INT NOT NULL UNIQUE,
        `floor` VARCHAR(50) NOT NULL,
        `section` VARCHAR(50) NOT NULL,
        `shelf_number` VARCHAR(50) NOT NULL,
        `row_number` VARCHAR(50) NOT NULL,
        FOREIGN KEY (`book_id`) REFERENCES `book`(`book_id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB;");

    // 4. User Table
    $db->exec("CREATE TABLE IF NOT EXISTS `user` (
        `user_id` INT AUTO_INCREMENT PRIMARY KEY,
        `first_name` VARCHAR(100) NOT NULL,
        `last_name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(150) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `role` ENUM('Admin', 'User') NOT NULL DEFAULT 'User',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");

    // Seed default categories if empty
    $stmt = $db->query("SELECT COUNT(*) FROM `category`");
    if ($stmt->fetchColumn() == 0) {
        $categories = ['Fiction', 'Science', 'History', 'Technology', 'Biography', 'Philosophy', 'Art'];
        $insert = $db->prepare("INSERT INTO `category` (`category_name`) VALUES (?)");
        foreach ($categories as $cat) {
            $insert->execute([$cat]);
        }
    }

    // Seed default admin and user if empty
    $stmt = $db->query("SELECT COUNT(*) FROM `user`");
    if ($stmt->fetchColumn() == 0) {
        $admin_password = password_hash('Admin123', PASSWORD_DEFAULT);
        $user_password = password_hash('User123', PASSWORD_DEFAULT);
        
        $insertUser = $db->prepare("INSERT INTO `user` (`first_name`, `last_name`, `email`, `password`, `role`) VALUES (?, ?, ?, ?, ?)");
        $insertUser->execute(['LMS', 'Admin', 'admin@library.com', $admin_password, 'Admin']);
        $insertUser->execute(['John', 'Doe', 'user@library.com', $user_password, 'User']);
        
        // Seed default books linked to the newly created categories
        $db->exec("SET FOREIGN_KEY_CHECKS = 0;");
        // Get category IDs
        $cats = $db->query("SELECT category_id, category_name FROM category")->fetchAll();
        $catMap = [];
        foreach ($cats as $c) {
            $catMap[$c['category_name']] = $c['category_id'];
        }
        
        // Insert sample books
        $insertBook = $db->prepare("INSERT INTO book (category_id, author, title, quantity, published_year, description, book_image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        // Book 1
        $insertBook->execute([
            $catMap['Technology'], 
            'Martin Fowler', 
            'Refactoring', 
            5, 
            2018, 
            'Refactoring is a controlled technique for improving the design of an existing body of code, and its principles are described in detail here.',
            null
        ]);
        $book1_id = $db->lastInsertId();
        
        // Book 2
        $insertBook->execute([
            $catMap['Fiction'], 
            'George Orwell', 
            '1984', 
            12, 
            1949, 
            'A dystopian social science fiction novel and cautionary tale about the dangers of totalitarianism.',
            null
        ]);
        $book2_id = $db->lastInsertId();

        // Book 3
        $insertBook->execute([
            $catMap['Science'], 
            'Carl Sagan', 
            'Cosmos', 
            7, 
            1980, 
            'An elegant and brilliant scientific journey exploring the universe, cosmic evolution, and the human search for understanding.',
            null
        ]);
        $book3_id = $db->lastInsertId();

        // Book Locations
        $insertLoc = $db->prepare("INSERT INTO book_location (book_id, floor, section, shelf_number, row_number) VALUES (?, ?, ?, ?, ?)");
        $insertLoc->execute([$book1_id, '2nd Floor', 'Tech Section', 'Shelf B4', 'Row 2']);
        $insertLoc->execute([$book2_id, '1st Floor', 'General Fiction', 'Shelf A1', 'Row 5']);
        $insertLoc->execute([$book3_id, '3rd Floor', 'Science Section', 'Shelf C3', 'Row 1']);
        
        $db->exec("SET FOREIGN_KEY_CHECKS = 1;");
    }
}
?>
