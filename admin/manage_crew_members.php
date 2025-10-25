<?php
$pageTitle = "Manage Crew Members - Admin";
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$crew_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$conn = getDBConnection();

// Get crew details
$stmt = $conn->prepare("SELECT * FROM Repair_Crews WHERE crew_id = ?");
$stmt->bind_param("i", $crew_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    showError('Crew not found.');
    redirect(SITE_URL . 'admin/crews.php');
}

$crew = $result->fetch_assoc();

// Handle Add Member
if (isset($_POST['add_member'])) {
    $user_id = intval($_POST['user_id']);
    
    // ✅ CHECK IF STAFF IS ALREADY IN ANOTHER CREW (One crew per staff rule)
    $crew_check = $conn->prepare("
        SELECT rc.crew_name, rc.crew_id 
        FROM Crew_Members cm 
        JOIN Repair_Crews rc ON cm.crew_id = rc.crew_id 
        WHERE cm.user_id = ?
    ");
    $crew_check->bind_param("i", $user_id);
    $crew_check->execute();
    $existing_crew = $crew_check->get_result();
    
    if ($existing_crew->num_rows > 0) {
        $crew_info = $existing_crew->fetch_assoc();
        
        // If staff is in THIS crew, show different error
        if ($crew_info['crew_id'] == $crew_id) {
            showError('This staff member is already in this crew.');
        } else {
            // Staff is in ANOTHER crew - offer transfer option
            showError('This staff member is already assigned to "' . htmlspecialchars($crew_info['crew_name']) . '". Please use the Transfer option to move them to this crew.');
        }
    } else {
        // Staff not in any crew - safe to add
        $insert_stmt = $conn->prepare("INSERT INTO Crew_Members (crew_id, user_id) VALUES (?, ?)");
        $insert_stmt->bind_param("ii", $crew_id, $user_id);
        
        if ($insert_stmt->execute()) {
            showSuccess('Staff member added to crew successfully!');
            redirect(SITE_URL . 'admin/manage_crew_members.php?id=' . $crew_id);
        } else {
            showError('Failed to add staff member.');
        }
        $insert_stmt->close();
    }
    $crew_check->close();
    
    // Redirect even on error to prevent form resubmission
    redirect(SITE_URL . 'admin/manage_crew_members.php?id=' . $crew_id);
}

// Handle Transfer Member (from another crew to this crew)
if (isset($_POST['transfer_member'])) {
    $user_id = intval($_POST['user_id']);
    $confirmed = isset($_POST['transfer_confirmed']) && $_POST['transfer_confirmed'] === 'yes';
    
    // Get staff details
    $staff_query = $conn->prepare("SELECT first_name, last_name FROM Users WHERE user_id = ?");
    $staff_query->bind_param("i", $user_id);
    $staff_query->execute();
    $staff_info = $staff_query->get_result()->fetch_assoc();
    $staff_query->close();
    
    // Get current crew info
    $old_crew_query = $conn->prepare("
        SELECT rc.crew_name, rc.crew_id 
        FROM Crew_Members cm 
        JOIN Repair_Crews rc ON cm.crew_id = rc.crew_id 
        WHERE cm.user_id = ?
    ");
    $old_crew_query->bind_param("i", $user_id);
    $old_crew_query->execute();
    $old_crew_result = $old_crew_query->get_result();
    
    if ($old_crew_result->num_rows > 0) {
        $old_crew_info = $old_crew_result->fetch_assoc();
        $old_crew_id = $old_crew_info['crew_id'];
        
        // ✅ CHECK FOR ACTIVE WORK ORDERS (In Progress only)
        $active_work_query = $conn->prepare("
            SELECT wo.work_order_id, wo.start_date, r.description, s.status_name, l.address
            FROM Work_Orders wo
            JOIN Reports r ON wo.report_id = r.report_id
            JOIN Statuses s ON wo.status_id = s.status_id
            LEFT JOIN Locations l ON r.report_id = l.report_id
            WHERE wo.crew_id = ?
            AND s.status_name = 'In Progress'
            ORDER BY wo.start_date DESC
        ");
        $active_work_query->bind_param("i", $old_crew_id);
        $active_work_query->execute();
        $active_work_orders = $active_work_query->get_result();
        $active_count = $active_work_orders->num_rows;
        $active_work_query->close();
        
        // If has active work and NOT confirmed, show warning
        if ($active_count > 0 && !$confirmed) {
            // Store warning data in session for display
            $_SESSION['transfer_warning'] = [
                'user_id' => $user_id,
                'staff_name' => $staff_info['first_name'] . ' ' . $staff_info['last_name'],
                'old_crew' => $old_crew_info['crew_name'],
                'new_crew' => $crew['crew_name'],
                'active_count' => $active_count,
                'work_orders' => []
            ];
            
            // Store work order details (max 5 for display)
            $active_work_orders->data_seek(0);
            $count = 0;
            while ($wo = $active_work_orders->fetch_assoc()) {
                if ($count < 5) {
                    $_SESSION['transfer_warning']['work_orders'][] = [
                        'id' => $wo['work_order_id'],
                        'description' => $wo['description'],
                        'address' => $wo['address'],
                        'start_date' => $wo['start_date']
                    ];
                }
                $count++;
            }
            
            // Redirect to show warning modal
            redirect(SITE_URL . 'admin/manage_crew_members.php?id=' . $crew_id . '&show_warning=1');
        } else {
            // No active work OR confirmed - proceed with transfer
            
            // Remove from old crew
            $remove_stmt = $conn->prepare("DELETE FROM Crew_Members WHERE user_id = ?");
            $remove_stmt->bind_param("i", $user_id);
            $remove_stmt->execute();
            $remove_stmt->close();
            
            // Add to new crew
            $add_stmt = $conn->prepare("INSERT INTO Crew_Members (crew_id, user_id) VALUES (?, ?)");
            $add_stmt->bind_param("ii", $crew_id, $user_id);
            
            if ($add_stmt->execute()) {
                if ($active_count > 0) {
                    showSuccess('Staff member transferred successfully! Note: ' . $active_count . ' active work order(s) remain with "' . htmlspecialchars($old_crew_info['crew_name']) . '" and will be completed by remaining team members.');
                } else {
                    showSuccess('Staff member transferred from "' . htmlspecialchars($old_crew_info['crew_name']) . '" to "' . htmlspecialchars($crew['crew_name']) . '" successfully!');
                }
                
                // Clear warning data
                unset($_SESSION['transfer_warning']);
                redirect(SITE_URL . 'admin/manage_crew_members.php?id=' . $crew_id);
            } else {
                showError('Failed to transfer staff member.');
            }
            $add_stmt->close();
        }
    } else {
        showError('Staff member is not currently in any crew.');
    }
    $old_crew_query->close();
}

// Handle Remove Member
if (isset($_GET['remove'])) {
    $user_id = intval($_GET['remove']);
    
    $delete_stmt = $conn->prepare("DELETE FROM Crew_Members WHERE crew_id = ? AND user_id = ?");
    $delete_stmt->bind_param("ii", $crew_id, $user_id);
    
    if ($delete_stmt->execute()) {
        showSuccess('Staff member removed from crew successfully!');
        redirect(SITE_URL . 'admin/manage_crew_members.php?id=' . $crew_id);
    } else {
        showError('Failed to remove staff member.');
    }
    $delete_stmt->close();
}

// Get current crew members
$members_query = $conn->prepare("
    SELECT u.user_id, u.username, u.first_name, u.last_name, u.email, u.phone_number
    FROM Users u
    JOIN Crew_Members cm ON u.user_id = cm.user_id
    WHERE cm.crew_id = ? AND u.user_type = 'staff'
    ORDER BY u.first_name, u.last_name
");
$members_query->bind_param("i", $crew_id);
$members_query->execute();
$members = $members_query->get_result();

// Get available staff (not in this crew) - Shows all staff with current crew info
$available_staff = $conn->query("
    SELECT u.user_id, u.username, u.first_name, u.last_name, u.email,
           rc.crew_name as current_crew, rc.crew_id as current_crew_id
    FROM Users u
    LEFT JOIN Crew_Members cm ON u.user_id = cm.user_id
    LEFT JOIN Repair_Crews rc ON cm.crew_id = rc.crew_id
    WHERE u.user_type = 'staff' 
    AND (cm.crew_id IS NULL OR cm.crew_id != $crew_id)
    ORDER BY 
        CASE WHEN cm.crew_id IS NULL THEN 0 ELSE 1 END,
        u.first_name, u.last_name
");

require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="crews.php">Manage Crews</a></li>
        <li class="breadcrumb-item active">Manage Members</li>
    </ol>
</nav>

<!-- Permanent info banner - Custom styled to prevent Bootstrap JS interference -->
<div class="mb-3 p-3 border rounded" style="background-color: #cff4fc; border-color: #0dcaf0 !important; border-width: 1px;">
    <i class="fas fa-info-circle text-info"></i> <strong>Crew Membership Rule:</strong> 
    Each staff member can only belong to ONE repair crew at a time. 
    If a staff member is already in another crew, use the <strong>Transfer</strong> option to move them to this crew.
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-users"></i> Crew Members: <?php echo htmlspecialchars($crew['crew_name']); ?></h4>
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
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($member = $members->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($member['username']); ?></td>
                                        <td><?php echo htmlspecialchars($member['email']); ?></td>
                                        <td><?php echo htmlspecialchars($member['phone_number'] ?? 'N/A'); ?></td>
                                        <td>
                                            <a href="?id=<?php echo $crew_id; ?>&remove=<?php echo $member['user_id']; ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Remove this member from the crew?');">
                                                <i class="fas fa-user-minus"></i> Remove
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <!-- Custom warning box - stable and permanent -->
                    <div class="p-3 border rounded" style="background-color: #fff3cd; border-color: #ffc107 !important; border-width: 1px;">
                        <i class="fas fa-exclamation-triangle text-warning"></i>
                        <strong>No Members:</strong> This crew has no staff members assigned yet. Add members from the form below.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-user-plus"></i> Add/Transfer Staff</h5>
            </div>
            <div class="card-body">
                <!-- Custom info box - stable and permanent -->
                <div class="p-2 border rounded mb-3" style="background-color: #cff4fc; border-color: #0dcaf0 !important; border-width: 1px;">
                    <i class="fas fa-info-circle text-info"></i> <small><strong>Rule:</strong> Each staff member can only be in ONE crew at a time.</small>
                </div>
                
                <?php if ($available_staff->num_rows > 0): ?>
                    <?php 
                    $available_staff->data_seek(0); 
                    $free_staff = [];
                    $assigned_staff = [];
                    
                    while ($staff = $available_staff->fetch_assoc()) {
                        if (empty($staff['current_crew'])) {
                            $free_staff[] = $staff;
                        } else {
                            $assigned_staff[] = $staff;
                        }
                    }
                    ?>
                    
                    <?php if (!empty($free_staff)): ?>
                        <h6 class="text-success"><i class="fas fa-user-check"></i> Available Staff (No Crew)</h6>
                        <form method="POST" action="" class="mb-3">
                            <div class="mb-3">
                                <label for="user_id_free" class="form-label">Select Staff *</label>
                                <select class="form-select" id="user_id_free" name="user_id" required>
                                    <option value="">-- Choose Staff --</option>
                                    <?php foreach ($free_staff as $staff): ?>
                                        <option value="<?php echo $staff['user_id']; ?>">
                                            <?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name'] . ' (' . $staff['username'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <button type="submit" name="add_member" class="btn btn-success w-100">
                                <i class="fas fa-plus"></i> Add to Crew
                            </button>
                        </form>
                        <hr>
                    <?php endif; ?>
                    
                    <?php if (!empty($assigned_staff)): ?>
                        <h6 class="text-warning"><i class="fas fa-exchange-alt"></i> Transfer from Other Crew</h6>
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="user_id_transfer" class="form-label">Select Staff *</label>
                                <select class="form-select" id="user_id_transfer" name="user_id" required>
                                    <option value="">-- Choose Staff --</option>
                                    <?php foreach ($assigned_staff as $staff): ?>
                                        <option value="<?php echo $staff['user_id']; ?>">
                                            <?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?> 
                                            <small>(Currently in: <?php echo htmlspecialchars($staff['current_crew']); ?>)</small>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">Staff will be moved from their current crew to this crew</small>
                            </div>
                            
                            <button type="submit" name="transfer_member" class="btn btn-warning w-100">
                                <i class="fas fa-exchange-alt"></i> Transfer to This Crew
                            </button>
                            <small class="text-muted d-block mt-2"><i class="fas fa-info-circle"></i> System will check for active work orders before transfer</small>
                        </form>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <!-- Custom info box - stable and permanent -->
                    <div class="p-3 border rounded" style="background-color: #cff4fc; border-color: #0dcaf0 !important; border-width: 1px;">
                        <i class="fas fa-info-circle text-info"></i>
                        <p class="mb-0">All staff members are already in this crew.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Crew Info</h5>
            </div>
            <div class="card-body">
                <p><strong>Crew Name:</strong><br><?php echo htmlspecialchars($crew['crew_name']); ?></p>
                <p><strong>Contact:</strong><br><?php echo htmlspecialchars($crew['contact_person']); ?></p>
                <p><strong>Phone:</strong><br><?php echo htmlspecialchars($crew['contact_phone']); ?></p>
                <?php if ($crew['equipment']): ?>
                    <p><strong>Equipment:</strong><br><?php echo nl2br(htmlspecialchars($crew['equipment'])); ?></p>
                <?php endif; ?>
                
                <hr>
                
                <a href="edit_crew.php?id=<?php echo $crew_id; ?>" class="btn btn-warning btn-sm w-100 mb-2">
                    <i class="fas fa-edit"></i> Edit Crew Details
                </a>
                <a href="crews.php" class="btn btn-secondary btn-sm w-100">
                    <i class="fas fa-arrow-left"></i> Back to Crews
                </a>
            </div>
        </div>
    </div>
</div>

<!-- ⚠️ TRANSFER WARNING MODAL -->
<?php if (isset($_GET['show_warning']) && isset($_SESSION['transfer_warning'])): 
    $warning = $_SESSION['transfer_warning'];
?>
<div class="modal show" id="transferWarningModal" tabindex="-1" style="display: block; background: rgba(0,0,0,0.7);" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle"></i> Transfer Warning - Active Work Orders
                </h5>
            </div>
            <div class="modal-body">
                <!-- Custom warning box - NOT using Bootstrap alert classes to prevent JS interference -->
                <div class="mb-3 p-3 border rounded" style="background-color: #fff3cd; border-color: #ffc107 !important;">
                    <strong>Staff Member:</strong> <?php echo htmlspecialchars($warning['staff_name']); ?><br>
                    <strong>Current Crew:</strong> <?php echo htmlspecialchars($warning['old_crew']); ?><br>
                    <strong>Transfer To:</strong> <?php echo htmlspecialchars($warning['new_crew']); ?>
                </div>
                
                <h6 class="text-danger">
                    <i class="fas fa-exclamation-circle"></i> 
                    This staff member has <?php echo $warning['active_count']; ?> ACTIVE work order(s):
                </h6>
                
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>WO ID</th>
                                <th>Description</th>
                                <th>Location</th>
                                <th>Start Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($warning['work_orders'] as $wo): ?>
                                <tr>
                                    <td>#<?php echo $wo['id']; ?></td>
                                    <td><?php echo htmlspecialchars(substr($wo['description'], 0, 50)); ?><?php echo strlen($wo['description']) > 50 ? '...' : ''; ?></td>
                                    <td><?php echo htmlspecialchars($wo['address']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($wo['start_date'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if ($warning['active_count'] > 5): ?>
                        <p class="text-muted text-center"><small>...and <?php echo $warning['active_count'] - 5; ?> more work order(s)</small></p>
                    <?php endif; ?>
                </div>
                
                <!-- Custom info box - NOT using Bootstrap alert classes to prevent JS interference -->
                <div class="p-3 border rounded" style="background-color: #cff4fc; border-color: #0dcaf0 !important;">
                    <h6><i class="fas fa-info-circle"></i> Important Information:</h6>
                    <ul class="mb-0">
                        <li>These work orders will <strong>REMAIN</strong> with <strong><?php echo htmlspecialchars($warning['old_crew']); ?></strong></li>
                        <li><strong><?php echo htmlspecialchars($warning['staff_name']); ?></strong> will <strong>NO LONGER</strong> see these work orders after transfer</li>
                        <li>Other members of <strong><?php echo htmlspecialchars($warning['old_crew']); ?></strong> will need to continue/complete this work</li>
                        <li>This staff member will start seeing work orders for <strong><?php echo htmlspecialchars($warning['new_crew']); ?></strong> immediately</li>
                    </ul>
                </div>
                
                <h6 class="text-center mt-3"><strong>Are you sure you want to proceed with the transfer?</strong></h6>
            </div>
            <div class="modal-footer">
                <a href="manage_crew_members.php?id=<?php echo $crew_id; ?>" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel Transfer
                </a>
                <form method="POST" action="" style="display: inline;">
                    <input type="hidden" name="user_id" value="<?php echo $warning['user_id']; ?>">
                    <input type="hidden" name="transfer_confirmed" value="yes">
                    <button type="submit" name="transfer_member" class="btn btn-warning">
                        <i class="fas fa-exchange-alt"></i> Yes, Transfer Anyway
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Keep modal stable and visible - custom boxes won't be affected by Bootstrap JS
document.addEventListener('DOMContentLoaded', function() {
    var modal = document.getElementById('transferWarningModal');
    if (modal) {
        // Ensure modal stays visible
        modal.style.display = 'block';
        document.body.classList.add('modal-open');
        document.body.style.overflow = 'hidden';
        
        // Prevent ESC key and click-outside from closing (modal already has data-bs-backdrop="static")
        modal.addEventListener('hide.bs.modal', function(e) {
            e.preventDefault();
            return false;
        });
    }
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
