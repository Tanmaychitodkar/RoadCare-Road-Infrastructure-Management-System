<?php
$pageTitle = "Edit Work Order - Admin";
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$work_order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$conn = getDBConnection();

// Get work order details with report status
$stmt = $conn->prepare("SELECT wo.*, r.report_id, r.status_id, s.status_name 
                        FROM Work_Orders wo 
                        JOIN Reports r ON wo.report_id = r.report_id 
                        JOIN Statuses s ON r.status_id = s.status_id 
                        WHERE wo.work_order_id = ?");
$stmt->bind_param("i", $work_order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    showError('Work order not found.');
    redirect(SITE_URL . 'admin/reports.php');
}

$wo = $result->fetch_assoc();
$report_status = $wo['status_name'];

// ✅ CHECK IF REPORT IS IN FINAL STATUS - PREVENT EDITING
if ($report_status == 'Resolved' || $report_status == 'Closed' || $report_status == 'Rejected') {
    showError('Cannot edit work order. The report is in "' . $report_status . '" status which is final. Work orders for completed reports cannot be modified.');
    redirect(SITE_URL . 'admin/view_report.php?id=' . $wo['report_id']);
}

// Get dropdown data
$crews = $conn->query("SELECT * FROM Repair_Crews ORDER BY crew_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $crew_id = !empty($_POST['crew_id']) ? intval($_POST['crew_id']) : null;
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $completion_date = !empty($_POST['completion_date']) ? $_POST['completion_date'] : null;
    $estimated_cost = !empty($_POST['estimated_cost']) ? floatval($_POST['estimated_cost']) : null;
    $actual_cost = !empty($_POST['actual_cost']) ? floatval($_POST['actual_cost']) : null;
    
    // ✅ VALIDATION
    $errors = [];
    
    if (empty($crew_id)) {
        $errors[] = 'Crew assignment is required.';
    }
    
    if (empty($start_date)) {
        $errors[] = 'Start date is required.';
    }
    
    if (empty($estimated_cost) || $estimated_cost <= 0) {
        $errors[] = 'Estimated cost must be greater than zero.';
    }
    
    // Validate dates
    if (!empty($start_date) && !empty($completion_date)) {
        if (strtotime($completion_date) < strtotime($start_date)) {
            $errors[] = 'Completion date cannot be before start date.';
        }
    }
    
    if (empty($errors)) {
        // Update work order - STATUS IS NOT CHANGED HERE (managed separately by staff/admin in other pages)
        $stmt = $conn->prepare("UPDATE Work_Orders SET crew_id = ?, start_date = ?, completion_date = ?, estimated_cost = ?, actual_cost = ? WHERE work_order_id = ?");
        $stmt->bind_param("issddi", $crew_id, $start_date, $completion_date, $estimated_cost, $actual_cost, $work_order_id);
        
        if ($stmt->execute()) {
            showSuccess('Work order updated successfully! Status management is handled separately.');
            redirect(SITE_URL . 'admin/view_report.php?id=' . $wo['report_id']);
        } else {
            $errors[] = 'Failed to update work order. Database error.';
        }
        $stmt->close();
    }
    
    if (!empty($errors)) {
        $error_message = implode('<br>', $errors);
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="reports.php">Reports</a></li>
        <li class="breadcrumb-item"><a href="view_report.php?id=<?php echo $wo['report_id']; ?>">Report #<?php echo $wo['report_id']; ?></a></li>
        <li class="breadcrumb-item active">Edit Work Order</li>
    </ol>
</nav>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card">
            <div class="card-header bg-warning">
                <h4 class="mb-0"><i class="fas fa-edit"></i> Edit Work Order #<?php echo $work_order_id; ?></h4>
            </div>
            <div class="card-body">
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle"></i> <strong>Validation Error(s):</strong><br>
                        <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Custom warning box - stable and permanent -->
                <div class="p-3 border rounded mb-3" style="background-color: #fff3cd; border-color: #ffc107 !important; border-width: 1px;">
                    <i class="fas fa-info-circle text-warning"></i> <strong>Edit Work Order - Logistics Only</strong><br>
                    This page is for managing work order logistics: crew assignment, dates, and costs.<br>
                    <strong>Status changes</strong> are handled separately by staff (Resolved) and admin (Rejected/Closed).
                </div>
                
                <form method="POST" action="" id="editWorkOrderForm">
                    <div class="mb-3">
                        <label for="crew_id" class="form-label">Assigned Crew <span class="text-danger">*</span></label>
                        <select class="form-select" id="crew_id" name="crew_id" required>
                            <option value="">-- Select crew --</option>
                            <?php 
                            $crews->data_seek(0);
                            while ($crew = $crews->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $crew['crew_id']; ?>" <?php echo $wo['crew_id'] == $crew['crew_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($crew['crew_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <small class="text-muted">Select which repair crew is handling this work</small>
                    </div>
                    
                    <!-- Custom info box - stable and permanent -->
                    <div class="p-3 border rounded mb-3" style="background-color: #cff4fc; border-color: #0dcaf0 !important; border-width: 1px;">
                        <i class="fas fa-info-circle text-info"></i> <strong>Status Management:</strong>
                        Work order status is managed separately:
                        <ul class="mb-0 mt-2">
                            <li><strong>Staff</strong> marks work as "Resolved" when completed</li>
                            <li><strong>Admin</strong> sets final status (Rejected/Closed) via Edit Report</li>
                        </ul>
                        Current Status: <strong><?php echo htmlspecialchars($report_status); ?></strong>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="start_date" class="form-label">Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="start_date" name="start_date" 
                                   value="<?php echo $wo['start_date']; ?>" required>
                            <small class="text-muted">When work began/will begin</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="completion_date" class="form-label">Completion Date</label>
                            <input type="date" class="form-control" id="completion_date" name="completion_date" 
                                   value="<?php echo $wo['completion_date']; ?>">
                            <small class="text-muted">When work was/will be completed</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="estimated_cost" class="form-label">Estimated Cost (₹) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="estimated_cost" name="estimated_cost" 
                                   step="0.01" min="1" value="<?php echo $wo['estimated_cost']; ?>" required>
                            <small class="text-muted">Budgeted cost for this work</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="actual_cost" class="form-label">Actual Cost (₹)</label>
                            <input type="number" class="form-control" id="actual_cost" name="actual_cost" step="0.01" min="0" value="<?php echo $wo['actual_cost']; ?>">
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="view_report.php?id=<?php echo $wo['report_id']; ?>" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>
