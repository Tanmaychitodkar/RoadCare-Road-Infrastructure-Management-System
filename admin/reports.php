<?php
$pageTitle = "All Reports - Admin";
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$conn = getDBConnection();

// Get filter parameters
$status_filter = isset($_GET['status']) ? intval($_GET['status']) : 0;
$issue_filter = isset($_GET['issue']) ? intval($_GET['issue']) : 0;

// Build query
$query = "SELECT r.*, it.issue_type_name, s.status_name, u.username, l.address 
          FROM Reports r 
          JOIN IssueTypes it ON r.issue_type_id = it.issue_type_id 
          JOIN Statuses s ON r.status_id = s.status_id 
          JOIN Users u ON r.user_id = u.user_id 
          LEFT JOIN Locations l ON r.report_id = l.report_id 
          WHERE 1=1";

if ($status_filter > 0) {
    $query .= " AND r.status_id = " . $status_filter;
}
if ($issue_filter > 0) {
    $query .= " AND r.issue_type_id = " . $issue_filter;
}

$query .= " ORDER BY r.submitted_at DESC";
$reports = $conn->query($query);

// Get filters data
$statuses = $conn->query("SELECT * FROM Statuses ORDER BY status_name");
$issue_types = $conn->query("SELECT * FROM IssueTypes ORDER BY issue_type_name");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="fas fa-clipboard-list"></i> All Reports</h1>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <label for="status" class="form-label">Filter by Status</label>
                <select class="form-select" id="status" name="status" onchange="this.form.submit()">
                    <option value="0">All Statuses</option>
                    <?php 
                    // 🔒 Only show statuses that are actually used in our workflow
                    $allowed_statuses = ['Submitted', 'In Progress', 'Resolved', 'Closed', 'Rejected'];
                    
                    while ($status = $statuses->fetch_assoc()): 
                        // Skip "In Review" - not used in our workflow
                        if (!in_array($status['status_name'], $allowed_statuses)) {
                            continue;
                        }
                    ?>
                        <option value="<?php echo $status['status_id']; ?>" <?php echo $status_filter == $status['status_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($status['status_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="issue" class="form-label">Filter by Issue Type</label>
                <select class="form-select" id="issue" name="issue" onchange="this.form.submit()">
                    <option value="0">All Issue Types</option>
                    <?php while ($issue = $issue_types->fetch_assoc()): ?>
                        <option value="<?php echo $issue['issue_type_id']; ?>" <?php echo $issue_filter == $issue['issue_type_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($issue['issue_type_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <a href="reports.php" class="btn btn-secondary">Clear Filters</a>
            </div>
        </form>
    </div>
</div>

<!-- Reports Table -->
<div class="card">
    <div class="card-body">
        <?php if ($reports->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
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
                                <td><?php echo htmlspecialchars($report['username']); ?></td>
                                <td><?php echo htmlspecialchars($report['issue_type_name']); ?></td>
                                <td>
                                    <?php if ($report['address']): ?>
                                        <small><?php echo htmlspecialchars(substr($report['address'], 0, 30)) . (strlen($report['address']) > 30 ? '...' : ''); ?></small>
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
                                    <span class="badge bg-<?php 
                                        echo $report['status_name'] === 'Resolved' ? 'success' : 
                                            ($report['status_name'] === 'Closed' ? 'secondary' :
                                            ($report['status_name'] === 'In Progress' ? 'warning' : 
                                            ($report['status_name'] === 'Rejected' ? 'danger' : 'info'))); 
                                    ?>">
                                        <?php echo htmlspecialchars($report['status_name']); ?>
                                    </span>
                                </td>
                                <td><small><?php echo date('M d, Y', strtotime($report['submitted_at'])); ?></small></td>
                                <td class="table-actions">
                                    <a href="view_report.php?id=<?php echo $report['report_id']; ?>" class="btn btn-sm btn-primary" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit_report.php?id=<?php echo $report['report_id']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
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
                <h4 class="text-muted">No Reports Found</h4>
                <p class="text-muted">No reports match your current filters.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>
