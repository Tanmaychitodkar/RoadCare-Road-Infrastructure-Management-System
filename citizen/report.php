<?php
$pageTitle = "Submit Report";
require_once __DIR__ . '/../config/config.php';
requireLogin();

if (!isCitizen()) {
    showError('Only citizens can submit reports.');
    redirect(SITE_URL . 'dashboard.php');
}

$conn = getDBConnection();
$error = '';
$success = '';

// Get issue types
$issue_types = $conn->query("SELECT * FROM IssueTypes ORDER BY issue_type_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $issue_type_id = intval($_POST['issue_type_id']);
    $severity = intval($_POST['severity']);
    $description = sanitize($_POST['description']);
    $latitude = isset($_POST['latitude']) ? floatval($_POST['latitude']) : null;
    $longitude = isset($_POST['longitude']) ? floatval($_POST['longitude']) : null;
    $address = sanitize($_POST['address']);
    $district_ward = sanitize($_POST['district_ward']);
    
    // Validation
    if (empty($issue_type_id) || empty($severity) || empty($description) || empty($address)) {
        $error = 'Please fill in all required fields';
    } elseif ($severity < 1 || $severity > 10) {
        $error = 'Severity must be between 1 and 10';
    } else {
        // Handle image upload
        $image_url = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['image']['tmp_name'];
            $file_type = $_FILES['image']['type'];
            $file_size = $_FILES['image']['size'];
            
            if (!in_array($file_type, ALLOWED_IMAGE_TYPES)) {
                $error = 'Invalid image format. Allowed: JPG, PNG, GIF';
            } elseif ($file_size > MAX_FILE_SIZE) {
                $error = 'File too large. Maximum size: 5MB';
            } else {
                // Create uploads directory if it doesn't exist
                if (!file_exists(UPLOAD_PATH)) {
                    mkdir(UPLOAD_PATH, 0777, true);
                }
                
                $file_ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $file_name = 'report_' . time() . '_' . uniqid() . '.' . $file_ext;
                $upload_file = UPLOAD_PATH . $file_name;
                
                if (move_uploaded_file($file_tmp, $upload_file)) {
                    $image_url = 'uploads/' . $file_name;
                } else {
                    $error = 'Failed to upload image';
                }
            }
        }
        
        if (empty($error)) {
            // Get submitted status
            $status_result = $conn->query("SELECT status_id FROM Statuses WHERE status_name = 'Submitted'");
            $status_id = $status_result->fetch_assoc()['status_id'];
            $user_id = $_SESSION['user_id'];
            
            // Begin transaction
            $conn->begin_transaction();
            
            try {
                // Insert report
                $stmt = $conn->prepare("INSERT INTO Reports (user_id, issue_type_id, status_id, severity, description) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iiiis", $user_id, $issue_type_id, $status_id, $severity, $description);
                $stmt->execute();
                $report_id = $conn->insert_id;
                
                // Insert location
                $stmt = $conn->prepare("INSERT INTO Locations (report_id, latitude, longitude, address, district_ward, image_url) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("iddsss", $report_id, $latitude, $longitude, $address, $district_ward, $image_url);
                $stmt->execute();
                
                $conn->commit();
                showSuccess('Report submitted successfully! Report ID: #' . $report_id);
                redirect(SITE_URL . 'citizen/my_reports.php');
                
            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Failed to submit report. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-plus-circle"></i> Submit New Report</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" enctype="multipart/form-data" id="reportForm">
                    <div class="mb-3">
                        <label for="issue_type_id" class="form-label">Issue Type *</label>
                        <select class="form-select" id="issue_type_id" name="issue_type_id" required>
                            <option value="">Select issue type...</option>
                            <?php while ($type = $issue_types->fetch_assoc()): ?>
                                <option value="<?php echo $type['issue_type_id']; ?>">
                                    <?php echo htmlspecialchars($type['issue_type_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="severity" class="form-label">Severity (1-10) *</label>
                        <input type="range" class="form-range" id="severity" name="severity" min="1" max="10" value="5" oninput="document.getElementById('severityValue').textContent = this.value">
                        <div class="text-center">
                            <span class="badge bg-secondary">Severity: <span id="severityValue">5</span></span>
                            <small class="d-block text-muted mt-1">1 = Low, 10 = Critical</small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description *</label>
                        <textarea class="form-control" id="description" name="description" rows="4" required placeholder="Describe the issue in detail..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label">Address/Location *</label>
                        <textarea class="form-control" id="address" name="address" rows="2" required placeholder="e.g., Main Street, Near City Mall"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="district_ward" class="form-label">District/Ward</label>
                        <input type="text" class="form-control" id="district_ward" name="district_ward" placeholder="e.g., Central Ward">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="latitude" class="form-label">Latitude</label>
                            <input type="text" class="form-control" id="latitude" name="latitude" placeholder="28.6139" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="longitude" class="form-label">Longitude</label>
                            <input type="text" class="form-control" id="longitude" name="longitude" placeholder="77.2090" readonly>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <button type="button" class="btn btn-info btn-sm" onclick="getCurrentLocation()">
                            <i class="fas fa-map-marker-alt"></i> Get Current Location
                        </button>
                    </div>
                    
                    <div class="mb-3">
                        <label for="image" class="form-label">Upload Image</label>
                        <input type="file" class="form-control" id="image" name="image" accept="image/*" onchange="previewImage(this, 'imagePreview')">
                        <small class="text-muted">Maximum file size: 5MB. Allowed formats: JPG, PNG, GIF</small>
                        <div class="mt-2">
                            <img id="imagePreview" src="#" alt="Preview" style="display:none; max-width: 300px; max-height: 300px;" class="img-thumbnail">
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="my_reports.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Submit Report
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function getCurrentLocation() {
    if (navigator.geolocation) {
        showLoading();
        navigator.geolocation.getCurrentPosition(
            function(position) {
                document.getElementById('latitude').value = position.coords.latitude.toFixed(8);
                document.getElementById('longitude').value = position.coords.longitude.toFixed(8);
                hideLoading();
                alert('Location captured successfully!');
            },
            function(error) {
                hideLoading();
                alert('Unable to get location: ' + error.message);
            }
        );
    } else {
        alert('Geolocation is not supported by your browser.');
    }
}
</script>

<?php
closeDBConnection($conn);
require_once __DIR__ . '/../includes/footer.php';
?>
