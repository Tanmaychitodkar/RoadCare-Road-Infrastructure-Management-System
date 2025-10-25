<?php
$pageTitle = "Edit Crew - Admin";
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $crew_name = sanitize($_POST['crew_name']);
    $contact_person = sanitize($_POST['contact_person']);
    $contact_phone = sanitize($_POST['contact_phone']);
    $equipment = sanitize($_POST['equipment']);
    
    // Validation
    $errors = [];
    
    if (empty($crew_name)) {
        $errors[] = 'Crew name is required.';
    }
    
    if (empty($contact_person)) {
        $errors[] = 'Contact person is required.';
    }
    
    if (empty($contact_phone)) {
        $errors[] = 'Contact phone is required.';
    } elseif (!preg_match('/^[0-9\s\-\+\(\)]{10,15}$/', $contact_phone)) {
        $errors[] = 'Invalid phone number format.';
    }
    
    // Check if crew name already exists (excluding current crew)
    $check_stmt = $conn->prepare("SELECT crew_id FROM Repair_Crews WHERE crew_name = ? AND crew_id != ?");
    $check_stmt->bind_param("si", $crew_name, $crew_id);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        $errors[] = 'A crew with this name already exists.';
    }
    $check_stmt->close();
    
    if (empty($errors)) {
        $update_stmt = $conn->prepare("UPDATE Repair_Crews SET crew_name = ?, contact_person = ?, contact_phone = ?, equipment = ? WHERE crew_id = ?");
        $update_stmt->bind_param("ssssi", $crew_name, $contact_person, $contact_phone, $equipment, $crew_id);
        
        if ($update_stmt->execute()) {
            showSuccess('Crew updated successfully!');
            redirect(SITE_URL . 'admin/crews.php');
        } else {
            showError('Failed to update crew. Please try again.');
        }
        $update_stmt->close();
    } else {
        foreach ($errors as $error) {
            showError($error);
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="crews.php">Manage Crews</a></li>
        <li class="breadcrumb-item active">Edit Crew #<?php echo $crew_id; ?></li>
    </ol>
</nav>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card">
            <div class="card-header bg-warning">
                <h4 class="mb-0"><i class="fas fa-edit"></i> Edit Crew: <?php echo htmlspecialchars($crew['crew_name']); ?></h4>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="crew_name" class="form-label">Crew Name *</label>
                        <input type="text" class="form-control" id="crew_name" name="crew_name" required
                               value="<?php echo htmlspecialchars($crew['crew_name']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="contact_person" class="form-label">Contact Person *</label>
                        <input type="text" class="form-control" id="contact_person" name="contact_person" required
                               value="<?php echo htmlspecialchars($crew['contact_person']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="contact_phone" class="form-label">Contact Phone *</label>
                        <input type="tel" class="form-control" id="contact_phone" name="contact_phone" required
                               value="<?php echo htmlspecialchars($crew['contact_phone']); ?>" pattern="[0-9\s\-\+\(\)]{10,15}">
                    </div>
                    
                    <div class="mb-3">
                        <label for="equipment" class="form-label">Equipment & Resources</label>
                        <textarea class="form-control" id="equipment" name="equipment" rows="4"><?php echo htmlspecialchars($crew['equipment']); ?></textarea>
                    </div>
                    
                    <hr class="my-4">
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-between">
                        <a href="crews.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-warning btn-lg">
                            <i class="fas fa-save"></i> Update Crew
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
