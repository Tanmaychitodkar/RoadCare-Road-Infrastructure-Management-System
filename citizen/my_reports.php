<?php
$pageTitle = "My Reports";
require_once __DIR__ . '/../config/config.php';
requireLogin();

if (!isCitizen()) {
    showError('Access denied.');
    redirect(SITE_URL . 'dashboard.php');
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get all reports for the user
$stmt = $conn->prepare("
    SELECT r.*, it.issue_type_name, s.status_name, l.address, l.district_ward 
    FROM Reports r 
    JOIN IssueTypes it ON r.issue_type_id = it.issue_type_id 
    JOIN Statuses s ON r.status_id = s.status_id 
    LEFT JOIN Locations l ON r.report_id = l.report_id 
    WHERE r.user_id = ? 
    ORDER BY r.submitted_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$reports = $stmt->get_result();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="fas fa-list"></i> My Reports</h1>
    <a href="report.php" class="btn btn-primary">
        <i class="fas fa-plus-circle"></i> New Report
    </a>
</div>

<div class="card">
    <div class="card-body">
        <?php if ($reports->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Report ID</th>
                            <th>Issue Type</th>
                            <th>Location</th>
                            <th>Severity</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($report = $reports->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $report['report_id']; ?></strong></td>
                                <td>
                                    <i class="fas fa-exclamation-triangle text-warning"></i>
                                    <?php echo htmlspecialchars($report['issue_type_name']); ?>
                                </td>
                                <td>
                                    <?php if ($report['address']): ?>
                                        <small><?php echo htmlspecialchars($report['address']); ?></small>
                                        <?php if ($report['district_ward']): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($report['district_ward']); ?></small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="severity-badge severity-<?php 
                                        echo $report['severity'] <= 3 ? 'low' : ($report['severity'] <= 6 ? 'medium' : 'high'); 
                                    ?>">
                                        <?php echo $report['severity']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    // 🔒 CITIZEN VIEW: Show "Resolved" as "In Progress" 
                                    // Citizens only see "Closed" after admin verification
                                    $citizen_visible_status = $report['status_name'];
                                    if ($report['status_name'] === 'Resolved') {
                                        $citizen_visible_status = 'In Progress';
                                    }
                                    
                                    $badge_color = 'info'; // default
                                    if ($citizen_visible_status === 'Closed') {
                                        $badge_color = 'secondary';
                                    } elseif ($citizen_visible_status === 'In Progress') {
                                        $badge_color = 'warning';
                                    } elseif ($citizen_visible_status === 'Rejected') {
                                        $badge_color = 'danger';
                                    } elseif ($citizen_visible_status === 'Submitted') {
                                        $badge_color = 'info';
                                    }
                                    ?>
                                    <span class="badge bg-<?php echo $badge_color; ?>">
                                        <?php echo htmlspecialchars($citizen_visible_status); ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?php echo date('M d, Y', strtotime($report['submitted_at'])); ?></small>
                                    <br>
                                    <small class="text-muted"><?php echo date('h:i A', strtotime($report['submitted_at'])); ?></small>
                                </td>
                                <td class="table-actions">
                                    <a href="view_report.php?id=<?php echo $report['report_id']; ?>" class="btn btn-sm btn-primary" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">No Reports Yet</h4>
                <p class="text-muted">You haven't submitted any reports yet.</p>
                <a href="report.php" class="btn btn-primary">
                    <i class="fas fa-plus-circle"></i> Submit Your First Report
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>
