<?php
require_once 'config/db.php';

header('Content-Type: application/json');

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['error' => 'No book ID provided.']);
    exit;
}

$book_id = intval($_GET['id']);

try {
    $stmt = $db->prepare("SELECT b.*, c.category_name, bl.floor, bl.section, bl.shelf_number, bl.row_number 
                          FROM book b 
                          JOIN category c ON b.category_id = c.category_id 
                          LEFT JOIN book_location bl ON b.book_id = bl.book_id 
                          WHERE b.book_id = ?");
    $stmt->execute([$book_id]);
    $book = $stmt->fetch();
    
    if (!$book) {
        echo json_encode(['error' => 'Book not found.']);
        exit;
    }
    
    echo json_encode($book);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database query failed: ' . $e->getMessage()]);
}
?>
