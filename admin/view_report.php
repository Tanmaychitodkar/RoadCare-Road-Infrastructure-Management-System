<?php
$pageTitle = "View Report - Admin";
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$report_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$conn = getDBConnection();

// Get report details
$stmt = $conn->prepare("
    SELECT r.*, it.issue_type_name, s.status_name, 
           l.latitude, l.longitude, l.address, l.district_ward, l.image_url,
           u.username, u.first_name, u.last_name, u.email, u.phone_number
    FROM Reports r 
    JOIN IssueTypes it ON r.issue_type_id = it.issue_type_id 
    JOIN Statuses s ON r.status_id = s.status_id 
    JOIN Users u ON r.user_id = u.user_id
    LEFT JOIN Locations l ON r.report_id = l.report_id 
    WHERE r.report_id = ?
");
$stmt->bind_param("i", $report_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    showError('Report not found.');
    redirect(SITE_URL . 'admin/reports.php');
}

$report = $result->fetch_assoc();

// Check if work order exists
$work_order_stmt = $conn->prepare("
    SELECT wo.*, s.status_name as wo_status, rc.crew_name, rc.contact_person, rc.contact_phone
    FROM Work_Orders wo
    LEFT JOIN Statuses s ON wo.status_id = s.status_id
    LEFT JOIN Repair_Crews rc ON wo.crew_id = rc.crew_id
    WHERE wo.report_id = ?
");
$work_order_stmt->bind_param("i", $report_id);
$work_order_stmt->execute();
$work_order_result = $work_order_stmt->get_result();
$work_order = $work_order_result->num_rows > 0 ? $work_order_result->fetch_assoc() : null;

require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="reports.php">Reports</a></li>
        <li class="breadcrumb-item active">Report #<?php echo $report['report_id']; ?></li>
    </ol>
</nav>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h4 class="mb-0">
                    <i class="fas fa-clipboard-list"></i> Report #<?php echo $report['report_id']; ?>
                </h4>
                <div>
                    <a href="edit_report.php?id=<?php echo $report_id; ?>" class="btn btn-warning btn-sm">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <?php if (!$work_order): ?>
                        <a href="create_work_order.php?report_id=<?php echo $report_id; ?>" class="btn btn-success btn-sm">
                            <i class="fas fa-plus"></i> Create Work Order
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Issue Type:</strong>
                        <p><?php echo htmlspecialchars($report['issue_type_name']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Status:</strong>
                        <p>
                            <span class="badge bg-<?php 
                                echo $report['status_name'] === 'Resolved' ? 'success' : 
                                    ($report['status_name'] === 'Closed' ? 'secondary' :
                                    ($report['status_name'] === 'In Progress' ? 'warning' : 
                                    ($report['status_name'] === 'Rejected' ? 'danger' : 'info'))); 
                            ?> badge-status">
                                <?php echo htmlspecialchars($report['status_name']); ?>
                            </span>
                        </p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Severity:</strong>
                        <p>
                            <span class="severity-badge severity-<?php 
                                echo $report['severity'] <= 3 ? 'low' : ($report['severity'] <= 6 ? 'medium' : 'high'); 
                            ?>">
                                <?php echo $report['severity']; ?>/10
                            </span>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <strong>Submitted:</strong>
                        <p><?php echo date('F d, Y h:i A', strtotime($report['submitted_at'])); ?></p>
                    </div>
                </div>
                
                <div class="mb-3">
                    <strong>Description:</strong>
                    <p><?php echo nl2br(htmlspecialchars($report['description'])); ?></p>
                </div>
                
                <?php if ($report['image_url']): ?>
                    <div class="mb-3">
                        <strong>Uploaded Image:</strong>
                        <br>
                        <img src="<?php echo SITE_URL . htmlspecialchars($report['image_url']); ?>" 
                             alt="Report Image" 
                             class="report-image mt-2"
                             onclick="showImageModal('<?php echo SITE_URL . htmlspecialchars($report['image_url']); ?>')">
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($work_order): ?>
            <div class="card mb-4">
                <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-tools"></i> Work Order #<?php echo $work_order['work_order_id']; ?></h5>
                    <?php 
                    $is_final_status = in_array($report['status_name'], ['Resolved', 'Closed', 'Rejected']);
                    if ($is_final_status): 
                    ?>
                        <button class="btn btn-secondary btn-sm" disabled title="Cannot edit - Report is in final status">
                            <i class="fas fa-lock"></i> Locked
                        </button>
                    <?php else: ?>
                        <a href="edit_work_order.php?id=<?php echo $work_order['work_order_id']; ?>" class="btn btn-warning btn-sm">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if ($is_final_status): ?>
                        <!-- Custom info box - stable and permanent -->
                        <div class="p-3 border rounded mb-3" style="background-color: #cff4fc; border-color: #0dcaf0 !important; border-width: 1px;">
                            <i class="fas fa-info-circle text-info"></i>
                            <strong>Work Order Locked:</strong> This work order cannot be edited because the report is in "<strong><?php echo htmlspecialchars($report['status_name']); ?></strong>" status, which is a final status. Work for this report is considered complete.
                        </div>
                    <?php endif; ?>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Status:</strong>
                            <p>
                                <span class="badge bg-<?php 
                                    echo $work_order['wo_status'] === 'Resolved' ? 'success' : 
                                        ($work_order['wo_status'] === 'In Progress' ? 'warning' : 'info'); 
                                ?>">
                                    <?php echo htmlspecialchars($work_order['wo_status']); ?>
                                </span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <strong>Assigned Crew:</strong>
                            <p><?php echo $work_order['crew_name'] ? htmlspecialchars($work_order['crew_name']) : 'Not assigned'; ?></p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Start Date:</strong>
                            <p><?php echo $work_order['start_date'] ? date('M d, Y', strtotime($work_order['start_date'])) : 'Not started'; ?></p>
                        </div>
                        <div class="col-md-6">
                            <strong>Completion Date:</strong>
                            <p><?php echo $work_order['completion_date'] ? date('M d, Y', strtotime($work_order['completion_date'])) : 'Pending'; ?></p>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Estimated Cost:</strong>
                            <p>₹<?php echo $work_order['estimated_cost'] ? number_format($work_order['estimated_cost'], 2) : '0.00'; ?></p>
                        </div>
                        <div class="col-md-6">
                            <strong>Actual Cost:</strong>
                            <p>₹<?php echo $work_order['actual_cost'] ? number_format($work_order['actual_cost'], 2) : '0.00'; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0"><i class="fas fa-user"></i> Reporter Information</h5>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <strong>Name:</strong>
                    <p><?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name']); ?></p>
                </div>
                <div class="mb-2">
                    <strong>Username:</strong>
                    <p><?php echo htmlspecialchars($report['username']); ?></p>
                </div>
                <div class="mb-2">
                    <strong>Email:</strong>
                    <p><?php echo htmlspecialchars($report['email']); ?></p>
                </div>
                <?php if ($report['phone_number']): ?>
                    <div class="mb-2">
                        <strong>Phone:</strong>
                        <p><?php echo htmlspecialchars($report['phone_number']); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mb-4">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0"><i class="fas fa-map-marker-alt"></i> Location Details</h5>
            </div>
            <div class="card-body">
                <?php if ($report['address']): ?>
                    <div class="mb-3">
                        <strong>Address:</strong>
                        <p><?php echo htmlspecialchars($report['address']); ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if ($report['district_ward']): ?>
                    <div class="mb-3">
                        <strong>District/Ward:</strong>
                        <p><?php echo htmlspecialchars($report['district_ward']); ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if ($report['latitude'] && $report['longitude']): ?>
                    <div class="mb-3">
                        <strong>Coordinates:</strong>
                        <p>
                            <small>Lat: <?php echo $report['latitude']; ?></small><br>
                            <small>Long: <?php echo $report['longitude']; ?></small>
                        </p>
                        <a href="https://www.google.com/maps?q=<?php echo $report['latitude']; ?>,<?php echo $report['longitude']; ?>" 
                           target="_blank" 
                           class="btn btn-sm btn-primary">
                            <i class="fas fa-map"></i> View on Google Maps
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="mt-3">
    <a href="reports.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Reports
    </a>
</div>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>
