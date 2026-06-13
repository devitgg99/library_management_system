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

// Handle Category Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $category_name = trim($_POST['category_name']);
    
    if (empty($category_name)) {
        $error_message = 'Category name cannot be empty.';
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO category (category_name) VALUES (?)");
            $stmt->execute([$category_name]);
            $success_message = 'Category "' . htmlspecialchars($category_name) . '" created successfully!';
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate entry
                $error_message = 'A category with this name already exists.';
            } else {
                $error_message = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Handle Category Deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    
    try {
        $stmt = $db->prepare("DELETE FROM category WHERE category_id = ?");
        $stmt->execute([$delete_id]);
        $success_message = 'Category deleted successfully!';
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { // Foreign key constraint violation
            $error_message = 'Cannot delete this category because there are books currently assigned to it. Please delete or reassign those books first.';
        } else {
            $error_message = 'Database error: ' . $e->getMessage();
        }
    }
}

// Fetch all categories with counts of books in them
try {
    $stmt = $db->query("SELECT c.*, COUNT(b.book_id) as book_count 
                        FROM category c 
                        LEFT JOIN book b ON c.category_id = b.category_id 
                        GROUP BY c.category_id 
                        ORDER BY c.category_name ASC");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
    $error_message = 'Error fetching categories: ' . $e->getMessage();
}

include_once '../includes/header.php';
?>

<div style="margin-bottom: 2.5rem;">
    <h2 style="font-size: 2.2rem; font-weight: 700;">Manage Categories</h2>
    <p style="color: var(--text-secondary); margin-top: 0.25rem;">Create and organize catalog categories for books listing</p>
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

<div class="category-manager-grid">
    <!-- Left Column: Add Category Form -->
    <div>
        <form action="categories.php" method="POST" style="background: var(--bg-dark-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 2rem; backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);">
            <input type="hidden" name="action" value="add">
            <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--primary); margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                <i class="fa-solid fa-plus"></i> New Category
            </h3>
            
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label class="form-label" for="category_name">Category Name</label>
                <input type="text" id="category_name" name="category_name" class="form-control" placeholder="e.g. Psychology" required>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">
                <i class="fa-solid fa-floppy-disk"></i> Save Category
            </button>
        </form>
    </div>
    
    <!-- Right Column: Categories List -->
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Category Name</th>
                    <th>Books Assigned</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: var(--text-secondary); padding: 3rem;">
                            No categories registered yet.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><?php echo $cat['category_id']; ?></td>
                            <td><strong style="color: var(--text-primary);"><?php echo htmlspecialchars($cat['category_name']); ?></strong></td>
                            <td>
                                <span class="qty-pill <?php echo $cat['book_count'] == 0 ? 'out-of-stock' : ''; ?>" style="font-size: 0.8rem;">
                                    <?php echo $cat['book_count']; ?> book(s)
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <a href="categories.php?delete=<?php echo $cat['category_id']; ?>" class="btn btn-danger" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;" title="Delete Category" onclick="return confirm('Are you sure you want to delete this category?');">
                                    <i class="fa-solid fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
include_once '../includes/footer.php';
?>
