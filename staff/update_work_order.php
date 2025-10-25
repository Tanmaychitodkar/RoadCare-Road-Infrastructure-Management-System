<?php
$pageTitle = "Update Work Order - Staff";
require_once __DIR__ . '/../config/config.php';
requireStaff();

$work_order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

$conn = getDBConnection();

// Get work order details with report status
$stmt = $conn->prepare("
    SELECT wo.*, r.report_id, r.status_id as report_status_id, s.status_name as report_status
    FROM Work_Orders wo
    JOIN Reports r ON wo.report_id = r.report_id
    JOIN Statuses s ON r.status_id = s.status_id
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

// ✅ CHECK IF REPORT IS IN FINAL STATUS - PREVENT EDITING
if (in_array($wo['report_status'], ['Resolved', 'Closed', 'Rejected'])) {
    showError('Cannot update work order. The report is in "' . $wo['report_status'] . '" status which is final. Work orders for completed reports cannot be modified.');
    redirect(SITE_URL . 'staff/view_work_order.php?id=' . $work_order_id);
}

// Get statuses
$statuses = $conn->query("SELECT * FROM Statuses ORDER BY status_name");

// Get current status name
$current_status_query = $conn->prepare("SELECT status_name FROM Statuses WHERE status_id = ?");
$current_status_query->bind_param("i", $wo['report_status_id']);
$current_status_query->execute();
$current_status_result = $current_status_query->get_result();
$current_status_name = $current_status_result->fetch_assoc()['status_name'];
$current_status_query->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status_id = intval($_POST['status_id']);
    $completion_date = !empty($_POST['completion_date']) ? $_POST['completion_date'] : null;
    $actual_cost = !empty($_POST['actual_cost']) ? floatval($_POST['actual_cost']) : null;
    $action_taken = sanitize($_POST['action_taken']);
    $materials_used = sanitize($_POST['materials_used']);
    $personnel_hours = !empty($_POST['personnel_hours']) ? floatval($_POST['personnel_hours']) : null;
    
    // ✅ VALIDATE STATUS TRANSITION - STAFF PERMISSIONS
    $new_status_query = $conn->prepare("SELECT status_name FROM Statuses WHERE status_id = ?");
    $new_status_query->bind_param("i", $status_id);
    $new_status_query->execute();
    $new_status_result = $new_status_query->get_result();
    $new_status_name = $new_status_result->fetch_assoc()['status_name'];
    $new_status_query->close();
    
    $valid_transition = true;
    $error_message = '';
    
    // 🔒 STAFF PERMISSIONS: Staff can only change "In Progress" to "Resolved"
    
    // Rule 1: Staff can only update "In Progress" work orders
    if ($current_status_name !== 'In Progress' && $new_status_name !== $current_status_name) {
        $valid_transition = false;
        $error_message = 'You can only update work orders that are "In Progress". Current status is "' . $current_status_name . '".';
    }
    
    // Rule 2: Staff can only set status to "Resolved"
    elseif ($new_status_name !== 'Resolved' && $new_status_name !== $current_status_name) {
        $valid_transition = false;
        $error_message = 'Staff can only mark work as "Resolved". You cannot set status to "' . $new_status_name . '". Admin will verify and close the report.';
    }
    
    // Rule 3: Cannot change from "Resolved" (waiting for admin verification)
    elseif ($current_status_name === 'Resolved' && $new_status_name !== 'Resolved') {
        $valid_transition = false;
        $error_message = 'Work is marked as "Resolved" and waiting for admin verification. You cannot change this status.';
    }
    
    // Rule 4: Cannot change final statuses
    elseif (($current_status_name === 'Closed' || $current_status_name === 'Rejected') && $new_status_name !== $current_status_name) {
        $valid_transition = false;
        $error_message = 'A "' . $current_status_name . '" work order cannot be changed. This is a final status.';
    }
    
    if (!$valid_transition) {
        showError($error_message);
        redirect(SITE_URL . 'staff/update_work_order.php?id=' . $work_order_id);
        exit;
    }
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        // Update work order
        $update_stmt = $conn->prepare("UPDATE Work_Orders SET status_id = ?, completion_date = ?, actual_cost = ? WHERE work_order_id = ?");
        $update_stmt->bind_param("isdi", $status_id, $completion_date, $actual_cost, $work_order_id);
        $update_stmt->execute();
        
        // Add maintenance history record
        if (!empty($action_taken)) {
            $history_stmt = $conn->prepare("INSERT INTO Maintenance_History (work_order_id, action_taken, materials_used, personnel_hours) VALUES (?, ?, ?, ?)");
            $history_stmt->bind_param("issd", $work_order_id, $action_taken, $materials_used, $personnel_hours);
            $history_stmt->execute();
        }
        
        // Update report status
        $report_update = $conn->prepare("UPDATE Reports SET status_id = ? WHERE report_id = ?");
        $report_update->bind_param("ii", $status_id, $wo['report_id']);
        $report_update->execute();
        
        $conn->commit();
        showSuccess('Work order updated successfully!');
        redirect(SITE_URL . 'staff/view_work_order.php?id=' . $work_order_id);
        
    } catch (Exception $e) {
        $conn->rollback();
        showError('Failed to update work order.');
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="work_orders.php">Work Orders</a></li>
        <li class="breadcrumb-item"><a href="view_work_order.php?id=<?php echo $work_order_id; ?>">WO #<?php echo $work_order_id; ?></a></li>
        <li class="breadcrumb-item active">Update</li>
    </ol>
</nav>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card">
            <div class="card-header bg-warning">
                <h4 class="mb-0"><i class="fas fa-edit"></i> Update Work Order #<?php echo $work_order_id; ?></h4>
            </div>
            <div class="card-body">
                <!-- Custom info box - stable and permanent -->
                <div class="p-3 border rounded mb-3" style="background-color: #cff4fc; border-color: #0dcaf0 !important; border-width: 1px;">
                    <i class="fas fa-check-circle text-info"></i>
                    <strong>Staff Action:</strong> When you complete the repair work, mark this as <strong>"Resolved"</strong>. The admin will then verify and close the report.
                </div>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="status_id" class="form-label">Work Status *</label>
                        
                        <?php
                        // 🔒 STAFF PERMISSIONS: Staff can only set to "Resolved" when work is complete
                        $resolved_status = null;
                        $statuses->data_seek(0);
                        while ($status = $statuses->fetch_assoc()) {
                            if ($status['status_name'] === 'Resolved') {
                                $resolved_status = $status;
                                break;
                            }
                        }
                        ?>
                        
                        <!-- Custom info box - stable and permanent -->
                        <div class="p-3 border rounded mb-2" style="background-color: #cff4fc; border-color: #0dcaf0 !important; border-width: 1px;">
                            <small>
                                <i class="fas fa-info-circle text-info"></i> 
                                <strong>Current Status:</strong> <?php echo htmlspecialchars($current_status_name); ?>
                                <br>
                                <?php if ($current_status_name === 'In Progress'): ?>
                                    <strong>Action:</strong> Mark as "Resolved" when repair work is complete.
                                <?php elseif ($current_status_name === 'Resolved'): ?>
                                    <strong>Status:</strong> Waiting for admin verification. You cannot change this status.
                                <?php elseif ($current_status_name === 'Closed'): ?>
                                    <strong>Status:</strong> Admin has verified and closed this work order.
                                <?php endif; ?>
                            </small>
                        </div>
                        
                        <select class="form-select" id="status_id" name="status_id" required 
                                <?php echo ($current_status_name !== 'In Progress') ? 'disabled' : ''; ?>>
                            <?php 
                            // Show current status (read-only if not "In Progress")
                            $statuses->data_seek(0);
                            while ($status = $statuses->fetch_assoc()): 
                                $status_name = $status['status_name'];
                                $is_selected = $wo['status_id'] == $status['status_id'];
                                
                                // Only show current status or "Resolved" option
                                if ($is_selected || $status_name === 'Resolved'):
                                    $is_disabled = ($current_status_name !== 'In Progress' && !$is_selected);
                            ?>
                                <option value="<?php echo $status['status_id']; ?>" 
                                        <?php echo $is_selected ? 'selected' : ''; ?>
                                        <?php echo $is_disabled ? 'disabled' : ''; ?>>
                                    <?php echo htmlspecialchars($status_name); ?>
                                    <?php if ($is_selected && $status_name !== 'Resolved'): ?> (Current)<?php endif; ?>
                                </option>
                            <?php 
                                endif;
                            endwhile; ?>
                        </select>
                        <small class="text-muted">
                            <?php if ($current_status_name == 'Resolved'): ?>
                                <i class="fas fa-info-circle"></i> Resolved work orders can only be moved to <strong>Closed</strong>.
                            <?php elseif ($current_status_name == 'Closed'): ?>
                                <i class="fas fa-lock"></i> Closed is a <strong>final status</strong> and cannot be changed.
                            <?php elseif ($current_status_name == 'Rejected'): ?>
                                <i class="fas fa-lock"></i> Rejected is a <strong>final status</strong> and cannot be changed.
                            <?php else: ?>
                                <i class="fas fa-arrow-right"></i> Current: <strong><?php echo $current_status_name; ?></strong>. Can only move forward or mark as Rejected.
                            <?php endif; ?>
                        </small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="completion_date" class="form-label">Completion Date</label>
                        <input type="date" class="form-control" id="completion_date" name="completion_date" value="<?php echo $wo['completion_date']; ?>">
                        <small class="text-muted">Set this when work is completed</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="actual_cost" class="form-label">Actual Cost (₹)</label>
                        <input type="number" class="form-control" id="actual_cost" name="actual_cost" step="0.01" min="0" value="<?php echo $wo['actual_cost']; ?>">
                    </div>
                    
                    <hr>
                    <h5>Add Maintenance Record</h5>
                    
                    <div class="mb-3">
                        <label for="action_taken" class="form-label">Action Taken *</label>
                        <textarea class="form-control" id="action_taken" name="action_taken" rows="3" required placeholder="Describe what work was done..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="materials_used" class="form-label">Materials Used</label>
                        <textarea class="form-control" id="materials_used" name="materials_used" rows="2" placeholder="List materials used..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="personnel_hours" class="form-label">Personnel Hours</label>
                        <input type="number" class="form-control" id="personnel_hours" name="personnel_hours" step="0.5" min="0" placeholder="0.0">
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="view_work_order.php?id=<?php echo $work_order_id; ?>" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Update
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
