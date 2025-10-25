<?php
// Test Registration and Login Flow
require_once 'config/config.php';

echo "<!DOCTYPE html><html><head><title>Test User Registration & Login</title>";
echo "<style>
body{font-family:Arial;margin:20px;background:#f5f5f5;}
h2{background:#9C27B0;color:white;padding:15px;margin:-20px -20px 20px;}
.success{background:#e8f5e9;padding:15px;border-left:4px solid #4caf50;margin:10px 0;}
.error{background:#ffebee;padding:15px;border-left:4px solid #f44336;margin:10px 0;}
.info{background:#e3f2fd;padding:15px;border-left:4px solid #2196F3;margin:10px 0;}
.warning{background:#fff3e0;padding:15px;border-left:4px solid #ff9800;margin:10px 0;}
button{padding:12px 24px;background:#9C27B0;color:white;border:none;border-radius:4px;cursor:pointer;font-size:16px;margin:5px;}
button:hover{background:#7B1FA2;}
input{padding:10px;width:300px;margin:5px 0;border:1px solid #ddd;border-radius:4px;}
label{display:inline-block;width:150px;font-weight:bold;}
.test-section{background:white;padding:20px;margin:20px 0;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.1);}
</style></head><body>";

echo "<h2>🧪 Test User Registration & Login System</h2>";

$conn = getDBConnection();

// Test 1: Create a test user
echo "<div class='test-section'>";
echo "<h3>Test 1: Create Test User</h3>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_test_user'])) {
    $test_username = 'testuser_' . time(); // Unique username
    $test_password = 'test123';
    $test_hash = password_hash($test_password, PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("INSERT INTO Users (username, password_hash, user_type, first_name, last_name, email, phone_number) VALUES (?, ?, 'citizen', 'Test', 'User', ?, '1234567890')");
    $test_email = $test_username . '@test.com';
    $stmt->bind_param("sss", $test_username, $test_hash, $test_email);
    
    if ($stmt->execute()) {
        echo "<div class='success'>";
        echo "✅ <strong>Test user created successfully!</strong><br><br>";
        echo "Username: <code>$test_username</code><br>";
        echo "Password: <code>$test_password</code><br>";
        echo "Email: <code>$test_email</code><br>";
        echo "Password Hash: <code>$test_hash</code><br><br>";
        echo "Now try logging in with these credentials at: <a href='auth/login.php' target='_blank'>Login Page</a>";
        echo "</div>";
        
        // Test password verification
        echo "<br><div class='info'>";
        echo "<strong>🔍 Password Verification Test:</strong><br>";
        if (password_verify($test_password, $test_hash)) {
            echo "✅ Password verification works correctly!<br>";
        } else {
            echo "❌ Password verification failed!<br>";
        }
        echo "</div>";
    } else {
        echo "<div class='error'>❌ Failed to create test user: " . $conn->error . "</div>";
    }
    $stmt->close();
} else {
    echo "<form method='POST'>";
    echo "<button type='submit' name='create_test_user'>➕ Create Random Test User</button>";
    echo "</form>";
    echo "<p class='info'>This will create a new test user with random username and password 'test123'</p>";
}
echo "</div>";

// Test 2: Check existing users and their password hashes
echo "<div class='test-section'>";
echo "<h3>Test 2: All Users in Database</h3>";
$users = $conn->query("SELECT user_id, username, user_type, email, LEFT(password_hash, 30) as hash_preview FROM Users ORDER BY user_id DESC LIMIT 10");

if ($users->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse;width:100%;background:white;'>";
    echo "<tr style='background:#9C27B0;color:white;'>";
    echo "<th>ID</th><th>Username</th><th>Type</th><th>Email</th><th>Hash Preview</th><th>Test Login</th>";
    echo "</tr>";
    
    while ($user = $users->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$user['user_id']}</td>";
        echo "<td><strong>{$user['username']}</strong></td>";
        echo "<td>{$user['user_type']}</td>";
        echo "<td>{$user['email']}</td>";
        echo "<td><code>{$user['hash_preview']}...</code></td>";
        echo "<td>";
        
        // Test password verification for known users
        if (in_array($user['username'], ['admin', 'john_doe', 'jane_smith', 'staff1'])) {
            // Get full hash
            $full_hash_result = $conn->query("SELECT password_hash FROM Users WHERE user_id = {$user['user_id']}");
            $full_hash = $full_hash_result->fetch_assoc()['password_hash'];
            
            if (password_verify('password123', $full_hash)) {
                echo "<span style='color:green;'>✅ password123 works</span>";
            } else {
                echo "<span style='color:red;'>❌ password123 fails</span>";
            }
        } else {
            echo "<span style='color:gray;'>Unknown password</span>";
        }
        
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<div class='warning'>⚠️ No users found in database!</div>";
}
echo "</div>";

// Test 3: Manual Password Test
echo "<div class='test-section'>";
echo "<h3>Test 3: Test Any User's Login</h3>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_login'])) {
    $username = $_POST['test_username'];
    $password = $_POST['test_password'];
    
    $stmt = $conn->prepare("SELECT user_id, username, password_hash, user_type, first_name FROM Users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        echo "<div class='info'><strong>User Found:</strong><br>";
        echo "Username: {$user['username']}<br>";
        echo "Name: {$user['first_name']}<br>";
        echo "Type: {$user['user_type']}<br>";
        echo "Hash: <code>" . substr($user['password_hash'], 0, 50) . "...</code><br></div>";
        
        if (password_verify($password, $user['password_hash'])) {
            echo "<div class='success'>";
            echo "✅ <strong>LOGIN WOULD SUCCEED!</strong><br>";
            echo "Password verification passed!<br>";
            echo "This user should be able to login with these credentials.";
            echo "</div>";
        } else {
            echo "<div class='error'>";
            echo "❌ <strong>LOGIN WOULD FAIL!</strong><br>";
            echo "Password verification failed!<br>";
            echo "The password you entered doesn't match the hash in database.";
            echo "</div>";
        }
    } else {
        echo "<div class='error'>❌ User '<strong>$username</strong>' not found!</div>";
    }
    $stmt->close();
}

echo "<form method='POST'>";
echo "<label>Username:</label><br>";
echo "<input type='text' name='test_username' placeholder='Enter username' required><br><br>";
echo "<label>Password:</label><br>";
echo "<input type='password' name='test_password' placeholder='Enter password' required><br><br>";
echo "<button type='submit' name='test_login'>🔍 Test Login</button>";
echo "</form>";
echo "</div>";

// Test 4: Password Reset Tool
echo "<div class='test-section'>";
echo "<h3>Test 4: Reset User Password</h3>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $reset_username = $_POST['reset_username'];
    $new_password = $_POST['new_password'];
    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("UPDATE Users SET password_hash = ? WHERE username = ?");
    $stmt->bind_param("ss", $new_hash, $reset_username);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo "<div class='success'>";
        echo "✅ <strong>Password reset successful!</strong><br>";
        echo "Username: <code>$reset_username</code><br>";
        echo "New Password: <code>$new_password</code><br>";
        echo "Try logging in now!";
        echo "</div>";
    } else {
        echo "<div class='error'>❌ Failed to reset password. User may not exist.</div>";
    }
    $stmt->close();
}

echo "<form method='POST'>";
echo "<label>Username:</label><br>";
echo "<input type='text' name='reset_username' placeholder='e.g., ajay' required><br><br>";
echo "<label>New Password:</label><br>";
echo "<input type='text' name='new_password' value='password123' required><br><br>";
echo "<button type='submit' name='reset_password'>🔄 Reset Password</button>";
echo "</form>";
echo "<p class='info'>💡 Use this to reset password for any user (including your 'ajay' account)</p>";
echo "</div>";

// Summary
echo "<div class='test-section'>";
echo "<h3>🎯 Quick Actions</h3>";
echo "<div class='info'>";
echo "<strong>Current System Status:</strong><br>";
$total_users = $conn->query("SELECT COUNT(*) as cnt FROM Users")->fetch_assoc()['cnt'];
$status_count = $conn->query("SELECT COUNT(*) as cnt FROM Statuses")->fetch_assoc()['cnt'];
$issue_count = $conn->query("SELECT COUNT(*) as cnt FROM IssueTypes")->fetch_assoc()['cnt'];

echo "• Total Users: <strong>$total_users</strong><br>";
echo "• Statuses: <strong>$status_count</strong> " . ($status_count >= 6 ? "✅" : "❌ Need to run install_sample_data.php") . "<br>";
echo "• Issue Types: <strong>$issue_count</strong> " . ($issue_count >= 6 ? "✅" : "❌ Need to run install_sample_data.php") . "<br>";
echo "</div>";

echo "<br>";
echo "<a href='auth/login.php' style='text-decoration:none;'><button style='background:#4CAF50;'>🔐 Go to Login Page</button></a> ";
echo "<a href='auth/register.php' style='text-decoration:none;'><button style='background:#2196F3;'>➕ Register New User</button></a> ";
echo "<a href='install_sample_data.php' style='text-decoration:none;'><button style='background:#FF9800;'>📦 Install Sample Data</button></a>";
echo "</div>";

closeDBConnection($conn);

echo "</body></html>";
?>
