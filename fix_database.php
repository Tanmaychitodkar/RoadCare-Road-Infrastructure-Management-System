<?php
// Password Hash Generator and Database Fixer
// This script will help you reset passwords and add sample users

require_once 'config/config.php';

echo "<h2>🔧 RoadCare Database Fixer</h2>";
echo "<hr>";

// Generate correct password hash
$password = "password123";
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h3>✅ Generated Password Hash</h3>";
echo "Password: <strong>password123</strong><br>";
echo "Hash: <code>$hash</code><br>";
echo "<hr>";

// Connect to database
try {
    $conn = getDBConnection();
    echo "<h3>✅ Database Connected</h3>";
    
    // Check if users exist
    $result = $conn->query("SELECT username, user_type FROM Users");
    $existing_users = [];
    
    if ($result && $result->num_rows > 0) {
        echo "<h4>Existing Users:</h4>";
        echo "<ul>";
        while ($row = $result->fetch_assoc()) {
            $existing_users[] = $row['username'];
            echo "<li><strong>{$row['username']}</strong> ({$row['user_type']})</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>No users found in database.</p>";
    }
    
    echo "<hr>";
    
    // Option 1: Update existing admin user password
    echo "<h3>Option 1: Reset Admin Password</h3>";
    
    if (in_array('admin', $existing_users)) {
        $update_stmt = $conn->prepare("UPDATE Users SET password_hash = ? WHERE username = 'admin'");
        $update_stmt->bind_param("s", $hash);
        
        if ($update_stmt->execute()) {
            echo "✅ <strong>Admin password reset successfully!</strong><br>";
            echo "Username: <strong>admin</strong><br>";
            echo "Password: <strong>password123</strong><br>";
        } else {
            echo "❌ Failed to update admin password<br>";
        }
        $update_stmt->close();
    } else {
        echo "⚠️ Admin user not found. Creating new admin user...<br>";
        
        $insert_stmt = $conn->prepare("INSERT INTO Users (username, password_hash, user_type, first_name, last_name, email, phone_number) VALUES (?, ?, 'admin', 'Admin', 'User', 'admin@roadcare.com', '9876543210')");
        $username = 'admin';
        $insert_stmt->bind_param("ss", $username, $hash);
        
        if ($insert_stmt->execute()) {
            echo "✅ <strong>Admin user created successfully!</strong><br>";
            echo "Username: <strong>admin</strong><br>";
            echo "Password: <strong>password123</strong><br>";
        } else {
            echo "❌ Failed to create admin user: " . $conn->error . "<br>";
        }
        $insert_stmt->close();
    }
    
    echo "<hr>";
    
    // Option 2: Reset all sample users
    echo "<h3>Option 2: Create/Reset All Sample Users</h3>";
    echo "<form method='POST' action=''>";
    echo "<button type='submit' name='reset_all' style='padding: 10px 20px; background: #f44336; color: white; border: none; border-radius: 4px; cursor: pointer;'>Reset All Sample Users</button>";
    echo "</form>";
    
    if (isset($_POST['reset_all'])) {
        echo "<br>";
        
        // Delete existing sample users (except manually created ones)
        $sample_usernames = ['admin', 'john_doe', 'jane_smith', 'staff1'];
        
        foreach ($sample_usernames as $username) {
            $conn->query("DELETE FROM Users WHERE username = '$username'");
        }
        
        // Insert sample users with correct password hash
        $users = [
            ['admin', 'admin', 'Admin', 'User', 'admin@roadcare.com', '9876543210'],
            ['john_doe', 'citizen', 'John', 'Doe', 'john@example.com', '9876543211'],
            ['jane_smith', 'citizen', 'Jane', 'Smith', 'jane@example.com', '9876543212'],
            ['staff1', 'staff', 'Bob', 'Worker', 'bob@roadcare.com', '9876543213']
        ];
        
        $success_count = 0;
        foreach ($users as $user) {
            $stmt = $conn->prepare("INSERT INTO Users (username, password_hash, user_type, first_name, last_name, email, phone_number) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $user[0], $hash, $user[1], $user[2], $user[3], $user[4], $user[5]);
            
            if ($stmt->execute()) {
                echo "✅ Created user: <strong>{$user[0]}</strong> ({$user[1]})<br>";
                $success_count++;
            } else {
                echo "❌ Failed to create user: {$user[0]}<br>";
            }
            $stmt->close();
        }
        
        echo "<br><strong>✅ Created $success_count sample users!</strong><br>";
        echo "<p><a href='fix_database.php'>Refresh Page</a></p>";
    }
    
    echo "<hr>";
    
    // Option 3: Reset your manually created user (ajay)
    echo "<h3>Option 3: Reset Your User Password (ajay)</h3>";
    
    if (in_array('ajay', $existing_users)) {
        echo "<form method='POST' action=''>";
        echo "<button type='submit' name='reset_ajay' style='padding: 10px 20px; background: #2196F3; color: white; border: none; border-radius: 4px; cursor: pointer;'>Reset Ajay's Password to 'password123'</button>";
        echo "</form>";
        
        if (isset($_POST['reset_ajay'])) {
            $update_stmt = $conn->prepare("UPDATE Users SET password_hash = ? WHERE username = 'ajay'");
            $update_stmt->bind_param("s", $hash);
            
            if ($update_stmt->execute()) {
                echo "<br>✅ <strong>Ajay's password reset successfully!</strong><br>";
                echo "Username: <strong>ajay</strong><br>";
                echo "Password: <strong>password123</strong><br>";
            }
            $update_stmt->close();
        }
    } else {
        echo "⚠️ User 'ajay' not found in database.<br>";
    }
    
    echo "<hr>";
    
    // Check statuses and issue types
    echo "<h3>Check Required Data</h3>";
    
    $status_count = $conn->query("SELECT COUNT(*) as count FROM Statuses")->fetch_assoc()['count'];
    $issue_count = $conn->query("SELECT COUNT(*) as count FROM IssueTypes")->fetch_assoc()['count'];
    $crew_count = $conn->query("SELECT COUNT(*) as count FROM Repair_Crews")->fetch_assoc()['count'];
    
    echo "Statuses: <strong>$status_count</strong> " . ($status_count >= 6 ? "✅" : "❌") . "<br>";
    echo "Issue Types: <strong>$issue_count</strong> " . ($issue_count >= 6 ? "✅" : "❌") . "<br>";
    echo "Repair Crews: <strong>$crew_count</strong> " . ($crew_count >= 1 ? "✅" : "⚠️") . "<br>";
    
    if ($status_count == 0 || $issue_count == 0) {
        echo "<br><strong>⚠️ Missing required data! Please import database/roadcare.sql</strong><br>";
    }
    
    echo "<hr>";
    
    // Final status
    echo "<h3>🎯 Current Status</h3>";
    $total_users = $conn->query("SELECT COUNT(*) as count FROM Users")->fetch_assoc()['count'];
    echo "<div style='background: #e8f5e9; padding: 15px; border-left: 4px solid #4caf50;'>";
    echo "<strong>Total Users: $total_users</strong><br><br>";
    echo "<strong>Try logging in with:</strong><br>";
    echo "Username: <strong>admin</strong><br>";
    echo "Password: <strong>password123</strong><br><br>";
    echo "Or<br><br>";
    echo "Username: <strong>ajay</strong><br>";
    echo "Password: <strong>password123</strong> (if you reset it above)<br>";
    echo "</div>";
    
    closeDBConnection($conn);
    
} catch (Exception $e) {
    echo "<div style='background: #ffebee; padding: 15px; border-left: 4px solid #f44336;'>";
    echo "❌ Error: " . $e->getMessage();
    echo "</div>";
}

echo "<br><br>";
echo "<a href='index.php' style='display: inline-block; padding: 10px 20px; background: #4CAF50; color: white; text-decoration: none; border-radius: 4px;'>Go to Homepage</a> ";
echo "<a href='auth/login.php' style='display: inline-block; padding: 10px 20px; background: #2196F3; color: white; text-decoration: none; border-radius: 4px;'>Go to Login</a>";
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
    h2 { color: #333; background: #4CAF50; color: white; padding: 15px; margin: -20px -20px 20px -20px; }
    h3 { color: #2196F3; border-bottom: 2px solid #2196F3; padding-bottom: 5px; }
    h4 { color: #666; }
    hr { border: none; border-top: 1px solid #ddd; margin: 20px 0; }
    code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
    ul { line-height: 2; }
</style>
