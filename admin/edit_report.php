<?php
$pageTitle = "Edit Report - Admin";
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$report_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$conn = getDBConnection();

// Get report details
$stmt = $conn->prepare("SELECT r.* FROM Reports r WHERE r.report_id = ?");
$stmt->bind_param("i", $report_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    showError('Report not found.');
    redirect(SITE_URL . 'admin/reports.php');
}

$report = $result->fetch_assoc();

// Get dropdown data (issue type is read-only, only get the current one for display)
$stmt_issue = $conn->prepare("SELECT issue_type_name FROM IssueTypes WHERE issue_type_id = ?");
$stmt_issue->bind_param("i", $report['issue_type_id']);
$stmt_issue->execute();
$current_issue_type = $stmt_issue->get_result()->fetch_assoc()['issue_type_name'];
$stmt_issue->close();

// Get current status name
$stmt_current_status = $conn->prepare("SELECT status_name FROM Statuses WHERE status_id = ?");
$stmt_current_status->bind_param("i", $report['status_id']);
$stmt_current_status->execute();
$current_status_name = $stmt_current_status->get_result()->fetch_assoc()['status_name'];
$stmt_current_status->close();

$statuses = $conn->query("SELECT * FROM Statuses ORDER BY status_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Admin can only change status and severity, NOT issue type or description
    // Issue type is what the citizen reported - it should not be changed
    $status_id = intval($_POST['status_id']);
    $severity = intval($_POST['severity']);
    
    // ✅ VALIDATE STATUS TRANSITION - ADMIN PERMISSIONS
    $errors = [];
    
    // Get new status name
    $stmt_new_status = $conn->prepare("SELECT status_name FROM Statuses WHERE status_id = ?");
    $stmt_new_status->bind_param("i", $status_id);
    $stmt_new_status->execute();
    $new_status_name = $stmt_new_status->get_result()->fetch_assoc()['status_name'];
    $stmt_new_status->close();
    
    // 🔒 ADMIN PERMISSIONS: Admin can only set Rejected or Closed
    $allowed_admin_statuses = ['Rejected', 'Closed'];
    
    $valid_transition = true;
    $error_message = '';
    
    // Rule 1: Closed is final - cannot change
    if ($current_status_name === 'Closed') {
        if ($new_status_name !== 'Closed') {
            $valid_transition = false;
            $error_message = 'A "Closed" report cannot be reopened. This is a final status.';
        }
    }
    
    // Rule 2: Rejected is final - cannot change
    elseif ($current_status_name === 'Rejected') {
        if ($new_status_name !== 'Rejected') {
            $valid_transition = false;
            $error_message = 'A "Rejected" report cannot be changed. This is a final status.';
        }
    }
    
    // Rule 3: Admin can only set to Rejected or Closed (not Submitted, In Progress, or Resolved)
    elseif (!in_array($new_status_name, $allowed_admin_statuses) && $new_status_name !== $current_status_name) {
        $valid_transition = false;
        $error_message = 'Admin can only set status to "Rejected" or "Closed". To set status to "In Progress", create a work order and assign a crew. Staff will set status to "Resolved" when work is complete.';
    }
    
    // Rule 4: Can only close a "Resolved" report
    elseif ($new_status_name === 'Closed' && $current_status_name !== 'Resolved') {
        $valid_transition = false;
        $error_message = 'You can only "Close" a report that has been marked as "Resolved" by staff. Current status is "' . $current_status_name . '".';
    }
    
    if (!$valid_transition) {
        showError($error_message);
    } else {
        // Begin transaction to update both report and work order
        $conn->begin_transaction();
        
        try {
            // Update report status and severity
            $stmt = $conn->prepare("UPDATE Reports SET status_id = ?, severity = ? WHERE report_id = ?");
            $stmt->bind_param("iii", $status_id, $severity, $report_id);
            $stmt->execute();
            $stmt->close();
            
            // ✅ SYNC: Also update work order status if work order exists
            $wo_check = $conn->prepare("SELECT work_order_id FROM Work_Orders WHERE report_id = ?");
            $wo_check->bind_param("i", $report_id);
            $wo_check->execute();
            $wo_result = $wo_check->get_result();
            
            if ($wo_result->num_rows > 0) {
                // Work order exists - sync its status with report status
                $wo_update = $conn->prepare("UPDATE Work_Orders SET status_id = ? WHERE report_id = ?");
                $wo_update->bind_param("ii", $status_id, $report_id);
                $wo_update->execute();
                $wo_update->close();
            }
            $wo_check->close();
            
            // Commit transaction
            $conn->commit();
            showSuccess('Report status updated successfully! Work order status has been synchronized.');
            redirect(SITE_URL . 'admin/view_report.php?id=' . $report_id);
            
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            showError('Failed to update report: ' . $e->getMessage());
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="reports.php">Reports</a></li>
        <li class="breadcrumb-item"><a href="view_report.php?id=<?php echo $report_id; ?>">Report #<?php echo $report_id; ?></a></li>
        <li class="breadcrumb-item active">Edit</li>
    </ol>
</nav>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card">
            <div class="card-header bg-warning">
                <h4 class="mb-0"><i class="fas fa-edit"></i> Edit Report #<?php echo $report_id; ?></h4>
            </div>
            <div class="card-body">
                <!-- Custom info box - stable and permanent -->
                <div class="p-3 border rounded mb-3" style="background-color: #cff4fc; border-color: #0dcaf0 !important; border-width: 1px;">
                    <i class="fas fa-info-circle text-info"></i>
                    <strong>Note:</strong> You can only change the <strong>status</strong> and <strong>severity</strong>. 
                    The issue type and description are what the citizen reported and cannot be modified.
                </div>
                
                <!-- Status Workflow Indicator -->
                <div class="alert <?php 
                    if ($current_status_name == 'Closed') echo 'alert-success';
                    elseif ($current_status_name == 'Rejected') echo 'alert-danger';
                    elseif ($current_status_name == 'Resolved') echo 'alert-primary';
                    else echo 'alert-warning';
                ?> mb-3">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <strong><i class="fas fa-traffic-light"></i> Current Status:</strong> 
                            <span class="badge <?php 
                                if ($current_status_name == 'Closed') echo 'bg-success';
                                elseif ($current_status_name == 'Rejected') echo 'bg-danger';
                                elseif ($current_status_name == 'Resolved') echo 'bg-primary';
                                else echo 'bg-warning text-dark';
                            ?> fs-6"><?php echo htmlspecialchars($current_status_name); ?></span>
                        </div>
                        <div class="text-end">
                            <?php if ($current_status_name == 'Resolved'): ?>
                                <small><i class="fas fa-arrow-right"></i> Next: <strong>Closed</strong></small>
                            <?php elseif ($current_status_name == 'Closed'): ?>
                                <small><i class="fas fa-lock"></i> <strong>Final Status</strong></small>
                            <?php elseif ($current_status_name == 'Rejected'): ?>
                                <small><i class="fas fa-lock"></i> <strong>Final Status</strong></small>
                            <?php else: ?>
                                <small><i class="fas fa-forward"></i> Can progress forward</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <form method="POST" action="">
                    <!-- READ-ONLY: What citizen reported -->
                    <div class="mb-3">
                        <label class="form-label">Issue Type (Reported by Citizen)</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($current_issue_type); ?>" disabled>
                        <small class="text-muted">This is what the citizen reported and cannot be changed.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description (Reported by Citizen)</label>
                        <textarea class="form-control" rows="4" disabled><?php echo htmlspecialchars($report['description']); ?></textarea>
                        <small class="text-muted">Original report description cannot be modified.</small>
                    </div>
                    
                    <hr class="my-4">
                    
                    <!-- EDITABLE: Admin can change these -->
                    <h5 class="mb-3"><i class="fas fa-edit"></i> Admin Actions</h5>
                    
                    <div class="mb-3">
                        <label for="status_id" class="form-label">Status *</label>
                        
                        <?php
                        // 🔒 ADMIN PERMISSIONS: Admin can only set Rejected or Closed
                        // "In Progress" is set automatically when work order is created
                        // "Resolved" is set by staff only
                        
                        // Get allowed statuses for admin
                        $allowed_admin_statuses = ['Rejected', 'Closed'];
                        ?>
                        
                        <!-- Custom info box - stable and permanent -->
                        <div class="p-3 border rounded mb-2" style="background-color: #cff4fc; border-color: #0dcaf0 !important; border-width: 1px;">
                            <small>
                                <i class="fas fa-info-circle text-info"></i> 
                                <strong>Current Status:</strong> <?php echo htmlspecialchars($current_status_name); ?>
                                <br>
                                <strong>Admin Actions:</strong> 
                                <?php if ($current_status_name === 'Resolved'): ?>
                                    Staff has marked work as complete. You can <strong>verify and Close</strong> the report, or <strong>Reject</strong> if work is unsatisfactory.
                                <?php elseif ($current_status_name === 'In Progress'): ?>
                                    Work is currently assigned to staff. You can <strong>Reject</strong> the report or wait for staff to mark as <strong>Resolved</strong>.
                                <?php elseif ($current_status_name === 'Submitted'): ?>
                                    Create a work order to assign this to a crew (status will auto-change to "In Progress"), or <strong>Reject</strong> if invalid.
                                <?php elseif ($current_status_name === 'Closed'): ?>
                                    Report is closed. No further changes allowed.
                                <?php elseif ($current_status_name === 'Rejected'): ?>
                                    Report is rejected. No further changes allowed.
                                <?php endif; ?>
                            </small>
                        </div>
                        
                        <select class="form-select" id="status_id" name="status_id" required>
                            <?php 
                            $statuses->data_seek(0); // Reset pointer
                            while ($status = $statuses->fetch_assoc()): 
                                $status_name = $status['status_name'];
                                $is_selected = $report['status_id'] == $status['status_id'];
                                
                                // Admin can only select Rejected or Closed
                                // Show current status if it's not in allowed list (read-only)
                                if (in_array($status_name, $allowed_admin_statuses) || $is_selected):
                                    $is_disabled = false;
                                    
                                    // Disable if already in final status
                                    if (($current_status_name === 'Closed' || $current_status_name === 'Rejected') && !$is_selected) {
                                        $is_disabled = true;
                                    }
                            ?>
                                <option value="<?php echo $status['status_id']; ?>" 
                                        <?php echo $is_selected ? 'selected' : ''; ?>
                                        <?php echo $is_disabled ? 'disabled' : ''; ?>>
                                    <?php echo htmlspecialchars($status_name); ?>
                                    <?php if ($is_disabled): ?> (Final - Cannot change)<?php endif; ?>
                                    <?php if ($is_selected && !in_array($status_name, $allowed_admin_statuses)): ?> (Current)<?php endif; ?>
                                </option>
                            <?php 
                                endif;
                            endwhile; ?>
                        </select>
                        <small class="text-muted">
                            <?php if ($current_status_name == 'Resolved'): ?>
                                <i class="fas fa-info-circle"></i> Resolved reports can only be moved to <strong>Closed</strong>.
                            <?php elseif ($current_status_name == 'Closed'): ?>
                                <i class="fas fa-lock"></i> Closed is a <strong>final status</strong> and cannot be changed.
                            <?php elseif ($current_status_name == 'Rejected'): ?>
                                <i class="fas fa-lock"></i> Rejected is a <strong>final status</strong> and cannot be changed.
                            <?php else: ?>
                                <i class="fas fa-arrow-right"></i> <strong>Workflow:</strong> Admin can set to <strong>Rejected</strong> or <strong>Closed</strong> (after staff marks as Resolved). To assign work, create a work order which will set status to "In Progress" automatically.
                            <?php endif; ?>
                        </small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="severity" class="form-label">Severity (1-10) *</label>
                        <input type="range" class="form-range" id="severity" name="severity" min="1" max="10" value="<?php echo $report['severity']; ?>" oninput="document.getElementById('severityValue').textContent = this.value">
                        <div class="text-center">
                            <span class="badge bg-secondary">Severity: <span id="severityValue"><?php echo $report['severity']; ?></span></span>
                        </div>
                        <small class="text-muted">Adjust severity based on assessment (1=Minor, 10=Critical).</small>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="view_report.php?id=<?php echo $report_id; ?>" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Status & Severity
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
