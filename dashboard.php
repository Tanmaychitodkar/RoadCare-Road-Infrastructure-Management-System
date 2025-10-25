<?php
$pageTitle = "Dashboard";
require_once __DIR__ . '/config/config.php';
requireLogin();

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Get statistics based on user type
if ($user_type === 'citizen') {
    // Citizen statistics
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM Reports WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $total_reports = $stmt->get_result()->fetch_assoc()['total'];
    
    // 🔒 Pending = Submitted only (we don't use "In Review" in our workflow)
    $stmt = $conn->prepare("SELECT COUNT(*) as pending FROM Reports r JOIN Statuses s ON r.status_id = s.status_id WHERE r.user_id = ? AND s.status_name = 'Submitted'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $pending_reports = $stmt->get_result()->fetch_assoc()['pending'];
    
    $stmt = $conn->prepare("SELECT COUNT(*) as resolved FROM Reports r JOIN Statuses s ON r.status_id = s.status_id WHERE r.user_id = ? AND s.status_name = 'Resolved'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $resolved_reports = $stmt->get_result()->fetch_assoc()['resolved'];
    
    // Get recent reports
    $stmt = $conn->prepare("SELECT r.*, it.issue_type_name, s.status_name FROM Reports r JOIN IssueTypes it ON r.issue_type_id = it.issue_type_id JOIN Statuses s ON r.status_id = s.status_id WHERE r.user_id = ? ORDER BY r.submitted_at DESC LIMIT 5");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $recent_reports = $stmt->get_result();
    
} elseif ($user_type === 'admin') {
    // Admin statistics
    $total_reports = $conn->query("SELECT COUNT(*) as total FROM Reports")->fetch_assoc()['total'];
    // 🔒 Pending = Submitted only (we don't use "In Review" in our workflow)
    $pending_reports = $conn->query("SELECT COUNT(*) as pending FROM Reports r JOIN Statuses s ON r.status_id = s.status_id WHERE s.status_name = 'Submitted'")->fetch_assoc()['pending'];
    $in_progress = $conn->query("SELECT COUNT(*) as progress FROM Reports r JOIN Statuses s ON r.status_id = s.status_id WHERE s.status_name = 'In Progress'")->fetch_assoc()['progress'];
    $resolved_reports = $conn->query("SELECT COUNT(*) as resolved FROM Reports r JOIN Statuses s ON r.status_id = s.status_id WHERE s.status_name = 'Resolved'")->fetch_assoc()['resolved'];
    $total_users = $conn->query("SELECT COUNT(*) as total FROM Users")->fetch_assoc()['total'];
    $total_crews = $conn->query("SELECT COUNT(*) as total FROM Repair_Crews")->fetch_assoc()['total'];
    
    // Get recent reports
    $recent_reports = $conn->query("SELECT r.*, it.issue_type_name, s.status_name, u.username FROM Reports r JOIN IssueTypes it ON r.issue_type_id = it.issue_type_id JOIN Statuses s ON r.status_id = s.status_id JOIN Users u ON r.user_id = u.user_id ORDER BY r.submitted_at DESC LIMIT 10");
    
} elseif ($user_type === 'staff') {
    // Staff statistics
    // First check if staff is assigned to any crew
    $stmt = $conn->prepare("SELECT COUNT(*) as crew_count FROM Crew_Members WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $is_assigned = $stmt->get_result()->fetch_assoc()['crew_count'] > 0;
    $stmt->close();
    
    if ($is_assigned) {
        // Staff is assigned to crew - get work orders
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM Work_Orders wo JOIN Crew_Members cm ON wo.crew_id = cm.crew_id WHERE cm.user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $total_work_orders = $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();
        
        $stmt = $conn->prepare("SELECT COUNT(*) as progress FROM Work_Orders wo JOIN Crew_Members cm ON wo.crew_id = cm.crew_id JOIN Statuses s ON wo.status_id = s.status_id WHERE cm.user_id = ? AND s.status_name = 'In Progress'");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $in_progress = $stmt->get_result()->fetch_assoc()['progress'];
        $stmt->close();
        
        // Get assigned work orders
        $stmt = $conn->prepare("SELECT wo.*, r.description, it.issue_type_name, s.status_name, l.address FROM Work_Orders wo JOIN Reports r ON wo.report_id = r.report_id JOIN IssueTypes it ON r.issue_type_id = it.issue_type_id JOIN Statuses s ON wo.status_id = s.status_id LEFT JOIN Locations l ON r.report_id = l.report_id JOIN Crew_Members cm ON wo.crew_id = cm.crew_id WHERE cm.user_id = ? ORDER BY wo.start_date DESC LIMIT 10");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $work_orders = $stmt->get_result();
        $stmt->close();
    } else {
        // Staff not assigned to any crew yet
        $total_work_orders = 0;
        $in_progress = 0;
        $work_orders = null;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="mb-4">
    <i class="fas fa-tachometer-alt"></i> Dashboard
    <small class="text-muted">Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?>!</small>
</h1>

<?php if ($user_type === 'citizen'): ?>
    <!-- Citizen Dashboard -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Reports</h6>
                            <h2 class="mb-0"><?php echo $total_reports; ?></h2>
                        </div>
                        <i class="fas fa-clipboard-list stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card stat-card warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Pending</h6>
                            <h2 class="mb-0"><?php echo $pending_reports; ?></h2>
                        </div>
                        <i class="fas fa-clock stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card stat-card success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Resolved</h6>
                            <h2 class="mb-0"><?php echo $resolved_reports; ?></h2>
                        </div>
                        <i class="fas fa-check-circle stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-12 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-history"></i> Recent Reports</h5>
                    <a href="citizen/my_reports.php" class="btn btn-light btn-sm">View All</a>
                </div>
                <div class="card-body">
                    <?php if ($recent_reports->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Issue Type</th>
                                        <th>Severity</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($report = $recent_reports->fetch_assoc()): ?>
                                        <tr>
                                            <td>#<?php echo $report['report_id']; ?></td>
                                            <td><?php echo htmlspecialchars($report['issue_type_name']); ?></td>
                                            <td>
                                                <span class="severity-badge severity-<?php 
                                                    echo $report['severity'] <= 3 ? 'low' : ($report['severity'] <= 6 ? 'medium' : 'high'); 
                                                ?>">
                                                    <?php echo $report['severity']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $report['status_name'] === 'Resolved' ? 'success' : 
                                                        ($report['status_name'] === 'In Progress' ? 'warning' : 'info'); 
                                                ?>">
                                                    <?php echo htmlspecialchars($report['status_name']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($report['submitted_at'])); ?></td>
                                            <td>
                                                <a href="citizen/view_report.php?id=<?php echo $report['report_id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-muted">No reports yet. <a href="citizen/report.php">Submit your first report</a></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
<?php elseif ($user_type === 'admin'): ?>
    <!-- Admin Dashboard -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Reports</h6>
                            <h2 class="mb-0"><?php echo $total_reports; ?></h2>
                        </div>
                        <i class="fas fa-clipboard-list stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Pending</h6>
                            <h2 class="mb-0"><?php echo $pending_reports; ?></h2>
                        </div>
                        <i class="fas fa-clock stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card info">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">In Progress</h6>
                            <h2 class="mb-0"><?php echo $in_progress; ?></h2>
                        </div>
                        <i class="fas fa-spinner stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Resolved</h6>
                            <h2 class="mb-0"><?php echo $resolved_reports; ?></h2>
                        </div>
                        <i class="fas fa-check-circle stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Users</h6>
                            <h2 class="mb-0"><?php echo $total_users; ?></h2>
                        </div>
                        <i class="fas fa-users stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Repair Crews</h6>
                            <h2 class="mb-0"><?php echo $total_crews; ?></h2>
                        </div>
                        <i class="fas fa-user-hard-hat stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="fas fa-clipboard-list"></i> Recent Reports</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Issue Type</th>
                            <th>Severity</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($report = $recent_reports->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $report['report_id']; ?></td>
                                <td><?php echo htmlspecialchars($report['username']); ?></td>
                                <td><?php echo htmlspecialchars($report['issue_type_name']); ?></td>
                                <td>
                                    <span class="severity-badge severity-<?php 
                                        echo $report['severity'] <= 3 ? 'low' : ($report['severity'] <= 6 ? 'medium' : 'high'); 
                                    ?>">
                                        <?php echo $report['severity']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $report['status_name'] === 'Resolved' ? 'success' : 
                                            ($report['status_name'] === 'In Progress' ? 'warning' : 'info'); 
                                    ?>">
                                        <?php echo htmlspecialchars($report['status_name']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($report['submitted_at'])); ?></td>
                                <td class="table-actions">
                                    <a href="admin/view_report.php?id=<?php echo $report['report_id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
<?php elseif ($user_type === 'staff'): ?>
    <!-- Staff Dashboard -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Work Orders</h6>
                            <h2 class="mb-0"><?php echo $total_work_orders; ?></h2>
                        </div>
                        <i class="fas fa-tasks stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card stat-card warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">In Progress</h6>
                            <h2 class="mb-0"><?php echo $in_progress; ?></h2>
                        </div>
                        <i class="fas fa-spinner stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="fas fa-tasks"></i> Assigned Work Orders</h5>
        </div>
        <div class="card-body">
            <?php if (!$is_assigned): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Not Assigned to Crew</strong><br>
                    You are not currently assigned to any repair crew. Please contact your administrator to be added to a crew.
                </div>
            <?php elseif ($work_orders && $work_orders->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Issue Type</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Start Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($wo = $work_orders->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $wo['work_order_id']; ?></td>
                                    <td><?php echo htmlspecialchars($wo['issue_type_name']); ?></td>
                                    <td><?php echo htmlspecialchars($wo['address'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $wo['status_name'] === 'Resolved' ? 'success' : 
                                                ($wo['status_name'] === 'In Progress' ? 'warning' : 'info'); 
                                        ?>">
                                            <?php echo htmlspecialchars($wo['status_name']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $wo['start_date'] ? date('M d, Y', strtotime($wo['start_date'])) : 'Not started'; ?></td>
                                    <td>
                                        <a href="staff/view_work_order.php?id=<?php echo $wo['work_order_id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-center text-muted">No work orders assigned yet.</p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/includes/footer.php';
?>
