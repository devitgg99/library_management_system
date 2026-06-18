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

    // Auto-migrate: Check if tables need to be rebuilt (e.g. location relation, quantity column removal, role_id presence, column limits)
    try {
        $tableExists = $db->query("SHOW TABLES LIKE 'user'")->fetch();
        $roleTableExists = $db->query("SHOW TABLES LIKE 'role'")->fetch();
        $locationTableExists = $db->query("SHOW TABLES LIKE 'location'")->fetch();
        $bookTableExists = $db->query("SHOW TABLES LIKE 'book'")->fetch();
        $hasLocationId = false;
        if ($bookTableExists) {
            $hasLocationId = $db->query("SHOW COLUMNS FROM `book` LIKE 'location_id'")->fetch();
        }
        
        $needsRebuild = false;
        if ($tableExists && $bookTableExists && $locationTableExists) {
            // Check character limits of updated fields to trigger rebuild if needed
            $emailLimit = $db->query("SELECT CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user' AND COLUMN_NAME = 'email'")->fetchColumn();
            $authorLimit = $db->query("SELECT CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'book' AND COLUMN_NAME = 'author'")->fetchColumn();
            $floorLimit = $db->query("SELECT CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'location' AND COLUMN_NAME = 'floor'")->fetchColumn();
            $descType = $db->query("SELECT DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'book' AND COLUMN_NAME = 'description'")->fetchColumn();

            if ($emailLimit != 200 || $authorLimit != 100 || $floorLimit != 20 || strtolower($descType) !== 'varchar') {
                $needsRebuild = true;
            }
        }

        if ($tableExists) {
            if (!$locationTableExists || !$hasLocationId || !$roleTableExists || $needsRebuild) {
                // Drop old tables so they can be rebuilt cleanly with new structures
                $db->exec("SET FOREIGN_KEY_CHECKS = 0;");
                $db->exec("DROP TABLE IF EXISTS `book_location`, `location`, `book`, `category`, `user`, `role`;");
                $db->exec("SET FOREIGN_KEY_CHECKS = 1;");
            }
        }
    } catch (PDOException $e) {
        // Table does not exist yet; creation will occur in the next step
    }

    // Auto-create tables if they do not exist
    create_tables_if_not_exist($db);

} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// Function to automatically create tables
function create_tables_if_not_exist($db)
{
    // 1. Category Table
    $db->exec("CREATE TABLE IF NOT EXISTS `category` (
        `category_id` INT AUTO_INCREMENT PRIMARY KEY,
        `category_name` VARCHAR(100) NOT NULL UNIQUE
    ) ENGINE=InnoDB;");

    // 2. Location Table
    $db->exec("CREATE TABLE IF NOT EXISTS `location` (
        `location_id` INT AUTO_INCREMENT PRIMARY KEY,
        `floor` VARCHAR(20) NOT NULL,
        `section` VARCHAR(50) NOT NULL,
        `shelf_number` VARCHAR(20) NOT NULL,
        `row_number` VARCHAR(20) NOT NULL,
        UNIQUE KEY `unique_loc` (`floor`, `section`, `shelf_number`, `row_number`)
    ) ENGINE=InnoDB;");

    // 3. Book Table
    $db->exec("CREATE TABLE IF NOT EXISTS `book` (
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
    ) ENGINE=InnoDB;");

    // 4. Role Table
    $db->exec("CREATE TABLE IF NOT EXISTS `role` (
        `role_id` INT AUTO_INCREMENT PRIMARY KEY,
        `role_name` VARCHAR(50) NOT NULL UNIQUE
    ) ENGINE=InnoDB;");

    // 5. User Table
    $db->exec("CREATE TABLE IF NOT EXISTS `user` (
        `user_id` INT AUTO_INCREMENT PRIMARY KEY,
        `first_name` VARCHAR(100) NOT NULL,
        `last_name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(200) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `role_id` INT NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`role_id`) REFERENCES `role`(`role_id`) ON DELETE RESTRICT ON UPDATE CASCADE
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

    // Seed default roles if empty
    $stmt = $db->query("SELECT COUNT(*) FROM `role`");
    if ($stmt->fetchColumn() == 0) {
        $db->exec("INSERT INTO `role` (`role_id`, `role_name`) VALUES (1, 'Admin'), (2, 'User')");
    }

    // Seed default admin and user if empty
    $stmt = $db->query("SELECT COUNT(*) FROM `user`");
    if ($stmt->fetchColumn() == 0) {
        $admin_password = password_hash('Admin123', PASSWORD_DEFAULT);
        $user_password = password_hash('User123', PASSWORD_DEFAULT);

        $insertUser = $db->prepare("INSERT INTO `user` (`first_name`, `last_name`, `email`, `password`, `role_id`) VALUES (?, ?, ?, ?, ?)");
        $insertUser->execute(['LMS', 'Admin', 'admin@library.com', $admin_password, 1]);
        $insertUser->execute(['John', 'Doe', 'user@library.com', $user_password, 2]);

        // Seed default books linked to the newly created categories
        $db->exec("SET FOREIGN_KEY_CHECKS = 0;");
        // Get category IDs
        $cats = $db->query("SELECT category_id, category_name FROM category")->fetchAll();
        $catMap = [];
        foreach ($cats as $c) {
            $catMap[$c['category_name']] = $c['category_id'];
        }

        // Insert sample locations
        $insertLoc = $db->prepare("INSERT INTO location (floor, section, shelf_number, row_number) VALUES (?, ?, ?, ?)");
        $insertLoc->execute(['2nd Floor', 'Tech Section', 'Shelf B4', 'Row 2']);
        $loc1_id = $db->lastInsertId();
        $insertLoc->execute(['1st Floor', 'General Fiction', 'Shelf A1', 'Row 5']);
        $loc2_id = $db->lastInsertId();
        $insertLoc->execute(['3rd Floor', 'Science Section', 'Shelf C3', 'Row 1']);
        $loc3_id = $db->lastInsertId();

        // Insert sample books
        $insertBook = $db->prepare("INSERT INTO book (category_id, location_id, author, title, published_year, description, book_image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");

        // Book 1
        $insertBook->execute([
            $catMap['Technology'],
            $loc1_id,
            'Martin Fowler',
            'Refactoring',
            2018,
            'Refactoring is a controlled technique for improving the design of an existing body of code, and its principles are described in detail here.',
            null
        ]);

        // Book 2
        $insertBook->execute([
            $catMap['Fiction'],
            $loc2_id,
            'George Orwell',
            '1984',
            1949,
            'A dystopian social science fiction novel and cautionary tale about the dangers of totalitarianism.',
            null
        ]);

        // Book 3
        $insertBook->execute([
            $catMap['Science'],
            $loc3_id,
            'Carl Sagan',
            'Cosmos',
            1980,
            'An elegant and brilliant scientific journey exploring the universe, cosmic evolution, and the human search for understanding.',
            null
        ]);

        $db->exec("SET FOREIGN_KEY_CHECKS = 1;");
    }
}
?>