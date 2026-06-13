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

$error_message = '';
$success_message = '';

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'deleted') {
        $success_message = 'Book deleted successfully!';
    } elseif ($_GET['msg'] === 'added') {
        $success_message = 'Book added successfully!';
    } elseif ($_GET['msg'] === 'updated') {
        $success_message = 'Book updated successfully!';
    }
}

// Fetch stats
try {
    $total_books = $db->query("SELECT COUNT(*) FROM book")->fetchColumn();
    $total_categories = $db->query("SELECT COUNT(*) FROM category")->fetchColumn();
    $total_stock = $db->query("SELECT SUM(quantity) FROM book")->fetchColumn() ?: 0;
    $total_users = $db->query("SELECT COUNT(*) FROM user WHERE role = 'User'")->fetchColumn();
} catch (PDOException $e) {
    $total_books = $total_categories = $total_stock = $total_users = 0;
}

// Fetch all books with category and location details
try {
    $stmt = $db->query("SELECT b.*, c.category_name, bl.floor, bl.section, bl.shelf_number, bl.row_number 
                        FROM book b 
                        JOIN category c ON b.category_id = c.category_id 
                        LEFT JOIN book_location bl ON b.book_id = bl.book_id 
                        ORDER BY b.created_at DESC");
    $books = $stmt->fetchAll();
} catch (PDOException $e) {
    $books = [];
    $error_message = 'Error fetching books: ' . $e->getMessage();
}

include_once '../includes/header.php';
?>

<div class="admin-header-row">
    <div>
        <h2 style="font-size: 2.2rem; font-weight: 700;">Admin Dashboard</h2>
        <p style="color: var(--text-secondary); margin-top: 0.25rem;">Manage book inventories, categories, and coordinates mapping</p>
    </div>
    <a href="add-book.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add New Book</a>
</div>

<?php if (!empty($success_message)): ?>
    <div class="alert alert-success">
        <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success_message); ?>
    </div>
<?php endif; ?>

<?php if (!empty($error_message)): ?>
    <div class="alert alert-danger">
        <i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error_message); ?>
    </div>
<?php endif; ?>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div>
            <span class="stat-title">Unique Titles</span>
            <div class="stat-value"><?php echo $total_books; ?></div>
        </div>
        <i class="fa-solid fa-book stat-icon"></i>
    </div>
    
    <div class="stat-card">
        <div>
            <span class="stat-title">Total Volumes</span>
            <div class="stat-value"><?php echo $total_stock; ?></div>
        </div>
        <i class="fa-solid fa-layer-group stat-icon"></i>
    </div>
    
    <div class="stat-card">
        <div>
            <span class="stat-title">Categories</span>
            <div class="stat-value"><?php echo $total_categories; ?></div>
        </div>
        <i class="fa-solid fa-tags stat-icon"></i>
    </div>
    
    <div class="stat-card">
        <div>
            <span class="stat-title">Registered Users</span>
            <div class="stat-value"><?php echo $total_users; ?></div>
        </div>
        <i class="fa-solid fa-users stat-icon"></i>
    </div>
</div>

<!-- Books List Table -->
<div style="margin-bottom: 1.5rem;">
    <h3 style="font-size: 1.4rem; font-weight: 700; margin-bottom: 0.5rem;">Library Inventory</h3>
    <p style="color: var(--text-secondary); font-size: 0.95rem;">Full listing of catalog books, S3 URLs, and physical location mapping</p>
</div>

<div class="table-responsive">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Cover</th>
                <th>Title / Author</th>
                <th>Category</th>
                <th>Published</th>
                <th>Qty</th>
                <th>Location / Coordinates</th>
                <th style="text-align: center;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($books)): ?>
                <tr>
                    <td colspan="7" style="text-align: center; color: var(--text-secondary); padding: 3rem;">
                        No books in inventory. Click "Add New Book" to begin.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($books as $book): ?>
                    <tr>
                        <td>
                            <?php if (!empty($book['book_image_url'])): ?>
                                <img src="<?php echo htmlspecialchars($book['book_image_url']); ?>" alt="Cover" class="table-thumb" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <?php endif; ?>
                            <div class="table-thumb-placeholder" style="<?php echo empty($book['book_image_url']) ? 'display: flex;' : 'display: none;'; ?>">
                                <?php echo htmlspecialchars(substr($book['title'], 0, 3)); ?>
                            </div>
                        </td>
                        <td>
                            <strong style="color: var(--text-primary); font-size: 1rem;"><?php echo htmlspecialchars($book['title']); ?></strong>
                            <div style="color: var(--text-secondary); font-size: 0.85rem; margin-top: 0.2rem;">by <?php echo htmlspecialchars($book['author']); ?></div>
                        </td>
                        <td>
                            <span class="book-category" style="font-size: 0.75rem; background: rgba(99,102,241,0.1); padding: 0.25rem 0.6rem; border-radius: 4px; border: 1px solid rgba(99,102,241,0.2);">
                                <?php echo htmlspecialchars($book['category_name']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($book['published_year']); ?></td>
                        <td>
                            <span class="qty-pill <?php echo $book['quantity'] <= 0 ? 'out-of-stock' : ''; ?>" style="font-size: 0.8rem;">
                                <?php echo $book['quantity']; ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($book['floor'])): ?>
                                <div style="font-size: 0.9rem; font-weight: 500;">
                                    <i class="fa-solid fa-location-dot" style="color: var(--primary); margin-right: 0.3rem;"></i>
                                    <?php echo htmlspecialchars($book['floor']); ?>, <?php echo htmlspecialchars($book['section']); ?>
                                </div>
                                <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 0.15rem;">
                                    <?php echo htmlspecialchars($book['shelf_number']); ?>, <?php echo htmlspecialchars($book['row_number']); ?>
                                </div>
                            <?php else: ?>
                                <span style="color: var(--text-secondary); font-style: italic;">No Location Mapped</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 0.5rem; justify-content: center;">
                                <a href="edit-book.php?id=<?php echo $book['book_id']; ?>" class="btn btn-secondary" style="padding: 0.5rem 0.85rem; font-size: 0.85rem;" title="Edit book and location">
                                    <i class="fa-solid fa-pencil"></i> Edit
                                </a>
                                <a href="delete-book.php?id=<?php echo $book['book_id']; ?>" class="btn btn-danger" style="padding: 0.5rem 0.85rem; font-size: 0.85rem;" title="Delete Book" onclick="return confirm('Are you sure you want to delete this book? This will also delete its shelf location mappings.');">
                                    <i class="fa-solid fa-trash"></i> Delete
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
include_once '../includes/footer.php';
?>
