<?php
$pageTitle = "Create Work Order - Admin";
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$report_id = isset($_GET['report_id']) ? intval($_GET['report_id']) : 0;
$conn = getDBConnection();

// Get report details with current status
$stmt = $conn->prepare("SELECT r.*, it.issue_type_name, s.status_name as current_status 
                        FROM Reports r 
                        JOIN IssueTypes it ON r.issue_type_id = it.issue_type_id 
                        JOIN Statuses s ON r.status_id = s.status_id 
                        WHERE r.report_id = ?");
$stmt->bind_param("i", $report_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    showError('Report not found.');
    redirect(SITE_URL . 'admin/reports.php');
}

$report = $result->fetch_assoc();
$current_status_name = $report['current_status'];

// Check if work order already exists
$check_stmt = $conn->prepare("SELECT work_order_id FROM Work_Orders WHERE report_id = ?");
$check_stmt->bind_param("i", $report_id);
$check_stmt->execute();
if ($check_stmt->get_result()->num_rows > 0) {
    showError('Work order already exists for this report.');
    redirect(SITE_URL . 'admin/view_report.php?id=' . $report_id);
}

// Get crews and statuses
$crews = $conn->query("SELECT * FROM Repair_Crews ORDER BY crew_name");
$statuses = $conn->query("SELECT * FROM Statuses ORDER BY status_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $crew_id = !empty($_POST['crew_id']) ? intval($_POST['crew_id']) : null;
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
    $estimated_cost = !empty($_POST['estimated_cost']) ? floatval($_POST['estimated_cost']) : null;
    
    // 🔒 AUTO-SET: When admin creates work order, status automatically becomes "In Progress"
    $status_query = $conn->query("SELECT status_id FROM Statuses WHERE status_name = 'In Progress'");
    $status_row = $status_query->fetch_assoc();
    $status_id = $status_row['status_id'];
    
    // ✅ VALIDATION: All required fields must be filled
    $errors = [];
    
    // ✅ VALIDATE: Can only create work order for non-final reports
    if ($current_status_name === 'Closed' || $current_status_name === 'Rejected') {
        $errors[] = 'Cannot create work order for reports in "' . $current_status_name . '" status. This is a final status.';
    }
    
    // ✅ VALIDATE: Can only create work order for "Submitted" reports (not already in progress/resolved)
    if ($current_status_name !== 'Submitted' && $current_status_name !== 'Closed' && $current_status_name !== 'Rejected') {
        $errors[] = 'Work order already exists for this report (Status: "' . $current_status_name . '"). Cannot create duplicate work order.';
    }
    
    if (empty($crew_id)) {
        $errors[] = 'Crew assignment is required. You must assign this work to a repair crew.';
    }
    
    if (empty($start_date)) {
        $errors[] = 'Start date is required. Please specify when the work should begin.';
    }
    
    if (empty($estimated_cost) || $estimated_cost <= 0) {
        $errors[] = 'Estimated cost is required and must be greater than zero.';
    }
    
    // Validate crew exists and has members
    if (!empty($crew_id)) {
        $crew_check = $conn->prepare("SELECT crew_id FROM Repair_Crews WHERE crew_id = ?");
        $crew_check->bind_param("i", $crew_id);
        $crew_check->execute();
        if ($crew_check->get_result()->num_rows === 0) {
            $errors[] = 'Selected crew does not exist.';
        } else {
            // Check if crew has members
            $member_check = $conn->prepare("SELECT COUNT(*) as count FROM Crew_Members WHERE crew_id = ?");
            $member_check->bind_param("i", $crew_id);
            $member_check->execute();
            $member_count = $member_check->get_result()->fetch_assoc()['count'];
            if ($member_count === 0) {
                $errors[] = 'Selected crew has no members assigned. Please assign staff to this crew first.';
            }
            $member_check->close();
        }
        $crew_check->close();
    }
    
    // Validate dates
    if (!empty($start_date) && !empty($end_date)) {
        if (strtotime($end_date) < strtotime($start_date)) {
            $errors[] = 'End date cannot be before start date.';
        }
    }
    
    // Validate start date is not in the past (more than 1 day ago)
    if (!empty($start_date)) {
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        if ($start_date < $yesterday) {
            $errors[] = 'Start date cannot be in the past.';
        }
    }
    
    if (empty($errors)) {
        // All validations passed - create work order with transaction
        $conn->begin_transaction();
        
        try {
            // Create work order with "In Progress" status
            $stmt = $conn->prepare("INSERT INTO Work_Orders (report_id, crew_id, status_id, start_date, completion_date, estimated_cost) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iiissd", $report_id, $crew_id, $status_id, $start_date, $end_date, $estimated_cost);
            $stmt->execute();
            $stmt->close();
            
            // 🔒 SYNC: Update report status to "In Progress" (work assigned to crew)
            $update_stmt = $conn->prepare("UPDATE Reports SET status_id = ? WHERE report_id = ?");
            $update_stmt->bind_param("ii", $status_id, $report_id);
            $update_stmt->execute();
            $update_stmt->close();
            
            $conn->commit();
            showSuccess('Work order created successfully! Report status automatically set to "In Progress" and assigned to crew.');
            redirect(SITE_URL . 'admin/view_report.php?id=' . $report_id);
            
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = 'Failed to create work order. Database error: ' . $e->getMessage();
        }
    }
    
    // Store errors to display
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
        <li class="breadcrumb-item"><a href="view_report.php?id=<?php echo $report_id; ?>">Report #<?php echo $report_id; ?></a></li>
        <li class="breadcrumb-item active">Create Work Order</li>
    </ol>
</nav>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h4 class="mb-0"><i class="fas fa-plus"></i> Create Work Order for Report #<?php echo $report_id; ?></h4>
            </div>
            <div class="card-body">
                <!-- Custom info box - stable and permanent -->
                <div class="p-3 border rounded mb-3" style="background-color: #cff4fc; border-color: #0dcaf0 !important; border-width: 1px;">
                    <i class="fas fa-info-circle text-info"></i>
                    <strong>Report Details:</strong> <?php echo htmlspecialchars($report['issue_type_name']); ?> - Severity: <?php echo $report['severity']; ?>
                </div>
                
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle"></i> <strong>Validation Error(s):</strong><br>
                        <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Custom warning box - stable and permanent -->
                <div class="p-3 border rounded mb-3" style="background-color: #fff3cd; border-color: #ffc107 !important; border-width: 1px;">
                    <i class="fas fa-info-circle text-warning"></i> <strong>Required Information:</strong>
                    <ul class="mb-0 mt-2">
                        <li>You must assign this work to a repair crew</li>
                        <li>Start date is mandatory</li>
                        <li>Estimated cost must be provided for budget tracking</li>
                        <li>All fields marked with * are required</li>
                    </ul>
                </div>
                
                <form method="POST" action="" id="workOrderForm">
                    <div class="mb-3">
                        <label for="crew_id" class="form-label">Assign Crew <span class="text-danger">*</span></label>
                        <select class="form-select" id="crew_id" name="crew_id" required>
                            <option value="">-- Select a crew to assign --</option>
                            <?php 
                            $crews->data_seek(0); // Reset pointer
                            while ($crew = $crews->fetch_assoc()): 
                                // Check crew members
                                $member_count_query = $conn->query("SELECT COUNT(*) as count FROM Crew_Members WHERE crew_id = {$crew['crew_id']}");
                                $member_count = $member_count_query->fetch_assoc()['count'];
                            ?>
                                <option value="<?php echo $crew['crew_id']; ?>" <?php echo (isset($_POST['crew_id']) && $_POST['crew_id'] == $crew['crew_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($crew['crew_name']); ?> (<?php echo $member_count; ?> member<?php echo $member_count != 1 ? 's' : ''; ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <small class="text-muted">Select which repair crew will handle this work</small>
                    </div>
                    
                    <!-- 🔒 AUTO-STATUS: When work order is created, status automatically becomes "In Progress" -->
                    <div class="alert alert-success mb-3">
                        <i class="fas fa-check-circle"></i> 
                        <strong>Status Update:</strong> When you assign this work to a crew, the report status will automatically be set to <strong>"In Progress"</strong>.
                        <br>
                        <small class="text-muted">Current report status: <strong><?php echo htmlspecialchars($current_status_name); ?></strong></small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="start_date" class="form-label">Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="start_date" name="start_date" 
                                   value="<?php echo isset($_POST['start_date']) ? $_POST['start_date'] : date('Y-m-d'); ?>" 
                                   min="<?php echo date('Y-m-d', strtotime('-1 day')); ?>" required>
                            <small class="text-muted">When should the work begin?</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="end_date" class="form-label">Completion Date (Optional)</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" 
                                   value="<?php echo isset($_POST['end_date']) ? $_POST['end_date'] : ''; ?>"
                                   min="<?php echo date('Y-m-d'); ?>">
                            <small class="text-muted">Expected or actual completion date</small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="estimated_cost" class="form-label">Estimated Cost (₹) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="estimated_cost" name="estimated_cost" 
                               step="0.01" min="1" placeholder="Enter estimated cost in rupees" 
                               value="<?php echo isset($_POST['estimated_cost']) ? $_POST['estimated_cost'] : ''; ?>" required>
                        <small class="text-muted">Budget estimate for materials and labor</small>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="view_report.php?id=<?php echo $report_id; ?>" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-success" id="submitBtn">
                            <i class="fas fa-check"></i> Create Work Order
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Client-side validation before form submission
document.getElementById('workOrderForm').addEventListener('submit', function(e) {
    let isValid = true;
    let errorMsg = '';
    
    // Check crew selection
    const crewId = document.getElementById('crew_id').value;
    if (!crewId) {
        isValid = false;
        errorMsg += '- Please select a repair crew\n';
        document.getElementById('crew_id').classList.add('is-invalid');
    } else {
        document.getElementById('crew_id').classList.remove('is-invalid');
    }
    
    // Check start date
    const startDate = document.getElementById('start_date').value;
    if (!startDate) {
        isValid = false;
        errorMsg += '- Please select a start date\n';
        document.getElementById('start_date').classList.add('is-invalid');
    } else {
        document.getElementById('start_date').classList.remove('is-invalid');
    }
    
    // Check estimated cost
    const estimatedCost = document.getElementById('estimated_cost').value;
    if (!estimatedCost || parseFloat(estimatedCost) <= 0) {
        isValid = false;
        errorMsg += '- Please enter a valid estimated cost (greater than 0)\n';
        document.getElementById('estimated_cost').classList.add('is-invalid');
    } else {
        document.getElementById('estimated_cost').classList.remove('is-invalid');
    }
    
    // Check date logic
    const endDate = document.getElementById('end_date').value;
    if (startDate && endDate && new Date(endDate) < new Date(startDate)) {
        isValid = false;
        errorMsg += '- End date cannot be before start date\n';
        document.getElementById('end_date').classList.add('is-invalid');
    } else {
        document.getElementById('end_date').classList.remove('is-invalid');
    }
    
    if (!isValid) {
        e.preventDefault();
        alert('Please fix the following errors:\n\n' + errorMsg);
        return false;
    }
    
    // Show loading state
    const submitBtn = document.getElementById('submitBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
});

// Real-time validation feedback
document.getElementById('crew_id').addEventListener('change', function() {
    if (this.value) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    }
});

document.getElementById('start_date').addEventListener('change', function() {
    if (this.value) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    }
});

document.getElementById('estimated_cost').addEventListener('input', function() {
    if (this.value && parseFloat(this.value) > 0) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    }
});
</script>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>
