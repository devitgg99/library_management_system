<?php
require_once 'config/db.php';

// Fetch categories for filtering dropdown
try {
    $catStmt = $db->query("SELECT * FROM category ORDER BY category_name ASC");
    $categories = $catStmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Build SQL Query dynamically based on Search & Filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_id = isset($_GET['category_id']) ? trim($_GET['category_id']) : '';
$sort_by = isset($_GET['sort_by']) ? trim($_GET['sort_by']) : 'newest';

$sql = "SELECT b.*, c.category_name 
        FROM book b 
        JOIN category c ON b.category_id = c.category_id 
        WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (b.title LIKE ? OR b.author LIKE ? OR b.description LIKE ? OR b.published_year = ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = intval($search);
}

if (!empty($category_id)) {
    $sql .= " AND b.category_id = ?";
    $params[] = intval($category_id);
}

if ($sort_by === 'title') {
    $sql .= " ORDER BY b.title ASC";
} elseif ($sort_by === 'year_desc') {
    $sql .= " ORDER BY b.published_year DESC";
} elseif ($sort_by === 'year_asc') {
    $sql .= " ORDER BY b.published_year ASC";
} else {
    // default: newest
    $sql .= " ORDER BY b.created_at DESC";
}

try {
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $books = $stmt->fetchAll();
} catch (PDOException $e) {
    $books = [];
    $error_message = "Failed to fetch books: " . $e->getMessage();
}

include_once 'includes/header.php';
?>

<!-- Title & Introduction -->
<div style="margin-bottom: 2.5rem;">
    <h2 style="font-size: 2.2rem; font-weight: 700;">Explore Library Catalog</h2>
    <p style="color: var(--text-secondary); margin-top: 0.25rem;">Search, filter, and view physical coordinates for any book in our collection</p>
</div>

<!-- Search and Filter Form -->
<section class="search-filter-section">
    <form action="books.php" method="GET" class="filter-form">
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label" for="search">Keywords / Year</label>
            <input type="text" id="search" name="search" class="form-control" placeholder="Search title, author, code..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label" for="category_id">Category</label>
            <select id="category_id" name="category_id" class="form-control" style="appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;utf8,<svg fill=%22%2394a3b8%22 height=%2224%22 viewBox=%220 0 24 24%22 width=%2224%22 xmlns=%22http://www.w3.org/2000/svg%22><path d=%22M7 10l5 5 5-5z%22/><path d=%22M0 0h24v24H0z%22 fill=%22none%22/></svg>'); background-repeat: no-repeat; background-position: right 10px center;">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['category_id']; ?>" <?php echo $category_id == $cat['category_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['category_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label" for="sort_by">Sort By</label>
            <select id="sort_by" name="sort_by" class="form-control" style="appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;utf8,<svg fill=%22%2394a3b8%22 height=%2224%22 viewBox=%220 0 24 24%22 width=%2224%22 xmlns=%22http://www.w3.org/2000/svg%22><path d=%22M7 10l5 5 5-5z%22/><path d=%22M0 0h24v24H0z%22 fill=%22none%22/></svg>'); background-repeat: no-repeat; background-position: right 10px center;">
                <option value="newest" <?php echo $sort_by === 'newest' ? 'selected' : ''; ?>>Newest Added</option>
                <option value="title" <?php echo $sort_by === 'title' ? 'selected' : ''; ?>>Title A-Z</option>
                <option value="year_desc" <?php echo $sort_by === 'year_desc' ? 'selected' : ''; ?>>Year (New-Old)</option>
                <option value="year_asc" <?php echo $sort_by === 'year_asc' ? 'selected' : ''; ?>>Year (Old-New)</option>
            </select>
        </div>
        
        <button type="submit" class="btn btn-primary" style="height: 48px; width: 100%;">
            <i class="fa-solid fa-magnifying-glass"></i> Search
        </button>
    </form>
</section>

<!-- Active Filters / Results Info -->
<?php if (!empty($search) || !empty($category_id)): ?>
    <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
        <span style="color: var(--text-secondary);">
            Found <?php echo count($books); ?> result(s) for 
            <?php 
                $filters = [];
                if (!empty($search)) $filters[] = 'keyword "' . htmlspecialchars($search) . '"';
                if (!empty($category_id)) {
                    $selectedCat = array_filter($categories, function($c) use ($category_id) { return $c['category_id'] == $category_id; });
                    $catName = reset($selectedCat)['category_name'] ?? 'Selected Category';
                    $filters[] = 'category "' . htmlspecialchars($catName) . '"';
                }
                echo implode(' & ', $filters);
            ?>.
        </span>
        <a href="books.php" style="color: var(--accent); font-weight: 600; text-decoration: none; font-size: 0.9rem;">
            <i class="fa-solid fa-xmark"></i> Clear Filters
        </a>
    </div>
<?php endif; ?>

<!-- Books Grid -->
<?php if (empty($books)): ?>
    <div style="text-align: center; color: var(--text-secondary); padding: 5rem 3rem; background: var(--bg-dark-card); border-radius: 18px; border: 1px solid var(--border-color);">
        <i class="fa-solid fa-folder-open" style="font-size: 3rem; margin-bottom: 1.5rem; color: var(--text-secondary); opacity: 0.5;"></i>
        <h3>No Books Matching Your Criteria</h3>
        <p style="margin-top: 0.5rem;">Try refining your keywords or searching under a different category.</p>
        <a href="books.php" class="btn btn-secondary" style="margin-top: 1.5rem;">Reset Filter</a>
    </div>
<?php else: ?>
    <div class="book-grid">
        <?php foreach ($books as $book): ?>
            <div class="book-card">
                <div class="book-cover-container">
                    <?php if (!empty($book['book_image_url'])): ?>
                        <img src="<?php echo htmlspecialchars($book['book_image_url']); ?>" alt="<?php echo htmlspecialchars($book['title']); ?>" class="book-cover" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <?php endif; ?>
                    <div class="book-cover-placeholder" style="<?php echo empty($book['book_image_url']) ? 'display: flex;' : 'display: none;'; ?>">
                        <span class="book-cover-badge"><?php echo htmlspecialchars($book['category_name']); ?></span>
                        <div class="book-cover-placeholder-title"><?php echo htmlspecialchars($book['title']); ?></div>
                        <div class="book-cover-placeholder-author">by <?php echo htmlspecialchars($book['author']); ?></div>
                    </div>
                </div>
                <div class="book-info">
                    <span class="book-category"><?php echo htmlspecialchars($book['category_name']); ?></span>
                    <h3 class="book-title" title="<?php echo htmlspecialchars($book['title']); ?>"><?php echo htmlspecialchars($book['title']); ?></h3>
                    <p class="book-author">by <?php echo htmlspecialchars($book['author']); ?></p>
                    
                    <div class="book-meta">
                        <span class="book-quantity">
                            <span class="qty-pill <?php echo $book['quantity'] <= 0 ? 'out-of-stock' : ''; ?>">
                                <?php echo $book['quantity'] > 0 ? $book['quantity'] . ' available' : 'Out of stock'; ?>
                            </span>
                        </span>
                        <span class="book-year"><?php echo htmlspecialchars($book['published_year']); ?></span>
                    </div>
                </div>
                <div class="book-actions">
                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Admin'): ?>
                        <div class="book-actions-admin">
                            <button onclick="openBookModal(<?php echo $book['book_id']; ?>)" class="btn btn-secondary btn-sm" style="padding: 0.5rem; font-size: 0.85rem;" title="Preview Book">
                                <i class="fa-solid fa-eye"></i> Preview
                            </button>
                            <a href="admin/edit-book.php?id=<?php echo $book['book_id']; ?>" class="btn btn-accent btn-sm" style="padding: 0.5rem; font-size: 0.85rem;" title="Edit Book">
                                <i class="fa-solid fa-pencil"></i> Edit
                            </a>
                        </div>
                    <?php else: ?>
                        <button onclick="openBookModal(<?php echo $book['book_id']; ?>)" class="btn btn-secondary btn-sm" style="padding: 0.5rem 1rem; font-size: 0.9rem; width: 100%;">
                            <i class="fa-solid fa-eye"></i> Quick Preview
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Detail Modal Template -->
<div id="bookModal" class="modal-overlay" onclick="closeBookModal(event)">
    <div class="modal-container" onclick="event.stopPropagation()">
        <div class="modal-grid">
            <div class="modal-cover-container" id="modalCoverContainer">
                <!-- Cover populated dynamically -->
            </div>
            <div class="modal-body">
                <button class="modal-close" onclick="closeBookModal()">&times;</button>
                <span id="modalCategory" class="book-category">CATEGORY</span>
                <h2 id="modalTitle" style="font-size: 1.8rem; margin: 0.5rem 0 0.25rem 0; font-weight: 700;">Book Title</h2>
                <p id="modalAuthor" class="book-author" style="font-size: 1rem; margin-bottom: 1.5rem;">by Author Name</p>
                
                <h4 style="font-size: 0.95rem; font-weight: 600; color: var(--text-secondary); margin-bottom: 0.5rem;">Description</h4>
                <p id="modalDescription" style="font-size: 0.95rem; line-height: 1.6; color: var(--text-secondary); margin-bottom: 1.5rem;">
                    No description available.
                </p>
                
                <div style="display: flex; gap: 1.5rem; border-top: 1px solid var(--border-color); padding-top: 1.25rem;">
                    <div>
                        <span style="font-size: 0.8rem; color: var(--text-secondary); display: block;">Published Year</span>
                        <strong id="modalYear" style="font-size: 1rem;">2021</strong>
                    </div>
                    <div>
                        <span style="font-size: 0.8rem; color: var(--text-secondary); display: block;">Stock Status</span>
                        <span id="modalStockBadge" class="qty-pill">10 available</span>
                    </div>
                </div>
                
                <div class="location-info">
                    <h4 style="font-size: 0.9rem; font-weight: 600; color: var(--primary); display: flex; align-items: center; gap: 0.4rem;">
                        <i class="fa-solid fa-location-dot"></i> Library Coordinates
                    </h4>
                    <div class="location-grid">
                        <div class="location-item">
                            <span>Floor</span>
                            <strong id="modalFloor">1st Floor</strong>
                        </div>
                        <div class="location-item">
                            <span>Section</span>
                            <strong id="modalSection">Fiction</strong>
                        </div>
                        <div class="location-item">
                            <span>Shelf</span>
                            <strong id="modalShelf">Shelf A</strong>
                        </div>
                        <div class="location-item">
                            <span>Row</span>
                            <strong id="modalRow">Row 1</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function openBookModal(bookId) {
    const modal = document.getElementById('bookModal');
    
    // Fetch book details via AJAX
    fetch(`book-detail.php?id=${bookId}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                alert(data.error);
                return;
            }
            
            // Populate modal data
            document.getElementById('modalCategory').textContent = data.category_name;
            document.getElementById('modalTitle').textContent = data.title;
            document.getElementById('modalAuthor').textContent = 'by ' + data.author;
            document.getElementById('modalDescription').textContent = data.description || 'No description provided for this book.';
            document.getElementById('modalYear').textContent = data.published_year;
            
            const stockBadge = document.getElementById('modalStockBadge');
            if (data.quantity > 0) {
                stockBadge.textContent = `${data.quantity} available`;
                stockBadge.className = 'qty-pill';
            } else {
                stockBadge.textContent = 'Out of Stock';
                stockBadge.className = 'qty-pill out-of-stock';
            }
            
            document.getElementById('modalFloor').textContent = data.floor || 'N/A';
            document.getElementById('modalSection').textContent = data.section || 'N/A';
            document.getElementById('modalShelf').textContent = data.shelf_number || 'N/A';
            document.getElementById('modalRow').textContent = data.row_number || 'N/A';
            
            const coverContainer = document.getElementById('modalCoverContainer');
            if (data.book_image_url) {
                coverContainer.innerHTML = `<img src="${data.book_image_url}" alt="${data.title}" class="book-cover" onerror="showCoverPlaceholder('${data.title}', '${data.author}', '${data.category_name}')">`;
            } else {
                showCoverPlaceholder(data.title, data.author, data.category_name);
            }
            
            modal.classList.add('open');
        })
        .catch(err => {
            console.error('Error fetching book details:', err);
        });
}

function showCoverPlaceholder(title, author, category) {
    const coverContainer = document.getElementById('modalCoverContainer');
    coverContainer.innerHTML = `
        <div class="book-cover-placeholder">
            <span class="book-cover-badge">${category}</span>
            <div class="book-cover-placeholder-title">${title}</div>
            <div class="book-cover-placeholder-author">by ${author}</div>
        </div>
    `;
}

function closeBookModal(event) {
    const modal = document.getElementById('bookModal');
    modal.classList.remove('open');
}
</script>

<?php
include_once 'includes/footer.php';
?>
