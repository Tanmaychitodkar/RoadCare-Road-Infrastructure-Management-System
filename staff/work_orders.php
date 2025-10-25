<?php
$pageTitle = "Work Orders - Staff";
require_once __DIR__ . '/../config/config.php';
requireStaff();

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get assigned work orders
$stmt = $conn->prepare("
    SELECT wo.*, r.description, r.severity, it.issue_type_name, s.status_name, 
           l.address, l.district_ward, l.latitude, l.longitude, rc.crew_name
    FROM Work_Orders wo
    JOIN Reports r ON wo.report_id = r.report_id
    JOIN IssueTypes it ON r.issue_type_id = it.issue_type_id
    JOIN Statuses s ON wo.status_id = s.status_id
    LEFT JOIN Locations l ON r.report_id = l.report_id
    LEFT JOIN Repair_Crews rc ON wo.crew_id = rc.crew_id
    JOIN Crew_Members cm ON wo.crew_id = cm.crew_id
    WHERE cm.user_id = ?
    ORDER BY wo.start_date DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$work_orders = $stmt->get_result();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="fas fa-tasks"></i> My Work Orders</h1>
</div>

<div class="card">
    <div class="card-body">
        <?php if ($work_orders->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>WO ID</th>
                            <th>Issue Type</th>
                            <th>Location</th>
                            <th>Severity</th>
                            <th>Status</th>
                            <th>Start Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($wo = $work_orders->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $wo['work_order_id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($wo['issue_type_name']); ?></td>
                                <td>
                                    <?php if ($wo['address']): ?>
                                        <small><?php echo htmlspecialchars(substr($wo['address'], 0, 30)) . (strlen($wo['address']) > 30 ? '...' : ''); ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="severity-badge severity-<?php 
                                        echo $wo['severity'] <= 3 ? 'low' : ($wo['severity'] <= 6 ? 'medium' : 'high'); 
                                    ?>">
                                        <?php echo $wo['severity']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $wo['status_name'] === 'Resolved' ? 'success' : 
                                            ($wo['status_name'] === 'In Progress' ? 'warning' : 'info'); 
                                    ?>">
                                        <?php echo htmlspecialchars($wo['status_name']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo $wo['start_date'] ? date('M d, Y', strtotime($wo['start_date'])) : 'Not started'; ?>
                                </td>
                                <td class="table-actions">
                                    <a href="view_work_order.php?id=<?php echo $wo['work_order_id']; ?>" class="btn btn-sm btn-primary" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="update_work_order.php?id=<?php echo $wo['work_order_id']; ?>" class="btn btn-sm btn-warning" title="Update">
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
                <h4 class="text-muted">No Work Orders Assigned</h4>
                <p class="text-muted">You don't have any work orders assigned yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>
