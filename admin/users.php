<?php
$pageTitle = "Manage Users - Admin";
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$conn = getDBConnection();

// Handle Create User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $user_type = sanitize($_POST['user_type']);
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone_number = sanitize($_POST['phone_number']);
    
    $errors = [];
    
    // Validation
    if (empty($username) || strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters.';
    }
    
    if (empty($password) || strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    
    if (empty($first_name)) {
        $errors[] = 'First name is required.';
    }
    
    if (empty($last_name)) {
        $errors[] = 'Last name is required.';
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required.';
    }
    
    // Check if username exists
    $check_user = $conn->prepare("SELECT user_id FROM Users WHERE username = ?");
    $check_user->bind_param("s", $username);
    $check_user->execute();
    if ($check_user->get_result()->num_rows > 0) {
        $errors[] = 'Username already exists.';
    }
    $check_user->close();
    
    // Check if email exists
    $check_email = $conn->prepare("SELECT user_id FROM Users WHERE email = ?");
    $check_email->bind_param("s", $email);
    $check_email->execute();
    if ($check_email->get_result()->num_rows > 0) {
        $errors[] = 'Email already exists.';
    }
    $check_email->close();
    
    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        
        $stmt = $conn->prepare("INSERT INTO Users (username, password_hash, user_type, first_name, last_name, email, phone_number) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $username, $password_hash, $user_type, $first_name, $last_name, $email, $phone_number);
        
        if ($stmt->execute()) {
            showSuccess('User created successfully! Username: ' . $username);
            redirect(SITE_URL . 'admin/users.php');
        } else {
            showError('Failed to create user.');
        }
        $stmt->close();
    } else {
        foreach ($errors as $error) {
            showError($error);
        }
    }
}

// Get all users
$users = $conn->query("SELECT * FROM Users ORDER BY created_at DESC");

require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item active">Manage Users</li>
    </ol>
</nav>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="fas fa-users"></i> Manage Users</h1>
    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createUserModal">
        <i class="fas fa-user-plus"></i> Create New User
    </button>
</div>

<!-- Custom info box - stable and permanent, immune to Bootstrap JS -->
<div class="mb-3 p-3 border rounded" style="background-color: #cff4fc; border-color: #0dcaf0 !important; border-width: 1px;">
    <i class="fas fa-info-circle text-info"></i>
    <strong>User Management:</strong> View all users and create new staff members. Staff users can be assigned to repair crews to handle work orders.
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>User Type</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $user['user_id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                            <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['phone_number'] ?? 'N/A'); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $user['user_type'] === 'admin' ? 'danger' : 
                                        ($user['user_type'] === 'staff' ? 'warning' : 'primary'); 
                                ?>">
                                    <?php echo ucfirst($user['user_type']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="createUserModalLabel">
                    <i class="fas fa-user-plus"></i> Create New User
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <!-- Custom info box - stable and permanent, immune to Bootstrap JS -->
                    <div class="p-3 border rounded mb-3" style="background-color: #cff4fc; border-color: #0dcaf0 !important; border-width: 1px;">
                        <i class="fas fa-info-circle text-info"></i>
                        <strong>Creating Users:</strong> To add staff members to repair crews, first create them here with user type "Staff".
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="username" class="form-label">Username *</label>
                            <input type="text" class="form-control" id="username" name="username" required 
                                   minlength="3" placeholder="e.g., john_smith">
                            <small class="text-muted">Must be unique, 3+ characters</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Password *</label>
                            <input type="password" class="form-control" id="password" name="password" required 
                                   minlength="6" placeholder="Minimum 6 characters">
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="first_name" class="form-label">First Name *</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" required
                                   placeholder="e.g., John">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="last_name" class="form-label">Last Name *</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" required
                                   placeholder="e.g., Smith">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="email" name="email" required
                                   placeholder="john.smith@example.com">
                            <small class="text-muted">Must be unique</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="phone_number" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone_number" name="phone_number"
                                   placeholder="+1-234-567-8900">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="user_type" class="form-label">User Type *</label>
                        <select class="form-select" id="user_type" name="user_type" required>
                            <option value="">-- Select User Type --</option>
                            <option value="citizen">Citizen (Can report issues)</option>
                            <option value="staff" selected>Staff (Can update work orders)</option>
                            <option value="admin">Admin (Full access)</option>
                        </select>
                        <small class="text-muted">
                            <strong>Note:</strong> Select "Staff" to create users who can be assigned to repair crews.
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" name="create_user" class="btn btn-success">
                        <i class="fas fa-check"></i> Create User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>
