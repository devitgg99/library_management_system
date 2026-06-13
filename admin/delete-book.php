<?php
require_once '../config/db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Admin authorization check
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header('Location: ../login.php');
    exit;
}

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $book_id = intval($_GET['id']);
    
    try {
        // Prepare delete query. Foreign keys will handle CASCADE for book_location automatically.
        $stmt = $db->prepare("DELETE FROM book WHERE book_id = ?");
        $stmt->execute([$book_id]);
        
        header('Location: dashboard.php?msg=deleted');
        exit;
    } catch (PDOException $e) {
        die("Error deleting book: " . $e->getMessage());
    }
} else {
    header('Location: dashboard.php');
    exit;
}
?>
