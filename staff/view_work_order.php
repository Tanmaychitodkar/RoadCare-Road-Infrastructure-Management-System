<?php
$pageTitle = "View Work Order - Staff";
require_once __DIR__ . '/../config/config.php';
requireStaff();

$work_order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

$conn = getDBConnection();

// Get work order details (ensure staff has access)
$stmt = $conn->prepare("
    SELECT wo.*, r.description, r.severity, r.report_id, r.status_id as report_status_id,
           it.issue_type_name, s.status_name, s2.status_name as report_status,
           l.address, l.district_ward, l.latitude, l.longitude, l.image_url,
           rc.crew_name, rc.contact_person, rc.contact_phone,
           u.username, u.first_name, u.last_name, u.phone_number
    FROM Work_Orders wo
    JOIN Reports r ON wo.report_id = r.report_id
    JOIN IssueTypes it ON r.issue_type_id = it.issue_type_id
    JOIN Statuses s ON wo.status_id = s.status_id
    JOIN Statuses s2 ON r.status_id = s2.status_id
    LEFT JOIN Locations l ON r.report_id = l.report_id
    LEFT JOIN Repair_Crews rc ON wo.crew_id = rc.crew_id
    JOIN Users u ON r.user_id = u.user_id
    JOIN Crew_Members cm ON wo.crew_id = cm.crew_id
    WHERE wo.work_order_id = ? AND cm.user_id = ?
");
$stmt->bind_param("ii", $work_order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    showError('Work order not found or access denied.');
    redirect(SITE_URL . 'staff/work_orders.php');
}

$wo = $result->fetch_assoc();
$report_status = $wo['report_status'];

// Get maintenance history
$history_stmt = $conn->prepare("
    SELECT * FROM Maintenance_History 
    WHERE work_order_id = ? 
    ORDER BY timestamp DESC
");
$history_stmt->bind_param("i", $work_order_id);
$history_stmt->execute();
$history = $history_stmt->get_result();

require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="work_orders.php">Work Orders</a></li>
        <li class="breadcrumb-item active">Work Order #<?php echo $work_order_id; ?></li>
    </ol>
</nav>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><i class="fas fa-tools"></i> Work Order #<?php echo $work_order_id; ?></h4>
                <?php 
                $is_final_status = in_array($report_status, ['Resolved', 'Closed', 'Rejected']);
                if ($is_final_status): 
                ?>
                    <button class="btn btn-secondary btn-sm" disabled title="Cannot update - Report is in final status">
                        <i class="fas fa-lock"></i> Locked
                    </button>
                <?php else: ?>
                    <a href="update_work_order.php?id=<?php echo $work_order_id; ?>" class="btn btn-warning btn-sm">
                        <i class="fas fa-edit"></i> Update
                    </a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if ($is_final_status): ?>
                    <!-- Custom info box - stable and permanent -->
                    <div class="p-3 border rounded mb-3" style="background-color: #cff4fc; border-color: #0dcaf0 !important; border-width: 1px;">
                        <i class="fas fa-info-circle text-info"></i>
                        <strong>Work Order Locked:</strong> This work order cannot be updated because the report is in "<strong><?php echo htmlspecialchars($report_status); ?></strong>" status, which is a final status. Work for this report is considered complete.
                    </div>
                <?php endif; ?>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Report ID:</strong>
                        <p>#<?php echo $wo['report_id']; ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Status:</strong>
                        <p>
                            <span class="badge bg-<?php 
                                echo $wo['status_name'] === 'Resolved' ? 'success' : 
                                    ($wo['status_name'] === 'In Progress' ? 'warning' : 'info'); 
                            ?> badge-status">
                                <?php echo htmlspecialchars($wo['status_name']); ?>
                            </span>
                        </p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Issue Type:</strong>
                        <p><?php echo htmlspecialchars($wo['issue_type_name']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Severity:</strong>
                        <p>
                            <span class="severity-badge severity-<?php 
                                echo $wo['severity'] <= 3 ? 'low' : ($wo['severity'] <= 6 ? 'medium' : 'high'); 
                            ?>">
                                <?php echo $wo['severity']; ?>/10
                            </span>
                        </p>
                    </div>
                </div>
                
                <div class="mb-3">
                    <strong>Description:</strong>
                    <p><?php echo nl2br(htmlspecialchars($wo['description'])); ?></p>
                </div>
                
                <?php if ($wo['image_url']): ?>
                    <div class="mb-3">
                        <strong>Issue Photo:</strong>
                        <br>
                        <img src="<?php echo SITE_URL . htmlspecialchars($wo['image_url']); ?>" 
                             alt="Issue Image" 
                             class="report-image mt-2"
                             onclick="showImageModal('<?php echo SITE_URL . htmlspecialchars($wo['image_url']); ?>')">
                    </div>
                <?php endif; ?>
                
                <hr>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Start Date:</strong>
                        <p><?php echo $wo['start_date'] ? date('M d, Y', strtotime($wo['start_date'])) : 'Not started'; ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Completion Date:</strong>
                        <p><?php echo $wo['completion_date'] ? date('M d, Y', strtotime($wo['completion_date'])) : 'Pending'; ?></p>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <strong>Estimated Cost:</strong>
                        <p>₹<?php echo $wo['estimated_cost'] ? number_format($wo['estimated_cost'], 2) : '0.00'; ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Actual Cost:</strong>
                        <p>₹<?php echo $wo['actual_cost'] ? number_format($wo['actual_cost'], 2) : '0.00'; ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Maintenance History -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-history"></i> Maintenance History</h5>
            </div>
            <div class="card-body">
                <?php if ($history->num_rows > 0): ?>
                    <div class="timeline">
                        <?php while ($record = $history->fetch_assoc()): ?>
                            <div class="timeline-item">
                                <strong><?php echo date('M d, Y h:i A', strtotime($record['timestamp'])); ?></strong>
                                <p><strong>Action:</strong> <?php echo nl2br(htmlspecialchars($record['action_taken'])); ?></p>
                                <?php if ($record['materials_used']): ?>
                                    <p><strong>Materials:</strong> <?php echo htmlspecialchars($record['materials_used']); ?></p>
                                <?php endif; ?>
                                <?php if ($record['personnel_hours']): ?>
                                    <p><strong>Hours:</strong> <?php echo $record['personnel_hours']; ?> hours</p>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No maintenance history recorded yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0"><i class="fas fa-user"></i> Reporter Info</h5>
            </div>
            <div class="card-body">
                <p><strong>Name:</strong> <?php echo htmlspecialchars($wo['first_name'] . ' ' . $wo['last_name']); ?></p>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($wo['username']); ?></p>
                <?php if ($wo['phone_number']): ?>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($wo['phone_number']); ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mb-4">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0"><i class="fas fa-map-marker-alt"></i> Location</h5>
            </div>
            <div class="card-body">
                <?php if ($wo['address']): ?>
                    <p><strong>Address:</strong><br><?php echo htmlspecialchars($wo['address']); ?></p>
                <?php endif; ?>
                <?php if ($wo['district_ward']): ?>
                    <p><strong>District/Ward:</strong><br><?php echo htmlspecialchars($wo['district_ward']); ?></p>
                <?php endif; ?>
                <?php if ($wo['latitude'] && $wo['longitude']): ?>
                    <a href="https://www.google.com/maps?q=<?php echo $wo['latitude']; ?>,<?php echo $wo['longitude']; ?>" 
                       target="_blank" 
                       class="btn btn-sm btn-primary">
                        <i class="fas fa-map"></i> View on Google Maps
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0"><i class="fas fa-users"></i> Crew Info</h5>
            </div>
            <div class="card-body">
                <p><strong>Crew:</strong> <?php echo htmlspecialchars($wo['crew_name']); ?></p>
                <?php if ($wo['contact_person']): ?>
                    <p><strong>Contact:</strong> <?php echo htmlspecialchars($wo['contact_person']); ?></p>
                <?php endif; ?>
                <?php if ($wo['contact_phone']): ?>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($wo['contact_phone']); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="mt-3">
    <a href="work_orders.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Work Orders
    </a>
</div>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>
