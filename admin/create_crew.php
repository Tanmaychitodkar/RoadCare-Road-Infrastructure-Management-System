<?php
$pageTitle = "Create New Crew - Admin";
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$conn = getDBConnection();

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
    
    // Check if crew name already exists
    $check_stmt = $conn->prepare("SELECT crew_id FROM Repair_Crews WHERE crew_name = ?");
    $check_stmt->bind_param("s", $crew_name);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        $errors[] = 'A crew with this name already exists.';
    }
    $check_stmt->close();
    
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO Repair_Crews (crew_name, contact_person, contact_phone, equipment) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $crew_name, $contact_person, $contact_phone, $equipment);
        
        if ($stmt->execute()) {
            $new_crew_id = $stmt->insert_id;
            showSuccess('Crew created successfully! You can now assign staff members to this crew.');
            redirect(SITE_URL . 'admin/manage_crew_members.php?id=' . $new_crew_id);
        } else {
            showError('Failed to create crew. Please try again.');
        }
        $stmt->close();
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
        <li class="breadcrumb-item active">Create New Crew</li>
    </ol>
</nav>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h4 class="mb-0"><i class="fas fa-plus-circle"></i> Create New Repair Crew</h4>
            </div>
            <div class="card-body">
                <!-- Custom info box - stable and permanent -->
                <div class="p-3 border rounded mb-3" style="background-color: #cff4fc; border-color: #0dcaf0 !important; border-width: 1px;">
                    <i class="fas fa-info-circle text-info"></i>
                    <strong>Creating a Crew:</strong> Fill in the crew details below. After creating the crew, you'll be able to assign staff members to it.
                </div>
                
                <form method="POST" action="" id="createCrewForm">
                    <div class="mb-3">
                        <label for="crew_name" class="form-label">Crew Name *</label>
                        <input type="text" class="form-control" id="crew_name" name="crew_name" required
                               placeholder="e.g., Emergency Repair Team, Highway Maintenance Crew">
                        <small class="text-muted">Enter a unique name for this repair crew.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="contact_person" class="form-label">Contact Person *</label>
                        <input type="text" class="form-control" id="contact_person" name="contact_person" required
                               placeholder="e.g., John Smith">
                        <small class="text-muted">Name of the primary contact person or supervisor.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="contact_phone" class="form-label">Contact Phone *</label>
                        <input type="tel" class="form-control" id="contact_phone" name="contact_phone" required
                               placeholder="e.g., +1-234-567-8900" pattern="[0-9\s\-\+\(\)]{10,15}">
                        <small class="text-muted">Phone number for emergency contact.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="equipment" class="form-label">Equipment & Resources</label>
                        <textarea class="form-control" id="equipment" name="equipment" rows="4"
                                  placeholder="List equipment, vehicles, and tools available to this crew...&#10;e.g., Excavator, 2 Dump Trucks, Asphalt Paver, Safety Cones, Road Marking Machine"></textarea>
                        <small class="text-muted">Describe the equipment and resources available to this crew (optional).</small>
                    </div>
                    
                    <hr class="my-4">
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-between">
                        <a href="crews.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-check"></i> Create Crew
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Real-time validation
document.getElementById('crew_name').addEventListener('input', function() {
    if (this.value.length >= 3) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    } else {
        this.classList.remove('is-valid');
        this.classList.add('is-invalid');
    }
});

document.getElementById('contact_phone').addEventListener('input', function() {
    const phonePattern = /^[0-9\s\-\+\(\)]{10,15}$/;
    if (phonePattern.test(this.value)) {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    } else {
        this.classList.remove('is-valid');
        this.classList.add('is-invalid');
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
