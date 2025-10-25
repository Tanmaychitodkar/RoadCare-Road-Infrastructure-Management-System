<?php
$pageTitle = "Login";

require_once __DIR__ . '/../config/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(SITE_URL . 'dashboard.php');
}

// DO NOT call getError() here - header.php will handle it and would overwrite our $error variable!
// The header.php file calls getError() which clears the session AND sets its own $error variable

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];

    // Validation: Check if fields are empty
    if (empty($username) || empty($password)) {
        showError('Please fill in all fields');
        redirect(SITE_URL . 'auth/login.php');
    }

    // Validation: Username length
    elseif (strlen($username) < 3) {
        showError('Username must be at least 3 characters long');
        redirect(SITE_URL . 'auth/login.php');
    }

    // Validation: Password length
    elseif (strlen($password) < 6) {
        showError('Password must be at least 6 characters long');
        redirect(SITE_URL . 'auth/login.php');
    }

    // Validation: Username format
    elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        showError('Username can only contain letters, numbers, and underscores');
        redirect(SITE_URL . 'auth/login.php');
    }

    else {
        $conn = getDBConnection();

        // Check if username exists
        $stmt = $conn->prepare("SELECT user_id, username, password_hash, user_type, first_name, last_name FROM Users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Verify password
            if (password_verify($password, $user['password_hash'])) {
                // Successful login - set session
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_type'] = $user['user_type'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];

                showSuccess('Login successful! Welcome back, ' . $user['first_name']);
                redirect(SITE_URL . 'dashboard.php');
            } else {
                // Invalid password
                showError('Invalid username or password. Please try again.');
                redirect(SITE_URL . 'auth/login.php');
            }
        } else {
            // Username not found
            showError('Invalid username or password. Please try again.');
            redirect(SITE_URL . 'auth/login.php');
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
                <i class="fas fa-sign-in-alt"></i> Login
            </h2>

            <!-- Error and success messages are displayed by header.php -->

            <form method="POST" action="">
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" class="form-control"
                               id="username" name="username"
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                               required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </div>
            </form>

            <div class="text-center mt-3">
                <p>Don't have an account? <a href="register.php">Register here</a></p>
            </div>

            <hr>

            <div class="text-center">
                <small class="text-muted">
                    RoadCare Reporting System
                </small>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
