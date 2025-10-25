<?php
$pageTitle = "Register";
require_once __DIR__ . '/../config/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(SITE_URL . 'dashboard.php');
}

// Use a local variable name to avoid conflict with header.php
$validation_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone_number = sanitize($_POST['phone_number']);
    
    // Validation
    if (empty($username) || empty($password) || empty($first_name) || empty($last_name) || empty($email)) {
        $validation_error = 'Please fill in all required fields';
    } 
    // Validate username length
    elseif (strlen($username) < 3) {
        $validation_error = 'Username must be at least 3 characters long';
    }
    // Validate username format (alphanumeric and underscore only)
    elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $validation_error = 'Username can only contain letters, numbers, and underscores';
    }
    // Validate password match
    elseif ($password !== $confirm_password) {
        $validation_error = 'Passwords do not match';
    } 
    // Validate password length
    elseif (strlen($password) < 6) {
        $validation_error = 'Password must be at least 6 characters long';
    }
    // Validate password strength (at least one letter and one number)
    elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $validation_error = 'Password must contain at least one letter and one number';
    }
    // Validate email format
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $validation_error = 'Please enter a valid email address';
    }
    // Validate phone number format (optional but if provided must be valid)
    elseif (!empty($phone_number) && !preg_match('/^[0-9\-\+\(\)\s]+$/', $phone_number)) {
        $validation_error = 'Please enter a valid phone number';
    }
    // Validate name fields (letters, spaces, hyphens only)
    elseif (!preg_match('/^[a-zA-Z\s\-]+$/', $first_name) || !preg_match('/^[a-zA-Z\s\-]+$/', $last_name)) {
        $validation_error = 'Names can only contain letters, spaces, and hyphens';
    }
    else {
        $conn = getDBConnection();
        
        // Check if username or email already exists
        $stmt = $conn->prepare("SELECT user_id FROM Users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $validation_error = 'Username or email already exists';
        } else {
            // Hash password and insert new user
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $user_type = 'citizen'; // Default user type
            
            $stmt = $conn->prepare("INSERT INTO Users (username, password_hash, user_type, first_name, last_name, email, phone_number) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $username, $password_hash, $user_type, $first_name, $last_name, $email, $phone_number);
            
            if ($stmt->execute()) {
                showSuccess('Registration successful! Please login.');
                redirect(SITE_URL . 'auth/login.php');
            } else {
                $validation_error = 'Registration failed. Please try again.';
            }
        }
        
        $stmt->close();
        closeDBConnection($conn);
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-container">
    <div class="card">
        <div class="card-body">
            <h2 class="card-title text-center mb-4">
                <i class="fas fa-user-plus"></i> Register
            </h2>
            
            <!-- Display error message if validation failed -->
            <?php if (!empty($validation_error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($validation_error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="first_name" class="form-label">First Name *</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" required value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="last_name" class="form-label">Last Name *</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" required value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="username" class="form-label">Username *</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" class="form-control" id="username" name="username" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="email" class="form-label">Email *</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" class="form-control" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="phone_number" class="form-label">Phone Number</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-phone"></i></span>
                        <input type="tel" class="form-control" id="phone_number" name="phone_number" value="<?php echo isset($_POST['phone_number']) ? htmlspecialchars($_POST['phone_number']) : ''; ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Password *</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" required minlength="6">
                    </div>
                    <small class="text-muted">Minimum 6 characters</small>
                </div>
                
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm Password *</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                </div>
                
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Register
                    </button>
                </div>
            </form>
            
            <div class="text-center mt-3">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
