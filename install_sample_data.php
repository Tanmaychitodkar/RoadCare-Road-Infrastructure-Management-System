<?php
// Quick Sample Data Installer
require_once 'config/config.php';

echo "<!DOCTYPE html><html><head><title>Install Sample Data</title>";
echo "<style>body{font-family:Arial;margin:20px;background:#f5f5f5;}";
echo "h2{background:#4CAF50;color:white;padding:15px;margin:-20px -20px 20px;}";
echo ".success{background:#e8f5e9;padding:15px;border-left:4px solid #4caf50;margin:10px 0;}";
echo ".error{background:#ffebee;padding:15px;border-left:4px solid #f44336;margin:10px 0;}";
echo ".info{background:#e3f2fd;padding:15px;border-left:4px solid #2196F3;margin:10px 0;}";
echo "button{padding:12px 24px;background:#2196F3;color:white;border:none;border-radius:4px;cursor:pointer;font-size:16px;}";
echo "button:hover{background:#1976D2;}</style></head><body>";

echo "<h2>🚀 Install Sample Data for RoadCare</h2>";

$conn = getDBConnection();

// Generate password hash
$password = "password123";
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<div class='info'><strong>Default Password for all users:</strong> password123</div>";

// Check what's currently in database
$current_users = $conn->query("SELECT username, user_type, email FROM Users ORDER BY user_id");
echo "<h3>📋 Current Users in Database:</h3>";
echo "<table border='1' cellpadding='10' style='border-collapse:collapse;background:white;'>";
echo "<tr style='background:#2196F3;color:white;'><th>Username</th><th>Type</th><th>Email</th></tr>";
while ($user = $current_users->fetch_assoc()) {
    echo "<tr><td><strong>{$user['username']}</strong></td><td>{$user['user_type']}</td><td>{$user['email']}</td></tr>";
}
echo "</table><br>";

