<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || !in_array('manage_enrollment', $_SESSION['permissions'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Fetch cohorts from academic_session table
$stmt = $db->query("SELECT DISTINCT cohort FROM academic_session ORDER BY cohort");
$cohorts = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Fetch sessions if cohort is selected
$sessions = [];
if (isset($_GET['cohort'])) {
    $stmt = $db->prepare("SELECT DISTINCT session FROM academic_session WHERE cohort = ? ORDER BY session");
    $stmt->execute([$_GET['cohort']]);
    $sessions = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Include header
include 'partials/header.php';
?>

<div class="container-fluid">
    <div class="row">
     

        <!-- Main content -->
        <main class="px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Enrollment Management</h1>
            </div>

            <!-- Upload Section -->
            <div class="card mb-4">
                <div class="card-header">
                    <h4>Upload Enrollment Data</h4>
                </div>
                <div class="card-body">
                    <form id="uploadForm" action="enrollment-actions.php" method="POST" enctype="multipart/form-data">
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label for="cohort" class="form-label">Cohort</label>
                                <select class="form-select" id="cohort" name="cohort" required>
                                    <option value="">Select Cohort</option>
                                    <?php foreach ($cohorts as $cohort): ?>
                                        <option value="<?php echo htmlspecialchars($cohort); ?>">
                                            <?php echo htmlspecialchars($cohort); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="session" class="form-label">Session</label>
                                <select class="form-select" id="session" name="session" required>
                                    <option value="">Select Session</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="xlsxFile" class="form-label">XLSX File</label>
                                <input type="file" class="form-control" id="xlsxFile" name="xlsxFile" accept=".xlsx" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Upload</button>
                    </form>
                </div>
            </div>

            <!-- Enrollment Records Section -->
            <div class="card">
                <div class="card-header">
                    <h4>Enrollment Records</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="enrollmentTable" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>Student Picture</th>
                                    <th>Caregiver Picture</th>
                                    <th>Student ID</th>
                                    <th>Student Name</th>
                                    <th>Class</th>
                                    <th>School Name</th>
                                    <th>Date of Birth</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $stmt = $db->query("SELECT * FROM students ORDER BY upload_date DESC");
                                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
                                    $studentPicture = $row['student_picture_url'] ?: '/assets/img/placeholder.png';
                                    $caregiverPicture = $row['caregiver_picture_url'] ?: '/assets/img/placeholder.png';
                                ?>
                                <tr>
                                    <td><img src="<?php echo htmlspecialchars($studentPicture); ?>" alt="Student" class="img-thumbnail" style="width: 50px; height: 50px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,.1); object-fit: cover;"></td>
                                    <td><img src="<?php echo htmlspecialchars($caregiverPicture); ?>" alt="Caregiver" class="img-thumbnail" style="width: 50px; height: 50px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,.1); object-fit: cover;"></td>
                                    <td><?php echo htmlspecialchars($row['student_id']); ?></td>
                                    <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['student_class']); ?></td>
                                    <td><?php echo htmlspecialchars($row['school']); ?></td>
                                    <td><?php echo htmlspecialchars(date('Y-m-d', strtotime($row['date_of_birth']))); ?></td>
                                    <td>
                                        <button class="btn btn-info btn-sm" onclick="viewDetails('<?php echo $row['id']; ?>')">Details</button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#enrollmentTable').DataTable({
        "drawCallback": function( settings ) {
            // After each draw, check all images in the table
            $('#enrollmentTable img').each(function() {
                const imgElement = this;
                // Check if the image has failed to load (complete and naturalWidth/Height are 0)
                // and if it's not already the placeholder
                if (imgElement.complete && (imgElement.naturalWidth === 0 || imgElement.naturalHeight === 0) && imgElement.src !== '/assets/img/placeholder.png') {
                    imgElement.src = '/assets/img/placeholder.png';
                }
            });
        }
    });

    // Handle cohort change
    $('#cohort').change(function() {
        const cohort = $(this).val();
        const sessionSelect = $('#session');
        
        sessionSelect.html('<option value="">Select Session</option>');
        
        if (cohort) {
            $.get('enrollment-actions.php', { action: 'get_sessions', cohort: cohort }, function(data) {
                data.sessions.forEach(function(session) {
                    sessionSelect.append(`<option value="${session}">${session}</option>`);
                });
            });
        }
    });

    // Removed the separate $('#enrollmentTable').on('error', 'img', function() { ... });
    // The drawCallback handles image loading issues more reliably for DataTables.
});

function viewDetails(id) {
    // Implement details view functionality later
    alert('Details view will be implemented later');
}
</script>

<?php include 'partials/footer.php'; ?>