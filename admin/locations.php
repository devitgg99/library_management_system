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

// Handle Location Creation or Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $floor = trim($_POST['floor']);
    $section = trim($_POST['section']);
    $shelf_number = trim($_POST['shelf_number']);
    $row_number = trim($_POST['row_number']);
    
    if (empty($floor) || empty($section) || empty($shelf_number) || empty($row_number)) {
        $error_message = 'All location fields are required.';
    } elseif (strlen($floor) > 20) {
        $error_message = 'Floor name must not exceed 20 characters.';
    } elseif (strlen($section) > 50) {
        $error_message = 'Section name must not exceed 50 characters.';
    } elseif (strlen($shelf_number) > 20) {
        $error_message = 'Shelf number must not exceed 20 characters.';
    } elseif (strlen($row_number) > 20) {
        $error_message = 'Row number must not exceed 20 characters.';
    } else {
        if ($action === 'add') {
            try {
                $stmt = $db->prepare("INSERT INTO location (floor, section, shelf_number, row_number) VALUES (?, ?, ?, ?)");
                $stmt->execute([$floor, $section, $shelf_number, $row_number]);
                $success_message = 'Location created successfully!';
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) { // Unique constraint violation
                    $error_message = 'This location coordinate combination already exists.';
                } else {
                    $error_message = 'Database error: ' . $e->getMessage();
                }
            }
        } elseif ($action === 'edit') {
            $location_id = intval($_POST['location_id']);
            try {
                $stmt = $db->prepare("UPDATE location SET floor = ?, section = ?, shelf_number = ?, row_number = ? WHERE location_id = ?");
                $stmt->execute([$floor, $section, $shelf_number, $row_number, $location_id]);
                $success_message = 'Location updated successfully!';
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) { // Unique constraint violation
                    $error_message = 'This location coordinate combination already exists.';
                } else {
                    $error_message = 'Database error: ' . $e->getMessage();
                }
            }
        }
    }
}

// Handle Location Deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    
    try {
        $stmt = $db->prepare("DELETE FROM location WHERE location_id = ?");
        $stmt->execute([$delete_id]);
        $success_message = 'Location deleted successfully!';
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { // Foreign key constraint violation
            $error_message = 'Cannot delete this location because there are books currently assigned to it. Please reassign those books first.';
        } else {
            $error_message = 'Database error: ' . $e->getMessage();
        }
    }
}

// Fetch Location for Editing if applicable
$edit_loc = null;
if (isset($_GET['edit']) && !empty($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    try {
        $stmt = $db->prepare("SELECT * FROM location WHERE location_id = ?");
        $stmt->execute([$edit_id]);
        $edit_loc = $stmt->fetch();
    } catch (PDOException $e) {
        $error_message = 'Database error: ' . $e->getMessage();
    }
}

// Fetch all locations with counts of books in them
try {
    $stmt = $db->query("SELECT l.*, COUNT(b.book_id) as book_count 
                        FROM location l 
                        LEFT JOIN book b ON l.location_id = b.location_id 
                        GROUP BY l.location_id 
                        ORDER BY l.floor ASC, l.section ASC, l.shelf_number ASC, l.row_number ASC");
    $locations = $stmt->fetchAll();
} catch (PDOException $e) {
    $locations = [];
    $error_message = 'Error fetching locations: ' . $e->getMessage();
}

include_once '../includes/header.php';
?>

<div style="margin-bottom: 2.5rem;">
    <h2 style="font-size: 2.2rem; font-weight: 700;">Manage Locations</h2>
    <p style="color: var(--text-secondary); margin-top: 0.25rem;">Create, update, and manage shelf locations/coordinates for library inventories</p>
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
    <!-- Left Column: Add/Edit Location Form -->
    <div>
        <form action="locations.php" method="POST" style="background: var(--bg-dark-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 2rem; backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);">
            <input type="hidden" name="action" value="<?php echo $edit_loc ? 'edit' : 'add'; ?>">
            <?php if ($edit_loc): ?>
                <input type="hidden" name="location_id" value="<?php echo $edit_loc['location_id']; ?>">
            <?php endif; ?>
            
            <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--primary); margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                <i class="fa-solid <?php echo $edit_loc ? 'fa-pen-to-square' : 'fa-plus'; ?>"></i> 
                <?php echo $edit_loc ? 'Edit Location' : 'New Location'; ?>
            </h3>
            
            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label" for="floor">Floor *</label>
                <input type="text" id="floor" name="floor" class="form-control" placeholder="e.g. 1st Floor" required maxlength="20" value="<?php echo $edit_loc ? htmlspecialchars($edit_loc['floor']) : ''; ?>">
            </div>
            
            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label" for="section">Section *</label>
                <input type="text" id="section" name="section" class="form-control" placeholder="e.g. Technology" required maxlength="50" value="<?php echo $edit_loc ? htmlspecialchars($edit_loc['section']) : ''; ?>">
            </div>
            
            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label" for="shelf_number">Shelf Number *</label>
                <input type="text" id="shelf_number" name="shelf_number" class="form-control" placeholder="e.g. Shelf B4" required maxlength="20" value="<?php echo $edit_loc ? htmlspecialchars($edit_loc['shelf_number']) : ''; ?>">
            </div>
            
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label class="form-label" for="row_number">Row Number *</label>
                <input type="text" id="row_number" name="row_number" class="form-control" placeholder="e.g. Row 2" required maxlength="20" value="<?php echo $edit_loc ? htmlspecialchars($edit_loc['row_number']) : ''; ?>">
            </div>
            
            <div style="display: flex; gap: 0.75rem;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">
                    <i class="fa-solid fa-floppy-disk"></i> <?php echo $edit_loc ? 'Update' : 'Save Location'; ?>
                </button>
                <?php if ($edit_loc): ?>
                    <a href="locations.php" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <!-- Right Column: Locations List -->
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Floor</th>
                    <th>Section</th>
                    <th>Shelf</th>
                    <th>Row</th>
                    <th>Books Mapped</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($locations)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--text-secondary); padding: 3rem;">
                            No physical locations registered yet.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($locations as $loc): ?>
                        <tr <?php echo ($edit_loc && $edit_loc['location_id'] == $loc['location_id']) ? 'style="background: rgba(var(--primary-rgb), 0.05);"' : ''; ?>>
                            <td><?php echo htmlspecialchars($loc['floor']); ?></td>
                            <td><strong style="color: var(--text-primary);"><?php echo htmlspecialchars($loc['section']); ?></strong></td>
                            <td><?php echo htmlspecialchars($loc['shelf_number']); ?></td>
                            <td><?php echo htmlspecialchars($loc['row_number']); ?></td>
                            <td>
                                <span class="qty-pill <?php echo $loc['book_count'] == 0 ? 'out-of-stock' : ''; ?>" style="font-size: 0.8rem;">
                                    <?php echo $loc['book_count']; ?> book(s)
                                </span>
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <a href="locations.php?edit=<?php echo $loc['location_id']; ?>" class="btn btn-secondary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;" title="Edit Location">
                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                </a>
                                <a href="locations.php?delete=<?php echo $loc['location_id']; ?>" class="btn btn-danger" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;" title="Delete Location" onclick="return confirm('Are you sure you want to delete this location?');">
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
