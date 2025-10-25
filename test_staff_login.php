<?php
require_once 'config/config.php';

echo "<!DOCTYPE html><html><head><title>Test Staff Login</title>";
echo "<style>body{font-family:Arial;margin:20px;background:#f5f5f5;}";
echo "h2{background:#2196F3;color:white;padding:15px;}";
echo ".success{background:#e8f5e9;padding:15px;border-left:4px solid #4caf50;margin:10px 0;}";
echo ".error{background:#ffebee;padding:15px;border-left:4px solid #f44336;margin:10px 0;}";
echo ".info{background:#e3f2fd;padding:15px;border-left:4px solid #2196F3;margin:10px 0;}";
echo "table{width:100%;border-collapse:collapse;background:white;margin:10px 0;}";
echo "th,td{padding:12px;border:1px solid #ddd;text-align:left;}";
echo "th{background:#2196F3;color:white;}</style></head><body>";

echo "<h2>🔍 Staff Login Diagnostic</h2>";

$conn = getDBConnection();

// Test 1: Check if staff1 user exists
echo "<h3>Test 1: Check if staff1 exists</h3>";
$result = $conn->query("SELECT * FROM Users WHERE username = 'staff1'");

if ($result->num_rows > 0) {
    $staff = $result->fetch_assoc();
    echo "<div class='success'>✅ staff1 user exists!</div>";
    echo "<table>";
    echo "<tr><th>Field</th><th>Value</th></tr>";
    echo "<tr><td>User ID</td><td>{$staff['user_id']}</td></tr>";
    echo "<tr><td>Username</td><td>{$staff['username']}</td></tr>";
    echo "<tr><td>User Type</td><td><strong>{$staff['user_type']}</strong></td></tr>";
    echo "<tr><td>First Name</td><td>{$staff['first_name']}</td></tr>";
    echo "<tr><td>Last Name</td><td>{$staff['last_name']}</td></tr>";
    echo "<tr><td>Email</td><td>{$staff['email']}</td></tr>";
    echo "</table>";
    
    // Test 2: Check password
    echo "<h3>Test 2: Check Password Hash</h3>";
    $test_password = "password123";
    if (password_verify($test_password, $staff['password_hash'])) {
        echo "<div class='success'>✅ Password 'password123' is CORRECT!</div>";
    } else {
        echo "<div class='error'>❌ Password 'password123' does NOT match!</div>";
        echo "<div class='info'>Current hash: " . substr($staff['password_hash'], 0, 50) . "...</div>";
        
        // Fix password
        if (isset($_POST['fix_password'])) {
            $new_hash = password_hash($test_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE Users SET password_hash = ? WHERE username = 'staff1'");
            $stmt->bind_param("s", $new_hash);
            if ($stmt->execute()) {
                echo "<div class='success'>✅ Password reset successfully! Please refresh the page.</div>";
                echo "<meta http-equiv='refresh' content='2'>";
            }
            $stmt->close();
        } else {
            echo "<form method='POST'><button type='submit' name='fix_password' style='padding:10px 20px;background:#f44336;color:white;border:none;border-radius:4px;cursor:pointer;'>🔧 Fix Password</button></form>";
        }
    }
    
    // Test 3: Check crew assignment
    echo "<h3>Test 3: Check Crew Assignment</h3>";
    $crew_check = $conn->query("SELECT cm.*, rc.crew_name FROM Crew_Members cm JOIN Repair_Crews rc ON cm.crew_id = rc.crew_id WHERE cm.user_id = {$staff['user_id']}");
    
    if ($crew_check->num_rows > 0) {
        $crew = $crew_check->fetch_assoc();
        echo "<div class='success'>✅ staff1 is assigned to a crew!</div>";
        echo "<div class='info'><strong>Crew:</strong> {$crew['crew_name']} (ID: {$crew['crew_id']})</div>";
    } else {
        echo "<div class='error'>⚠️ staff1 is NOT assigned to any crew</div>";
        echo "<div class='info'>This is OK - staff can still login, but won't see work orders until assigned.</div>";
        
        // Check if crews exist
        $crews = $conn->query("SELECT * FROM Repair_Crews LIMIT 1");
        if ($crews->num_rows > 0) {
            if (isset($_POST['assign_crew'])) {
                $crew = $crews->fetch_assoc();
                $conn->query("INSERT INTO Crew_Members (crew_id, user_id) VALUES ({$crew['crew_id']}, {$staff['user_id']})");
                echo "<div class='success'>✅ Assigned staff1 to crew! Please refresh.</div>";
                echo "<meta http-equiv='refresh' content='2'>";
            } else {
                echo "<form method='POST'><button type='submit' name='assign_crew' style='padding:10px 20px;background:#4CAF50;color:white;border:none;border-radius:4px;cursor:pointer;'>🔗 Assign to First Crew</button></form>";
            }
        }
    }
    
    // Test 4: Simulate login
    echo "<h3>Test 4: Login Simulation</h3>";
    echo "<div class='info'>";
    echo "<strong>Login Credentials:</strong><br>";
    echo "URL: <code>http://localhost:8080/road/auth/login.php</code><br>";
    echo "Username: <code>staff1</code><br>";
    echo "Password: <code>password123</code><br>";
    echo "</div>";
    
    echo "<a href='auth/login.php' style='text-decoration:none;'>";
    echo "<button style='padding:10px 20px;background:#2196F3;color:white;border:none;border-radius:4px;cursor:pointer;'>🔐 Go to Login Page</button>";
    echo "</a>";
    
} else {
    echo "<div class='error'>❌ staff1 user does NOT exist!</div>";
    echo "<div class='info'>You need to run install_sample_data.php to create the staff1 user.</div>";
    echo "<a href='install_sample_data.php'><button style='padding:10px 20px;background:#4CAF50;color:white;border:none;border-radius:4px;cursor:pointer;'>📦 Install Sample Data</button></a>";
}

// Show all users
echo "<h3>All Users in System</h3>";
$all_users = $conn->query("SELECT username, user_type, first_name, last_name FROM Users ORDER BY user_type, username");
echo "<table>";
echo "<tr><th>Username</th><th>Type</th><th>Name</th></tr>";
while ($user = $all_users->fetch_assoc()) {
    echo "<tr><td><strong>{$user['username']}</strong></td><td>{$user['user_type']}</td><td>{$user['first_name']} {$user['last_name']}</td></tr>";
}
echo "</table>";

closeDBConnection($conn);

echo "</body></html>";
?>
