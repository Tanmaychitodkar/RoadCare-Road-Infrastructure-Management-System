<?php
// Check Staff User Status
require_once 'config/config.php';

echo "<!DOCTYPE html><html><head><title>Check Staff Status</title>";
echo "<style>body{font-family:Arial;margin:20px;background:#f5f5f5;}";
echo "h2{background:#2196F3;color:white;padding:15px;margin:-20px -20px 20px;}";
echo ".success{background:#e8f5e9;padding:15px;border-left:4px solid #4caf50;margin:10px 0;}";
echo ".error{background:#ffebee;padding:15px;border-left:4px solid #f44336;margin:10px 0;}";
echo ".info{background:#e3f2fd;padding:15px;border-left:4px solid #2196F3;margin:10px 0;}";
echo "table{width:100%;border-collapse:collapse;background:white;margin:10px 0;}";
echo "th,td{padding:12px;border:1px solid #ddd;text-align:left;}";
echo "th{background:#2196F3;color:white;}";
echo "button{padding:10px 20px;background:#4CAF50;color:white;border:none;border-radius:4px;cursor:pointer;margin:5px;}";
echo "button:hover{background:#45a049;}</style></head><body>";

echo "<h2>🔍 Staff User Diagnostic Tool</h2>";

$conn = getDBConnection();

// Check if staff1 exists
echo "<h3>📋 Staff User Information</h3>";
$staff_query = $conn->query("SELECT user_id, username, user_type, first_name, last_name, email FROM Users WHERE user_type = 'staff'");

if ($staff_query->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>User ID</th><th>Username</th><th>Type</th><th>Name</th><th>Email</th><th>Status</th></tr>";
    
    while ($staff = $staff_query->fetch_assoc()) {
        $user_id = $staff['user_id'];
        
        // Check if assigned to crew
        $crew_check = $conn->query("SELECT cm.*, rc.crew_name FROM Crew_Members cm JOIN Repair_Crews rc ON cm.crew_id = rc.crew_id WHERE cm.user_id = $user_id");
        $crew_status = $crew_check->num_rows > 0 ? "✅ Assigned to crew" : "⚠️ Not assigned";
        
        echo "<tr>";
        echo "<td>{$staff['user_id']}</td>";
        echo "<td><strong>{$staff['username']}</strong></td>";
        echo "<td>{$staff['user_type']}</td>";
        echo "<td>{$staff['first_name']} {$staff['last_name']}</td>";
        echo "<td>{$staff['email']}</td>";
        echo "<td>{$crew_status}</td>";
        echo "</tr>";
        
        // Show crew details if assigned
        if ($crew_check->num_rows > 0) {
            $crew = $crew_check->fetch_assoc();
            echo "<tr><td colspan='6' style='background:#f0f0f0;'>";
            echo "👥 <strong>Crew:</strong> {$crew['crew_name']} (ID: {$crew['crew_id']})";
            echo "</td></tr>";
        }
    }
    echo "</table>";
} else {
    echo "<div class='error'>❌ No staff users found in database!</div>";
}

// Check all crews
echo "<h3>👥 Available Repair Crews</h3>";
$crews = $conn->query("SELECT * FROM Repair_Crews");

if ($crews->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>Crew ID</th><th>Crew Name</th><th>Contact Person</th><th>Phone</th><th>Members</th></tr>";
    
    while ($crew = $crews->fetch_assoc()) {
        $crew_id = $crew['crew_id'];
        $members = $conn->query("SELECT u.username, u.first_name, u.last_name FROM Crew_Members cm JOIN Users u ON cm.user_id = u.user_id WHERE cm.crew_id = $crew_id");
        $member_count = $members->num_rows;
        
        echo "<tr>";
        echo "<td>{$crew['crew_id']}</td>";
        echo "<td><strong>{$crew['crew_name']}</strong></td>";
        echo "<td>{$crew['contact_person']}</td>";
        echo "<td>{$crew['contact_phone']}</td>";
        echo "<td>{$member_count} member(s)</td>";
        echo "</tr>";
        
        if ($member_count > 0) {
            echo "<tr><td colspan='5' style='background:#f0f0f0;'>";
            echo "<strong>Members:</strong> ";
            $member_names = [];
            while ($member = $members->fetch_assoc()) {
                $member_names[] = "{$member['first_name']} {$member['last_name']} (@{$member['username']})";
            }
            echo implode(", ", $member_names);
            echo "</td></tr>";
        }
    }
    echo "</table>";
} else {
    echo "<div class='error'>❌ No repair crews found!</div>";
}

// Quick fix button
echo "<h3>🔧 Quick Fixes</h3>";

if (isset($_POST['assign_staff'])) {
    // Try to assign staff1 to first crew
    $staff_result = $conn->query("SELECT user_id FROM Users WHERE username = 'staff1'");
    if ($staff_result->num_rows > 0) {
        $staff_id = $staff_result->fetch_assoc()['user_id'];
        $crew_result = $conn->query("SELECT crew_id FROM Repair_Crews ORDER BY crew_id ASC LIMIT 1");
        
        if ($crew_result->num_rows > 0) {
            $crew_id = $crew_result->fetch_assoc()['crew_id'];
            
            // Check if already assigned
            $check = $conn->query("SELECT * FROM Crew_Members WHERE user_id = $staff_id AND crew_id = $crew_id");
            if ($check->num_rows == 0) {
                $conn->query("INSERT INTO Crew_Members (crew_id, user_id) VALUES ($crew_id, $staff_id)");
                echo "<div class='success'>✅ Successfully assigned staff1 to crew!</div>";
                echo "<meta http-equiv='refresh' content='2'>";
            } else {
                echo "<div class='info'>ℹ️ staff1 is already assigned to this crew.</div>";
            }
        } else {
            echo "<div class='error'>❌ No crews available. Please run install_sample_data.php first.</div>";
        }
    } else {
        echo "<div class='error'>❌ staff1 user not found. Please run install_sample_data.php first.</div>";
    }
}

echo "<form method='POST'>";
echo "<button type='submit' name='assign_staff'>🔗 Assign staff1 to First Available Crew</button>";
echo "</form>";

echo "<br><hr>";
echo "<h3>🧪 Test Login</h3>";
echo "<div class='info'>";
echo "<strong>Staff Login Credentials:</strong><br>";
echo "Username: <code>staff1</code><br>";
echo "Password: <code>password123</code><br>";
echo "</div>";

echo "<a href='auth/login.php'><button style='background:#2196F3;'>🔐 Go to Login Page</button></a> ";
echo "<a href='install_sample_data.php'><button style='background:#FF9800;'>📦 Install Sample Data</button></a> ";
echo "<a href='dashboard.php'><button style='background:#4CAF50;'>📊 Go to Dashboard</button></a>";

closeDBConnection($conn);

echo "</body></html>";
?>