// Button to add sample users
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_users'])) {
    
    echo "<h3>🔧 Adding Sample Users...</h3>";
    
    // Sample users to add (only if they don't exist)
    $sample_users = [
        ['john_doe', 'citizen', 'John', 'Doe', 'john@example.com', '9876543211'],
        ['jane_smith', 'citizen', 'Jane', 'Smith', 'jane@example.com', '9876543212'],
        ['staff1', 'staff', 'Bob', 'Worker', 'bob@roadcare.com', '9876543213']
    ];
    
    $added = 0;
    $skipped = 0;
    
    foreach ($sample_users as $user) {
        // Check if user already exists
        $check = $conn->prepare("SELECT user_id FROM Users WHERE username = ? OR email = ?");
        $check->bind_param("ss", $user[0], $user[4]);
        $check->execute();
        
        if ($check->get_result()->num_rows > 0) {
            echo "<div class='info'>⚠️ User <strong>{$user[0]}</strong> already exists - skipping</div>";
            $skipped++;
        } else {
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO Users (username, password_hash, user_type, first_name, last_name, email, phone_number) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $user[0], $hash, $user[1], $user[2], $user[3], $user[4], $user[5]);
            
            if ($stmt->execute()) {
                echo "<div class='success'>✅ Created user: <strong>{$user[0]}</strong> ({$user[1]}) - Email: {$user[4]}</div>";
                $added++;
            } else {
                echo "<div class='error'>❌ Failed to create user: {$user[0]} - Error: " . $conn->error . "</div>";
            }
            $stmt->close();
        }
        $check->close();
    }
    
    echo "<br><div class='success'><strong>✅ Summary:</strong><br>";
    echo "Added: $added users<br>";
    echo "Skipped (already exist): $skipped users</div>";
    
    // Add sample data for other tables
    echo "<h3>📦 Adding Other Sample Data...</h3>";
    
    // Check and add Statuses
    $status_count = $conn->query("SELECT COUNT(*) as cnt FROM Statuses")->fetch_assoc()['cnt'];
    if ($status_count == 0) {
        $statuses = ['Submitted', 'In Review', 'In Progress', 'Resolved', 'Closed', 'Rejected'];
        foreach ($statuses as $status) {
            $conn->query("INSERT INTO Statuses (status_name) VALUES ('$status')");
        }
        echo "<div class='success'>✅ Added 6 status types</div>";
    } else {
        echo "<div class='info'>⚠️ Statuses already exist ($status_count found)</div>";
    }
    
    // Check and add Issue Types
    $issue_count = $conn->query("SELECT COUNT(*) as cnt FROM IssueTypes")->fetch_assoc()['cnt'];
    if ($issue_count == 0) {
        $issues = ['Pothole', 'Streetlight Issue', 'Road Crack', 'Flooding', 'Sign Damage', 'Garbage'];
        foreach ($issues as $issue) {
            $conn->query("INSERT INTO IssueTypes (issue_type_name) VALUES ('$issue')");
        }
        echo "<div class='success'>✅ Added 6 issue types</div>";
    } else {
        echo "<div class='info'>⚠️ Issue types already exist ($issue_count found)</div>";
    }
    
    // Check and add Repair Crews
    $crew_count = $conn->query("SELECT COUNT(*) as cnt FROM Repair_Crews")->fetch_assoc()['cnt'];
    if ($crew_count == 0) {
        $crews = [
            ['Road Maintenance Crew A', 'Mike Johnson', '9876543220', 'Asphalt mixer, Roller, Jackhammer'],
            ['Emergency Repair Team', 'Sarah Williams', '9876543221', 'Portable lights, Safety cones, Quick-fix materials'],
            ['Infrastructure Team', 'David Brown', '9876543222', 'Crane, Excavator, Cement mixer']
        ];
        
        foreach ($crews as $crew) {
            $stmt = $conn->prepare("INSERT INTO Repair_Crews (crew_name, contact_person, contact_phone, equipment) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $crew[0], $crew[1], $crew[2], $crew[3]);
            $stmt->execute();
            $stmt->close();
        }
        echo "<div class='success'>✅ Added 3 repair crews</div>";
    } else {
        echo "<div class='info'>⚠️ Repair crews already exist ($crew_count found)</div>";
    }
    
    // Link staff1 to crew (if exists)
    $staff_result = $conn->query("SELECT user_id FROM Users WHERE username = 'staff1'");
    if ($staff_result->num_rows > 0) {
        $staff_id = $staff_result->fetch_assoc()['user_id'];
        $crew_result = $conn->query("SELECT crew_id FROM Repair_Crews LIMIT 1");
        if ($crew_result->num_rows > 0) {
            $crew_id = $crew_result->fetch_assoc()['crew_id'];
            
            // Check if already linked
            $check_link = $conn->query("SELECT * FROM Crew_Members WHERE crew_id = $crew_id AND user_id = $staff_id");
            if ($check_link->num_rows == 0) {
                $conn->query("INSERT INTO Crew_Members (crew_id, user_id) VALUES ($crew_id, $staff_id)");
                echo "<div class='success'>✅ Linked staff1 to crew</div>";
            }
        }
    }
    
    echo "<br><a href='install_sample_data.php' style='text-decoration:none;'><button>🔄 Refresh Page</button></a> ";
    echo "<a href='auth/login.php' style='text-decoration:none;'><button style='background:#4CAF50;'>🔐 Go to Login</button></a>";
    
} else {
    // Show button to add users
    echo "<form method='POST'>";
    echo "<button type='submit' name='add_users'>➕ Add Sample Users & Data</button>";
    echo "</form>";
    
    echo "<br><div class='info'><strong>This will add:</strong><br>";
    echo "• john_doe (Citizen)<br>";
    echo "• jane_smith (Citizen)<br>";
    echo "• staff1 (Staff)<br>";
    echo "• Issue types (Pothole, Streetlight, etc.)<br>";
    echo "• Status types (Submitted, In Progress, etc.)<br>";
    echo "• Repair crews<br>";
    echo "<br>All with password: <strong>password123</strong></div>";
}

echo "<hr>";
echo "<h3>🎯 Test Your Login</h3>";
echo "<div class='info'>";
echo "<strong>Try logging in with these credentials:</strong><br><br>";
echo "<strong>Admin:</strong><br>";
echo "Username: <code>admin</code><br>";
echo "Password: <code>password123</code><br><br>";
echo "<strong>Citizen:</strong><br>";
echo "Username: <code>john_doe</code> or <code>jane_smith</code><br>";
echo "Password: <code>password123</code><br><br>";
echo "<strong>Staff:</strong><br>";
echo "Username: <code>staff1</code><br>";
echo "Password: <code>password123</code><br>";
echo "</div>";

echo "<br>";
echo "<a href='index.php' style='text-decoration:none;'><button style='background:#4CAF50;'>🏠 Go to Homepage</button></a> ";
echo "<a href='auth/login.php' style='text-decoration:none;'><button style='background:#2196F3;'>🔐 Go to Login Page</button></a>";

closeDBConnection($conn);

echo "</body></html>";
?>
