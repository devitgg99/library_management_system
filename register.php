<?php
require_once 'config/db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role'] === 'Admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: books.php');
    }
    exit;
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        $error_message = 'All fields are required.';
    } elseif (strlen($first_name) > 100) {
        $error_message = 'First name must not exceed 100 characters.';
    } elseif (strlen($last_name) > 100) {
        $error_message = 'Last name must not exceed 100 characters.';
    } elseif (strlen($email) > 200) {
        $error_message = 'Email address must not exceed 200 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } elseif (strlen($password) > 255) {
        $error_message = 'Password must not exceed 255 characters.';
    } elseif (strlen($password) < 6) {
        $error_message = 'Password must be at least 6 characters long.';
    } else {
        try {
            // Check if email already exists
            $stmt = $db->prepare("SELECT COUNT(*) FROM user WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetchColumn() > 0) {
                $error_message = 'This email address is already registered.';
            } else {
                // Securely hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert new user (role_id 2 maps to standard 'User')
                $role_id = 2;
                $stmt = $db->prepare("INSERT INTO user (first_name, last_name, email, password, role_id) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$first_name, $last_name, $email, $hashed_password, $role_id]);
                
                $success_message = 'Registration successful! You can now sign in.';
                
                // Clear post data
                $_POST = array();
            }
        } catch (PDOException $e) {
            $error_message = 'Database error: ' . $e->getMessage();
        }
    }
}

include_once 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-header">
        <h2>Create Account</h2>
        <p>Join Library Management System LMS</p>
    </div>
    
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger">
            <i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success">
            <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success_message); ?>
        </div>
    <?php endif; ?>
    
    <form action="register.php" method="POST">
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="first_name">First Name *</label>
                <input type="text" id="first_name" name="first_name" class="form-control" placeholder="John" required maxlength="100" value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="last_name">Last Name *</label>
                <input type="text" id="last_name" name="last_name" class="form-control" placeholder="Doe" required maxlength="100" value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label" for="email">Email Address *</label>
            <input type="email" id="email" name="email" class="form-control" placeholder="name@domain.com" required maxlength="200" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        </div>
        <div class="form-group">
            <label class="form-label" for="password">Password *</label>
            <input type="password" id="password" name="password" class="form-control" placeholder="Min. 6 chars (Max. 255)" required maxlength="255">
        </div>
        
        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">
            <i class="fa-solid fa-user-plus"></i> Register
        </button>
    </form>
    
    <div class="form-footer">
        <p>Already have an account? <a href="login.php">Sign In</a></p>
    </div>
</div>

<?php
include_once 'includes/footer.php';
?>
