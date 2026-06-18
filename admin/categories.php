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

// Handle Category Creation or Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $category_name = trim($_POST['category_name']);
    
    if (empty($category_name)) {
        $error_message = 'Category name cannot be empty.';
    } elseif (strlen($category_name) > 100) {
        $error_message = 'Category name must not exceed 100 characters.';
    } else {
        if ($action === 'add') {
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
        } elseif ($action === 'edit') {
            $category_id = intval($_POST['category_id']);
            try {
                $stmt = $db->prepare("UPDATE category SET category_name = ? WHERE category_id = ?");
                $stmt->execute([$category_name, $category_id]);
                $success_message = 'Category updated successfully!';
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) { // Duplicate entry
                    $error_message = 'A category with this name already exists.';
                } else {
                    $error_message = 'Database error: ' . $e->getMessage();
                }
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

// Fetch Category for Editing if applicable
$edit_cat = null;
if (isset($_GET['edit']) && !empty($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    try {
        $stmt = $db->prepare("SELECT * FROM category WHERE category_id = ?");
        $stmt->execute([$edit_id]);
        $edit_cat = $stmt->fetch();
    } catch (PDOException $e) {
        $error_message = 'Database error: ' . $e->getMessage();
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
    <!-- Left Column: Add/Edit Category Form -->
    <div>
        <form action="categories.php" method="POST" style="background: var(--bg-dark-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 2rem; backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);">
            <input type="hidden" name="action" value="<?php echo $edit_cat ? 'edit' : 'add'; ?>">
            <?php if ($edit_cat): ?>
                <input type="hidden" name="category_id" value="<?php echo $edit_cat['category_id']; ?>">
            <?php endif; ?>
            
            <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--primary); margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                <i class="fa-solid <?php echo $edit_cat ? 'fa-pen-to-square' : 'fa-plus'; ?>"></i> 
                <?php echo $edit_cat ? 'Edit Category' : 'New Category'; ?>
            </h3>
            
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label class="form-label" for="category_name">Category Name *</label>
                <input type="text" id="category_name" name="category_name" class="form-control" placeholder="e.g. Psychology" required maxlength="100" value="<?php echo $edit_cat ? htmlspecialchars($edit_cat['category_name']) : ''; ?>">
            </div>
            
            <div style="display: flex; gap: 0.75rem;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">
                    <i class="fa-solid fa-floppy-disk"></i> <?php echo $edit_cat ? 'Update' : 'Save Category'; ?>
                </button>
                <?php if ($edit_cat): ?>
                    <a href="categories.php" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </div>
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
                        <tr <?php echo ($edit_cat && $edit_cat['category_id'] == $cat['category_id']) ? 'style="background: rgba(var(--primary-rgb), 0.05);"' : ''; ?>>
                            <td><?php echo $cat['category_id']; ?></td>
                            <td><strong style="color: var(--text-primary);"><?php echo htmlspecialchars($cat['category_name']); ?></strong></td>
                            <td>
                                <span class="qty-pill <?php echo $cat['book_count'] == 0 ? 'out-of-stock' : ''; ?>" style="font-size: 0.8rem;">
                                    <?php echo $cat['book_count']; ?> book(s)
                                </span>
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <a href="categories.php?edit=<?php echo $cat['category_id']; ?>" class="btn btn-secondary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;" title="Edit Category">
                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                </a>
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
