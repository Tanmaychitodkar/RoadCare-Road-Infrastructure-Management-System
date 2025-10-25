<?php
$pageTitle = "View Crew - Admin";
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$crew_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$conn = getDBConnection();

// Get crew details with member count
$stmt = $conn->prepare("
    SELECT rc.*, COUNT(cm.user_id) as member_count
    FROM Repair_Crews rc
    LEFT JOIN Crew_Members cm ON rc.crew_id = cm.crew_id
    WHERE rc.crew_id = ?
    GROUP BY rc.crew_id
");
$stmt->bind_param("i", $crew_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    showError('Crew not found.');
    redirect(SITE_URL . 'admin/crews.php');
}

$crew = $result->fetch_assoc();

// Get crew members
$members_query = $conn->prepare("
    SELECT u.user_id, u.username, u.first_name, u.last_name, u.email, u.phone_number
    FROM Users u
    JOIN Crew_Members cm ON u.user_id = cm.user_id
    WHERE cm.crew_id = ?
    ORDER BY u.first_name, u.last_name
");
$members_query->bind_param("i", $crew_id);
$members_query->execute();
$members = $members_query->get_result();

// Get work orders assigned to this crew
$work_orders_query = $conn->prepare("
    SELECT wo.work_order_id, wo.report_id, wo.start_date, wo.completion_date, 
           s.status_name, r.severity, it.issue_type_name
    FROM Work_Orders wo
    JOIN Reports r ON wo.report_id = r.report_id
    JOIN Statuses s ON wo.status_id = s.status_id
    JOIN IssueTypes it ON r.issue_type_id = it.issue_type_id
    WHERE wo.crew_id = ?
    ORDER BY wo.work_order_id DESC
    LIMIT 10
");
$work_orders_query->bind_param("i", $crew_id);
$work_orders_query->execute();
$work_orders = $work_orders_query->get_result();

require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="crews.php">Manage Crews</a></li>
        <li class="breadcrumb-item active">Crew #<?php echo $crew_id; ?></li>
    </ol>
</nav>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><i class="fas fa-users-cog"></i> <?php echo htmlspecialchars($crew['crew_name']); ?></h4>
                <div>
                    <a href="edit_crew.php?id=<?php echo $crew_id; ?>" class="btn btn-warning btn-sm">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <a href="manage_crew_members.php?id=<?php echo $crew_id; ?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-users"></i> Manage Members
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Crew ID:</strong>
                        <p><?php echo $crew_id; ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Total Members:</strong>
                        <p><span class="badge bg-info"><?php echo $crew['member_count']; ?> member(s)</span></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Contact Person:</strong>
                        <p><?php echo htmlspecialchars($crew['contact_person']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Contact Phone:</strong>
                        <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($crew['contact_phone']); ?></p>
                    </div>
                </div>
                
                <?php if ($crew['equipment']): ?>
                    <div class="mb-3">
                        <strong>Equipment & Resources:</strong>
                        <p><?php echo nl2br(htmlspecialchars($crew['equipment'])); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-users"></i> Crew Members (<?php echo $crew['member_count']; ?>)</h5>
            </div>
            <div class="card-body">
                <?php if ($members->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Name</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($member = $members->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($member['username']); ?></td>
                                        <td><?php echo htmlspecialchars($member['email']); ?></td>
                                        <td><?php echo htmlspecialchars($member['phone_number'] ?? 'N/A'); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <!-- Custom warning box - stable and permanent -->
                    <div class="p-3 border rounded mb-0" style="background-color: #fff3cd; border-color: #ffc107 !important; border-width: 1px;">
                        <i class="fas fa-exclamation-triangle text-warning"></i>
                        <strong>No Members:</strong> This crew has no staff members assigned yet.
                        <a href="manage_crew_members.php?id=<?php echo $crew_id; ?>" class="text-warning" style="text-decoration: underline;">Add members now</a>.
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0"><i class="fas fa-tasks"></i> Recent Work Orders (Last 10)</h5>
            </div>
            <div class="card-body">
                <?php if ($work_orders->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>WO ID</th>
                                    <th>Issue Type</th>
                                    <th>Status</th>
                                    <th>Severity</th>
                                    <th>Start Date</th>
                                    <th>Completion</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($wo = $work_orders->fetch_assoc()): ?>
                                    <tr>
                                        <td><a href="view_report.php?id=<?php echo $wo['report_id']; ?>">#<?php echo $wo['work_order_id']; ?></a></td>
                                        <td><?php echo htmlspecialchars($wo['issue_type_name']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $wo['status_name'] === 'Resolved' ? 'success' : 
                                                    ($wo['status_name'] === 'In Progress' ? 'warning' : 'info'); 
                                            ?>">
                                                <?php echo $wo['status_name']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $wo['severity']; ?>/10</td>
                                        <td><?php echo $wo['start_date'] ? date('M d, Y', strtotime($wo['start_date'])) : 'N/A'; ?></td>
                                        <td><?php echo $wo['completion_date'] ? date('M d, Y', strtotime($wo['completion_date'])) : 'Pending'; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">No work orders assigned to this crew yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-cog"></i> Actions</h5>
            </div>
            <div class="card-body">
                <a href="edit_crew.php?id=<?php echo $crew_id; ?>" class="btn btn-warning w-100 mb-2">
                    <i class="fas fa-edit"></i> Edit Crew Details
                </a>
                <a href="manage_crew_members.php?id=<?php echo $crew_id; ?>" class="btn btn-primary w-100 mb-2">
                    <i class="fas fa-users"></i> Manage Members
                </a>
                <a href="crews.php" class="btn btn-secondary w-100">
                    <i class="fas fa-arrow-left"></i> Back to All Crews
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
