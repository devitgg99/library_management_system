<?php
require_once '../config/db.php';
require_once '../config/upload.php';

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

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: dashboard.php');
    exit;
}

$book_id = intval($_GET['id']);

// Fetch book and location details
try {
    $stmt = $db->prepare("SELECT b.*, l.floor, l.section, l.shelf_number, l.row_number 
                          FROM book b 
                          LEFT JOIN location l ON b.location_id = l.location_id 
                          WHERE b.book_id = ?");
    $stmt->execute([$book_id]);
    $book = $stmt->fetch();
    
    if (!$book) {
        header('Location: dashboard.php');
        exit;
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Fetch categories for dropdown
try {
    $catStmt = $db->query("SELECT * FROM category ORDER BY category_name ASC");
    $categories = $catStmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Fetch all coordinates/locations
try {
    $locStmt = $db->query("SELECT * FROM location ORDER BY floor ASC, section ASC, shelf_number ASC, row_number ASC");
    $locations = $locStmt->fetchAll();
} catch (PDOException $e) {
    $locations = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect Form inputs
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $published_year = intval($_POST['published_year']);
    $category_id = intval($_POST['category_id']);
    $description = trim($_POST['description']);
    
    $location_id = isset($_POST['location_id']) ? intval($_POST['location_id']) : 0;
    
    // Validations
    if (empty($title) || empty($author) || empty($published_year) || empty($category_id) || empty($location_id) || empty($description)) {
        $error_message = 'Please fill in all required fields (Book Details, Description, and Location mapping are mandatory).';
    } elseif (strlen($title) > 200) {
        $error_message = 'Book title must not exceed 200 characters.';
    } elseif (strlen($author) > 100) {
        $error_message = 'Author name must not exceed 100 characters.';
    } elseif (strlen($description) > 500) {
        $error_message = 'Description must not exceed 500 characters.';
    } else {
        $book_image_url = $book['book_image_url']; // Retain existing URL by default
        
        // Handle File Upload if a new file is uploaded
        if (isset($_FILES['book_image']) && $_FILES['book_image']['error'] === UPLOAD_ERR_OK) {
            $upload_result = handle_image_upload($_FILES['book_image']);
            if ($upload_result['success']) {
                $book_image_url = $upload_result['url'];
            } else {
                $error_message = 'Image upload failed: ' . $upload_result['error'];
            }
        }
        
        // If no image upload errors occurred, proceed to DB
        if (empty($error_message)) {
            try {
                // Start PDO Transaction
                $db->beginTransaction();
                
                // 1. Update Book Table
                $stmt = $db->prepare("UPDATE book SET category_id = ?, location_id = ?, author = ?, title = ?, published_year = ?, description = ?, book_image_url = ? 
                                      WHERE book_id = ?");
                $stmt->execute([$category_id, $location_id, $author, $title, $published_year, $description ?: null, $book_image_url, $book_id]);
                
                // Commit Transaction
                $db->commit();
                
                // Redirect on success
                header('Location: dashboard.php?msg=updated');
                exit;
                
            } catch (PDOException $e) {
                // Rollback on error
                $db->rollBack();
                $error_message = 'Database failed to update book: ' . $e->getMessage();
            }
        }
    }
}

include_once '../includes/header.php';
?>

<div style="max-width: 800px; margin: 0 auto;">
    <div style="margin-bottom: 2.5rem; display: flex; align-items: center; gap: 1rem;">
        <a href="dashboard.php" class="btn btn-secondary" style="padding: 0.5rem 1rem;"><i class="fa-solid fa-arrow-left"></i> Back</a>
        <div>
            <h2 style="font-size: 2.2rem; font-weight: 700;">Edit Book</h2>
            <p style="color: var(--text-secondary); margin-top: 0.25rem;">Modify book specifications, location mapping, and update cover image</p>
        </div>
    </div>
    
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger">
            <i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>
    
    <form action="edit-book.php?id=<?php echo $book_id; ?>" method="POST" enctype="multipart/form-data" style="background: var(--bg-dark-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 2.5rem; backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);">
        
        <!-- SECTION 1: BOOK DETAILS -->
        <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--primary); margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
            <i class="fa-solid fa-book-open"></i> Book Details
        </h3>
        
        <div class="form-group">
            <label class="form-label" for="title">Book Title *</label>
            <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Clean Code" required maxlength="200" value="<?php echo htmlspecialchars($book['title']); ?>">
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="author">Author *</label>
                <input type="text" id="author" name="author" class="form-control" placeholder="e.g. Robert C. Martin" required maxlength="100" value="<?php echo htmlspecialchars($book['author']); ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="category_id">Category *</label>
                <select id="category_id" name="category_id" class="form-control" required style="appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;utf8,<svg fill=%22%2394a3b8%22 height=%2224%22 viewBox=%220 0 24 24%22 width=%2224%22 xmlns=%22http://www.w3.org/2000/svg%22><path d=%22M7 10l5 5 5-5z%22/><path d=%22M0 0h24v24H0z%22 fill=%22none%22/></svg>'); background-repeat: no-repeat; background-position: right 10px center;">
                    <option value="">Select a Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['category_id']; ?>" <?php echo $book['category_id'] == $cat['category_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label" for="published_year">Published Year *</label>
            <input type="number" id="published_year" name="published_year" class="form-control" min="1000" max="<?php echo date('Y') + 1; ?>" placeholder="e.g. 2008" required value="<?php echo htmlspecialchars($book['published_year']); ?>">
        </div>
        
        <div class="form-group">
            <label class="form-label" for="description">Description / Abstract *</label>
            <textarea id="description" name="description" class="form-control" rows="4" placeholder="Brief summary of the book content (Max. 500 chars)..." required maxlength="500"><?php echo htmlspecialchars($book['description']); ?></textarea>
        </div>
        
        <div class="form-group" style="margin-bottom: 2.5rem; display: flex; gap: 1.5rem; align-items: center;">
            <div style="flex-grow: 1;">
                <label class="form-label" for="book_image">Update Book Cover Image</label>
                <input type="file" id="book_image" name="book_image" class="form-control" accept="image/*" style="padding: 0.5rem 1rem;" onchange="previewSelectedImage(this)">
                <small style="color: var(--text-secondary); margin-top: 0.4rem; display: block;">
                    Leave blank to retain current cover. Uploads directly to the local server.
                </small>
            </div>
            <div>
                <span class="form-label" style="display: block; text-align: center;" id="preview-label"><?php echo !empty($book['book_image_url']) ? 'Current Cover' : 'Preview'; ?></span>
                <div id="image-preview-container" style="<?php echo !empty($book['book_image_url']) ? 'display: block;' : 'display: none;'; ?> border-radius: 12px; overflow: hidden; border: 1px solid var(--border-color); width: 80px; height: 110px; flex-shrink: 0; background: var(--bg-dark-card);">
                    <img id="image-preview" src="<?php echo !empty($book['book_image_url']) ? '../' . htmlspecialchars($book['book_image_url']) : '#'; ?>" alt="Preview" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
            </div>
        </div>

        <script>
        function previewSelectedImage(input) {
            const preview = document.getElementById('image-preview');
            const container = document.getElementById('image-preview-container');
            const label = document.getElementById('preview-label');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    container.style.display = 'block';
                    label.textContent = 'Selected Preview';
                }
                reader.readAsDataURL(input.files[0]);
            } else {
                <?php if (!empty($book['book_image_url'])): ?>
                    preview.src = '../<?php echo htmlspecialchars($book['book_image_url']); ?>';
                    container.style.display = 'block';
                    label.textContent = 'Current Cover';
                <?php else: ?>
                    preview.src = '#';
                    container.style.display = 'none';
                    label.textContent = 'Preview';
                <?php endif; ?>
            }
        }
        </script>
        
        <!-- SECTION 2: BOOK COORDINATES / LOCATION -->
        <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--accent); margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
            <i class="fa-solid fa-location-dot"></i> Library Location Mapping
        </h3>
        
        <div class="form-group" style="margin-bottom: 2rem;">
            <label class="form-label" for="location_id">Select Location / Shelf *</label>
            <?php if (empty($locations)): ?>
                <div style="background: rgba(var(--accent-rgb), 0.1); border: 1px solid var(--accent); border-radius: 12px; padding: 1rem; color: var(--accent);">
                    <i class="fa-solid fa-triangle-exclamation"></i> No locations registered. Please <a href="locations.php" style="color: var(--accent); font-weight: 700; text-decoration: underline;">create a location first</a>.
                </div>
            <?php else: ?>
                <select id="location_id" name="location_id" class="form-control" required style="appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;utf8,<svg fill=%22%2394a3b8%22 height=%2224%22 viewBox=%220 0 24 24%22 width=%2224%22 xmlns=%22http://www.w3.org/2000/svg%22><path d=%22M7 10l5 5 5-5z%22/><path d=%22M0 0h24v24H0z%22 fill=%22none%22/></svg>'); background-repeat: no-repeat; background-position: right 10px center;">
                    <option value="" disabled>-- Choose Location --</option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?php echo $loc['location_id']; ?>" <?php echo ($book['location_id'] == $loc['location_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars("{$loc['floor']} ➔ {$loc['section']} ➔ {$loc['shelf_number']} ➔ {$loc['row_number']}"); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small style="color: var(--text-secondary); margin-top: 0.4rem; display: block;">
                    Don't see the shelf you need? <a href="locations.php" style="color: var(--primary); text-decoration: underline;">Manage Locations</a>
                </small>
            <?php endif; ?>
        </div>
        
        <!-- SUBMIT BUTTONS -->
        <div style="display: flex; gap: 1rem; border-top: 1px solid var(--border-color); padding-top: 1.5rem; justify-content: flex-end;">
            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Update Book</button>
        </div>
    </form>
</div>

<?php
include_once '../includes/footer.php';
?>
