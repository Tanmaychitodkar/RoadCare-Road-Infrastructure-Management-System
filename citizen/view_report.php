<?php
$pageTitle = "View Report";
require_once __DIR__ . '/../config/config.php';
requireLogin();

if (!isCitizen()) {
    showError('Access denied.');
    redirect(SITE_URL . 'dashboard.php');
}

$report_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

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
    WHERE r.report_id = ? AND r.user_id = ?
");
$stmt->bind_param("ii", $report_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    showError('Report not found.');
    redirect(SITE_URL . 'citizen/my_reports.php');
}

$report = $result->fetch_assoc();

// Check if work order exists
$work_order_stmt = $conn->prepare("
    SELECT wo.*, s.status_name, rc.crew_name, rc.contact_person, rc.contact_phone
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
        <li class="breadcrumb-item"><a href="my_reports.php">My Reports</a></li>
        <li class="breadcrumb-item active">Report #<?php echo $report['report_id']; ?></li>
    </ol>
</nav>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">
                    <i class="fas fa-clipboard-list"></i> Report #<?php echo $report['report_id']; ?>
                </h4>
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
                            <span class="badge bg-<?php echo $badge_color; ?> badge-status">
                                <?php echo htmlspecialchars($citizen_visible_status); ?>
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
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-tools"></i> Work Order Information</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Work Order ID:</strong>
                            <p>#<?php echo $work_order['work_order_id']; ?></p>
                        </div>
                        <div class="col-md-6">
                            <strong>Status:</strong>
                            <p>
                                <?php
                                // 🔒 CITIZEN VIEW: Show "Resolved" as "In Progress" 
                                // Work order status matches report status display logic
                                $citizen_visible_wo_status = $work_order['status_name'];
                                if ($work_order['status_name'] === 'Resolved') {
                                    $citizen_visible_wo_status = 'In Progress';
                                }
                                
                                // Set badge color based on citizen-visible status
                                $wo_badge_color = 'info'; // default
                                if ($citizen_visible_wo_status === 'Closed') {
                                    $wo_badge_color = 'secondary';
                                } elseif ($citizen_visible_wo_status === 'In Progress') {
                                    $wo_badge_color = 'warning';
                                } elseif ($citizen_visible_wo_status === 'Rejected') {
                                    $wo_badge_color = 'danger';
                                }
                                ?>
                                <span class="badge bg-<?php echo $wo_badge_color; ?>">
                                    <?php echo htmlspecialchars($citizen_visible_wo_status); ?>
                                </span>
                            </p>
                        </div>
                    </div>
                    
                    <?php if ($work_order['crew_name']): ?>
                        <div class="mb-3">
                            <strong>Assigned Crew:</strong>
                            <p>
                                <?php echo htmlspecialchars($work_order['crew_name']); ?>
                                <?php if ($work_order['contact_person']): ?>
                                    <br><small class="text-muted">Contact: <?php echo htmlspecialchars($work_order['contact_person']); ?></small>
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Start Date:</strong>
                            <p><?php echo $work_order['start_date'] ? date('M d, Y', strtotime($work_order['start_date'])) : 'Not started'; ?></p>
                        </div>
                        <div class="col-md-6">
                            <strong>Completion Date:</strong>
                            <p><?php echo $work_order['completion_date'] ? date('M d, Y', strtotime($work_order['completion_date'])) : 'Pending'; ?></p>
                        </div>
                    </div>
                    
                    <?php if ($work_order['estimated_cost']): ?>
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Estimated Cost:</strong>
                                <p>₹<?php echo number_format($work_order['estimated_cost'], 2); ?></p>
                            </div>
                            <?php if ($work_order['actual_cost']): ?>
                                <div class="col-md-6">
                                    <strong>Actual Cost:</strong>
                                    <p>₹<?php echo number_format($work_order['actual_cost'], 2); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="col-lg-4">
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
        
        <div class="card">
            <div class="card-header bg-secondary text-white">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Report Timeline</h5>
            </div>
            <div class="card-body">
                <div class="timeline">
                    <div class="timeline-item">
                        <strong>Submitted</strong>
                        <p class="text-muted small"><?php echo date('M d, Y h:i A', strtotime($report['submitted_at'])); ?></p>
                    </div>
                    <?php if ($report['updated_at'] != $report['submitted_at']): ?>
                        <div class="timeline-item">
                            <strong>Last Updated</strong>
                            <p class="text-muted small"><?php echo date('M d, Y h:i A', strtotime($report['updated_at'])); ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if ($work_order && $work_order['start_date']): ?>
                        <div class="timeline-item">
                            <strong>Work Started</strong>
                            <p class="text-muted small"><?php echo date('M d, Y', strtotime($work_order['start_date'])); ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if ($work_order && $work_order['completion_date']): ?>
                        <div class="timeline-item">
                            <strong>Work Completed</strong>
                            <p class="text-muted small"><?php echo date('M d, Y', strtotime($work_order['completion_date'])); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="mt-3">
    <a href="my_reports.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to My Reports
    </a>
</div>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>
