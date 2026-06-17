<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Helper function to check if active page
function is_active($page_name)
{
    $current_script = basename($_SERVER['SCRIPT_NAME']);
    return ($current_script === $page_name) ? 'active' : '';
}

// Get root URL or relative paths correctly
$is_admin_dir = basename(dirname($_SERVER['SCRIPT_FILENAME'])) === 'admin';
$path_prefix = $is_admin_dir ? '../' : '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management System LMS</title>
    <!-- Favicon / Emoji Icon -->
    <!-- Main Style -->
    <link rel="stylesheet" href="<?php echo $path_prefix; ?>assets/css/style.css?v=2.0">
    <!-- Font Awesome (for icons) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>
    <header>
        <nav class="navbar">
            <a href="<?php echo $path_prefix; ?>index.php" class="nav-logo">
                <i class="fa-solid fa-book-open"></i> LMS
            </a>

            <ul class="nav-links">
                <li><a href="<?php echo $path_prefix; ?>index.php"
                        class="nav-link <?php echo is_active('index.php'); ?>">Home</a></li>
                <li><a href="<?php echo $path_prefix; ?>books.php"
                        class="nav-link <?php echo is_active('books.php'); ?>">Browse Books</a></li>

                <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Admin'): ?>
                    <li><a href="<?php echo $path_prefix; ?>admin/dashboard.php"
                            class="nav-link <?php echo is_active('dashboard.php') || is_active('add-book.php') || is_active('edit-book.php') ? 'active' : ''; ?>">Manage
                            Books</a></li>
                    <li><a href="<?php echo $path_prefix; ?>admin/categories.php"
                            class="nav-link <?php echo is_active('categories.php'); ?>">Categories</a></li>
                    <li><a href="<?php echo $path_prefix; ?>admin/locations.php"
                            class="nav-link <?php echo is_active('locations.php'); ?>">Locations</a></li>
                <?php endif; ?>
            </ul>

            <div class="nav-links">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="<?php echo $_SESSION['user_role'] === 'Admin' ? 'admin-badge' : 'user-badge'; ?>">
                        <i
                            class="fa-solid <?php echo $_SESSION['user_role'] === 'Admin' ? 'fa-user-shield' : 'fa-user'; ?>"></i>
                        Hello, <?php echo htmlspecialchars($_SESSION['first_name']); ?>
                    </span>
                    <a href="<?php echo $path_prefix; ?>logout.php" class="nav-btn-outline"><i
                            class="fa-solid fa-right-from-bracket"></i> Logout</a>
                <?php else: ?>
                    <a href="<?php echo $path_prefix; ?>login.php"
                        class="nav-link <?php echo is_active('login.php'); ?>">Sign In</a>
                    <a href="<?php echo $path_prefix; ?>register.php" class="nav-btn"><i class="fa-solid fa-user-plus"></i>
                        Join Now</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>
    <main>