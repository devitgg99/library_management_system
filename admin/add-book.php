<?php
require_once '../config/db.php';
require_once '../config/s3.php';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect Form inputs
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $published_year = intval($_POST['published_year']);
    $quantity = intval($_POST['quantity']);
    $category_id = intval($_POST['category_id']);
    $description = trim($_POST['description']);
    
    $floor = trim($_POST['floor']);
    $section = trim($_POST['section']);
    $shelf_number = trim($_POST['shelf_number']);
    $row_number = trim($_POST['row_number']);
    
    // Validations
    if (empty($title) || empty($author) || empty($published_year) || empty($category_id) || empty($floor) || empty($section) || empty($shelf_number) || empty($row_number)) {
        $error_message = 'Please fill in all required fields (Book Details and Location coordinates are mandatory).';
    } else {
        $book_image_url = null;
        $upload_storage = '';
        
        // Handle File Upload if present
        if (isset($_FILES['book_image']) && $_FILES['book_image']['error'] === UPLOAD_ERR_OK) {
            $upload_result = handle_image_upload($_FILES['book_image']);
            if ($upload_result['success']) {
                $book_image_url = $upload_result['url'];
                $upload_storage = $upload_result['storage']; // S3 or Local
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
                $stmt = $db->prepare("INSERT INTO book (category_id, author, title, quantity, published_year, description, book_image_url) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$category_id, $author, $title, $quantity, $published_year, $description ?: null, $book_image_url]);
                $book_id = $db->lastInsertId();
                
                // 2. Insert into Book_Location Table
                $stmtLoc = $db->prepare("INSERT INTO book_location (book_id, floor, section, shelf_number, row_number) 
                                         VALUES (?, ?, ?, ?, ?)");
                $stmtLoc->execute([$book_id, $floor, $section, $shelf_number, $row_number]);
                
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

<div style="max-width: 800px; margin: 0 auto;">
    <div style="margin-bottom: 2.5rem; display: flex; align-items: center; gap: 1rem;">
        <a href="dashboard.php" class="btn btn-secondary" style="padding: 0.5rem 1rem;"><i class="fa-solid fa-arrow-left"></i> Back</a>
        <div>
            <h2 style="font-size: 2.2rem; font-weight: 700;">Add New Book</h2>
            <p style="color: var(--text-secondary); margin-top: 0.25rem;">Insert book details, coordinates, and upload cover image</p>
        </div>
    </div>
    
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger">
            <i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>
    
    <form action="add-book.php" method="POST" enctype="multipart/form-data" style="background: var(--bg-dark-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 2.5rem; backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);">
        
        <!-- SECTION 1: BOOK DETAILS -->
        <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--primary); margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
            <i class="fa-solid fa-book-open"></i> Book Details
        </h3>
        
        <div class="form-group">
            <label class="form-label" for="title">Book Title *</label>
            <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Clean Code" required value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="author">Author *</label>
                <input type="text" id="author" name="author" class="form-control" placeholder="e.g. Robert C. Martin" required value="<?php echo isset($_POST['author']) ? htmlspecialchars($_POST['author']) : ''; ?>">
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
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="published_year">Published Year *</label>
                <input type="number" id="published_year" name="published_year" class="form-control" min="1000" max="<?php echo date('Y') + 1; ?>" placeholder="e.g. 2008" required value="<?php echo isset($_POST['published_year']) ? htmlspecialchars($_POST['published_year']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="quantity">Available Quantity (Stock) *</label>
                <input type="number" id="quantity" name="quantity" class="form-control" min="0" placeholder="e.g. 10" required value="<?php echo isset($_POST['quantity']) ? htmlspecialchars($_POST['quantity']) : '1'; ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label" for="description">Description / Abstract</label>
            <textarea id="description" name="description" class="form-control" rows="4" placeholder="Brief summary of the book content..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
        </div>
        
        <div class="form-group" style="margin-bottom: 2.5rem;">
            <label class="form-label" for="book_image">Book Cover Image</label>
            <input type="file" id="book_image" name="book_image" class="form-control" accept="image/*" style="padding: 0.5rem 1rem;">
            <small style="color: var(--text-secondary); margin-top: 0.4rem; display: block;">
                <i class="fa-brands fa-aws" style="color: var(--primary);"></i> 
                Uploads to AWS S3 if credentials are set, otherwise falls back to local storage.
            </small>
        </div>
        
        <!-- SECTION 2: BOOK COORDINATES / LOCATION -->
        <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--accent); margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
            <i class="fa-solid fa-location-dot"></i> Library Coordinates Mappings
        </h3>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="floor">Floor *</label>
                <input type="text" id="floor" name="floor" class="form-control" placeholder="e.g. 1st Floor" required value="<?php echo isset($_POST['floor']) ? htmlspecialchars($_POST['floor']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="section">Section *</label>
                <input type="text" id="section" name="section" class="form-control" placeholder="e.g. General Science" required value="<?php echo isset($_POST['section']) ? htmlspecialchars($_POST['section']) : ''; ?>">
            </div>
        </div>
        
        <div class="form-row" style="margin-bottom: 2rem;">
            <div class="form-group">
                <label class="form-label" for="shelf_number">Shelf Number *</label>
                <input type="text" id="shelf_number" name="shelf_number" class="form-control" placeholder="e.g. Shelf C" required value="<?php echo isset($_POST['shelf_number']) ? htmlspecialchars($_POST['shelf_number']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="row_number">Row Number *</label>
                <input type="text" id="row_number" name="row_number" class="form-control" placeholder="e.g. Row 3" required value="<?php echo isset($_POST['row_number']) ? htmlspecialchars($_POST['row_number']) : ''; ?>">
            </div>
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
