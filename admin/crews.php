<?php
$pageTitle = "Manage Crews - Admin";
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$conn = getDBConnection();

// Handle Delete Crew
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $crew_id = intval($_GET['id']);
    
    // Check if crew has active work orders
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM Work_Orders WHERE crew_id = ? AND status_id NOT IN (SELECT status_id FROM Statuses WHERE status_name IN ('Resolved', 'Closed', 'Rejected'))");
    $check_stmt->bind_param("i", $crew_id);
    $check_stmt->execute();
    $active_wo = $check_stmt->get_result()->fetch_assoc()['count'];
    $check_stmt->close();
    
    if ($active_wo > 0) {
        showError("Cannot delete crew with active work orders. Please complete or reassign all work orders first.");
    } else {
        // Delete crew members first
        $conn->query("DELETE FROM Crew_Members WHERE crew_id = $crew_id");
        // Delete crew
        $conn->query("DELETE FROM Repair_Crews WHERE crew_id = $crew_id");
        showSuccess("Crew deleted successfully!");
        redirect(SITE_URL . 'admin/crews.php');
    }
}

// Get all crews with member count
$crews = $conn->query("
    SELECT rc.*, COUNT(cm.user_id) as member_count
    FROM Repair_Crews rc
    LEFT JOIN Crew_Members cm ON rc.crew_id = cm.crew_id
    GROUP BY rc.crew_id
    ORDER BY rc.crew_name
");

require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item active">Manage Crews</li>
    </ol>
</nav>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="fas fa-users-cog"></i> Manage Repair Crews</h1>
    <a href="create_crew.php" class="btn btn-success">
        <i class="fas fa-plus"></i> Create New Crew
    </a>
</div>

<!-- Custom info box - stable and permanent -->
<div class="mb-3 p-3 border rounded" style="background-color: #cff4fc; border-color: #0dcaf0 !important; border-width: 1px;">
    <i class="fas fa-info-circle text-info"></i>
    <strong>Crew Management:</strong> Create and manage repair crews, assign staff members, and track equipment. Each crew can have multiple staff members assigned to handle work orders.
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Crew Name</th>
                        <th>Contact Person</th>
                        <th>Contact Phone</th>
                        <th>Members</th>
                        <th>Equipment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($crews->num_rows > 0): ?>
                        <?php while ($crew = $crews->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $crew['crew_id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($crew['crew_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($crew['contact_person'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($crew['contact_phone'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $crew['member_count'] > 0 ? 'info' : 'secondary'; ?>">
                                        <?php echo $crew['member_count']; ?> member(s)
                                    </span>
                                </td>
                                <td>
                                    <?php if ($crew['equipment']): ?>
                                        <small><?php echo htmlspecialchars(substr($crew['equipment'], 0, 30)) . (strlen($crew['equipment']) > 30 ? '...' : ''); ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">None</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="view_crew.php?id=<?php echo $crew['crew_id']; ?>" class="btn btn-info" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit_crew.php?id=<?php echo $crew['crew_id']; ?>" class="btn btn-warning" title="Edit Crew">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="manage_crew_members.php?id=<?php echo $crew['crew_id']; ?>" class="btn btn-primary" title="Manage Members">
                                            <i class="fas fa-users"></i>
                                        </a>
                                        <a href="?delete=1&id=<?php echo $crew['crew_id']; ?>" 
                                           class="btn btn-danger" 
                                           title="Delete Crew"
                                           onclick="return confirm('Are you sure you want to delete this crew? This action cannot be undone.');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="fas fa-users-slash fa-3x mb-3"></i>
                                <p>No repair crews found. Create your first crew to get started!</p>
                                <a href="create_crew.php" class="btn btn-success">
                                    <i class="fas fa-plus"></i> Create First Crew
                                </a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>
