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
        $book_image_url = null;
        
        // Handle File Upload if present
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
                
                // 1. Insert into Book Table
                $stmt = $db->prepare("INSERT INTO book (category_id, location_id, author, title, published_year, description, book_image_url) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$category_id, $location_id, $author, $title, $published_year, $description ?: null, $book_image_url]);
                
                // Commit Transaction
                $db->commit();
                
                // Redirect to dashboard on success
                header('Location: dashboard.php?msg=added');
                exit;
                
            } catch (PDOException $e) {
                // Rollback on error
                $db->rollBack();
                $error_message = 'Database failed to register book: ' . $e->getMessage();
            }
        }
    }
}

include_once '../includes/header.php';
?>

<div class="auth-container" style="max-width: 680px; margin: 3rem auto;">
    <div class="auth-header">
        <h2 style="font-size: 2rem; font-weight: 700;">Add New Book</h2>
        <p>Enter the catalog info and physical shelf details</p>
    </div>
    
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger">
            <i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>
    
    <form action="add-book.php" method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label class="form-label" for="title">Book Title *</label>
            <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Clean Code" required maxlength="200" value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="author">Author *</label>
                <input type="text" id="author" name="author" class="form-control" placeholder="e.g. Robert C. Martin" required maxlength="100" value="<?php echo isset($_POST['author']) ? htmlspecialchars($_POST['author']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="category_id">Category *</label>
                <select id="category_id" name="category_id" class="form-control" required style="appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;utf8,<svg fill=%22%2394a3b8%22 height=%2224%22 viewBox=%220 0 24 24%22 width=%2224%22 xmlns=%22http://www.w3.org/2000/svg%22><path d=%22M7 10l5 5 5-5z%22/><path d=%22M0 0h24v24H0z%22 fill=%22none%22/></svg>'); background-repeat: no-repeat; background-position: right 10px center;">
                    <option value="">Select a Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['category_id']; ?>" <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $cat['category_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label" for="published_year">Published Year *</label>
            <input type="number" id="published_year" name="published_year" class="form-control" min="1000" max="<?php echo date('Y') + 1; ?>" placeholder="e.g. 2008" required value="<?php echo isset($_POST['published_year']) ? htmlspecialchars($_POST['published_year']) : ''; ?>">
        </div>
        
        <div class="form-group">
            <label class="form-label" for="description">Description / Abstract *</label>
            <textarea id="description" name="description" class="form-control" rows="4" placeholder="Brief summary of the book content (Max. 500 chars)..." required maxlength="500"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
        </div>
        
        <div class="form-group" style="margin-bottom: 2.5rem;">
            <label class="form-label" for="book_image">Book Cover Image</label>
            <div style="display: flex; gap: 1.5rem; align-items: center;">
                <div id="image-preview-container" style="display: none; border-radius: 12px; overflow: hidden; border: 1px solid var(--border-color); width: 80px; height: 110px; flex-shrink: 0; background: var(--bg-dark-card);">
                    <img id="image-preview" src="#" alt="Preview" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <div style="flex-grow: 1;">
                    <input type="file" id="book_image" name="book_image" class="form-control" accept="image/*" style="padding: 0.5rem 1rem;" onchange="previewSelectedImage(this)">
                    <small style="color: var(--text-secondary); margin-top: 0.4rem; display: block;">
                        Uploads and stores cover images directly on the local web server directory.
                    </small>
                </div>
            </div>
        </div>

        <script>
        function previewSelectedImage(input) {
            const preview = document.getElementById('image-preview');
            const container = document.getElementById('image-preview-container');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    container.style.display = 'block';
                }
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.src = '#';
                container.style.display = 'none';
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
                    <option value="" disabled selected>-- Choose Location --</option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?php echo $loc['location_id']; ?>" <?php echo (isset($_POST['location_id']) && $_POST['location_id'] == $loc['location_id']) ? 'selected' : ''; ?>>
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
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Register Book</button>
        </div>
    </form>
</div>

<?php
include_once '../includes/footer.php';
?>
