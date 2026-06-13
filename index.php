<?php
require_once 'config/db.php';
include_once 'includes/header.php';

// Fetch a few books for the landing page showcase
try {
    $stmt = $db->query("SELECT b.*, c.category_name FROM book b 
                        JOIN category c ON b.category_id = c.category_id 
                        ORDER BY b.created_at DESC LIMIT 3");
    $featured_books = $stmt->fetchAll();
} catch (PDOException $e) {
    $featured_books = [];
}
?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-text">
        <h1>Welcome to <br><span>Athena Library</span></h1>
        <p>Discover a world of knowledge, structured and easily accessible. Browse through hundreds of collections, locate books with precise coordinate mapping, and manage inventories with our high-performance library system.</p>
        
        <div class="hero-cta">
            <a href="books.php" class="btn btn-primary"><i class="fa-solid fa-compass"></i> Explore Catalog</a>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="register.php" class="btn btn-secondary"><i class="fa-solid fa-user-plus"></i> Join the Library</a>
            <?php elseif ($_SESSION['user_role'] === 'Admin'): ?>
                <a href="admin/dashboard.php" class="btn btn-accent"><i class="fa-solid fa-gauge"></i> Admin Panel</a>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="hero-visual">
        <div class="glass-box">
            <h3 style="font-size: 1.5rem; margin-bottom: 1rem; font-weight: 700; color: var(--primary);">Quick Info 📊</h3>
            <p style="color: var(--text-secondary); margin-bottom: 1.5rem; font-size: 0.95rem;">Athena coordinates book logistics, storage configurations, and role assignments in real-time.</p>
            
            <div style="display: flex; flex-direction: column; gap: 1rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                    <span>Database Status</span>
                    <span style="color: var(--success); font-weight: 600;"><i class="fa-solid fa-circle-check"></i> Connected</span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                    <span>AWS S3 Support</span>
                    <span style="color: var(--primary); font-weight: 600;"><i class="fa-brands fa-aws"></i> Integrated</span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span>Default Admin Account</span>
                    <span style="font-size: 0.85rem; color: var(--text-secondary);">admin@library.com</span>
                </div>
            </div>
        </div>
        <div class="glass-box-decoration"></div>
    </div>
</section>

<!-- Features Grid -->
<section class="features-grid">
    <div class="feature-card">
        <span class="feature-icon">🔍</span>
        <h3>Smart Search & Filtering</h3>
        <p>Filter catalog items by specific categories, authors, keywords, and published years instantly.</p>
    </div>
    
    <div class="feature-card">
        <span class="feature-icon">📍</span>
        <h3>Precise Book Mapping</h3>
        <p>Every book is mapped to a specific coordinate: floor, section, shelf number, and row number.</p>
    </div>
    
    <div class="feature-card">
        <span class="feature-icon">☁️</span>
        <h3>Cloud Image Storage</h3>
        <p>Supports uploading cover images to AWS S3 bucket with a local file storage fallback mechanism.</p>
    </div>
</section>

<!-- Featured Books / Showcase -->
<section style="margin-top: 5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2.5rem;">
        <div>
            <h2 style="font-size: 2rem; font-weight: 700;">Recently Added Books</h2>
            <p style="color: var(--text-secondary); margin-top: 0.25rem;">Browse some of our latest arrivals</p>
        </div>
        <a href="books.php" style="color: var(--primary); font-weight: 600; text-decoration: none;">View All <i class="fa-solid fa-arrow-right"></i></a>
    </div>

    <?php if (empty($featured_books)): ?>
        <p style="text-align: center; color: var(--text-secondary); padding: 3rem; background: var(--bg-dark-card); border-radius: 18px; border: 1px solid var(--border-color);">
            No books found in the library yet.
        </p>
    <?php else: ?>
        <div class="book-grid">
            <?php foreach ($featured_books as $book): ?>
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
                        <h3 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h3>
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
                        <button onclick="openBookModal(<?php echo $book['book_id']; ?>)" class="btn btn-secondary btn-sm" style="padding: 0.5rem 1rem; font-size: 0.9rem; width: 100%;">
                            <i class="fa-solid fa-eye"></i> Quick Preview
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Detail Modal Template (used in JS) -->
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
