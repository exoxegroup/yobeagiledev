<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || !in_array('manage_cohort', $_SESSION['permissions'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Log page visit
try {
    $stmt = $db->prepare("INSERT INTO users_audits (user_id, action_type, page, ip_address, user_agent, platform) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_SESSION['user_id'],
        'View',
        'manage-cohort.php',
        $_SERVER['REMOTE_ADDR'],
        $_SERVER['HTTP_USER_AGENT'],
        PHP_OS
    ]);
} catch (Exception $e) {
    // Log error silently to not interrupt page load
    error_log('Error logging page visit: ' . $e->getMessage());
}

// Get all cohort records with academic session details
$stmt = $db->query("SELECT mc.*, acs.cohort, acs.term, acs.session, u.username as created_by_name 
                    FROM manage_cohort mc 
                    JOIN academic_session acs ON mc.academic_session_id = acs.id 
                    LEFT JOIN users u ON mc.created_by = u.id 
                    ORDER BY acs.cohort ASC, FIELD(acs.term, '1st', '2nd', '3rd'), acs.session ASC");
$cohorts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get available academic sessions for dropdown
$sessions_stmt = $db->query("SELECT id, cohort, term, session FROM academic_session ORDER BY cohort ASC, FIELD(term, '1st', '2nd', '3rd'), session ASC");
$academic_sessions = $sessions_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'partials/header.php'; ?>

<div class="container-fluid">
    <h2 class="mb-4">Cohort Management</h2>
    
    <!-- Add Cohort Form (Initially Hidden) -->
    <div id="addCohortForm" class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Add New Cohort</h5>
        </div>
        <div class="card-body">
            <form action="manage-cohort-actions.php" method="POST">
                <div class="mb-3">
                    <label for="academic_session_id" class="form-label">Academic Session</label>
                    <select class="form-select" id="academic_session_id" name="academic_session_id" required>
                        <option value="">Select Academic Session</option>
                        <?php foreach ($academic_sessions as $session): ?>
                        <option value="<?php echo htmlspecialchars($session['id']); ?>">
                            Cohort <?php echo htmlspecialchars($session['cohort']); ?> - 
                            <?php echo htmlspecialchars($session['term']); ?> Term - 
                            <?php echo htmlspecialchars($session['session']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <input type="text" class="form-control" id="description" name="description" required>
                </div>
                <div class="mb-3">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status" required>
                        <option value="Completed">Completed</option>
                        <option value="Active">Active</option>
                    </select>
                </div>
                <input type="hidden" name="action" value="add">
                <button type="submit" class="btn btn-primary">Add Cohort</button>
                <button type="button" class="btn btn-secondary" onclick="hideAddForm()">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Edit Cohort Form (Initially Hidden) -->
    <div id="editCohortForm" class="card mb-4" style="display: none;">
        <div class="card-header">
            <h5 class="mb-0">Edit Cohort</h5>
        </div>
        <div class="card-body">
            <form action="manage-cohort-actions.php" method="POST">
                <div class="mb-3">
                    <label for="edit_academic_session_id" class="form-label">Academic Session</label>
                    <select class="form-select" id="edit_academic_session_id" name="academic_session_id" required>
                        <?php foreach ($academic_sessions as $session): ?>
                        <option value="<?php echo htmlspecialchars($session['id']); ?>">
                            Cohort <?php echo htmlspecialchars($session['cohort']); ?> - 
                            <?php echo htmlspecialchars($session['term']); ?> Term - 
                            <?php echo htmlspecialchars($session['session']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="edit_description" class="form-label">Description</label>
                    <input type="text" class="form-control" id="edit_description" name="description" required>
                </div>
                <div class="mb-3">
                    <label for="edit_status" class="form-label">Status</label>
                    <select class="form-select" id="edit_status" name="status" required>
                        <option value="Completed">Completed</option>
                        <option value="Active">Active</option>
                    </select>
                </div>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <button type="button" class="btn btn-secondary" onclick="hideEditForm()">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Action Buttons -->
    <!-- <div class="mb-4">
        <button class="btn btn-primary" onclick="showAddForm()">Add New Cohort</button>
    </div> -->

    <!-- Cohorts Table -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Cohort</th>
                            <th>Term</th>
                            <th>Session</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Created By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cohorts as $cohort): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($cohort['cohort']); ?></td>
                            <td><?php echo htmlspecialchars($cohort['term']); ?></td>
                            <td><?php echo htmlspecialchars($cohort['session']); ?></td>
                            <td><?php echo htmlspecialchars($cohort['description']); ?></td>
                            <td><?php echo htmlspecialchars($cohort['status']); ?></td>
                            <td><?php echo htmlspecialchars($cohort['created_by_name']); ?></td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick="editCohort(<?php echo $cohort['id']; ?>)">Edit</button>
                                <button class="btn btn-sm btn-danger" onclick="deleteCohort(<?php echo $cohort['id']; ?>)">Delete</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function showAddForm() {
    document.getElementById('addCohortForm').style.display = 'block';
    document.getElementById('editCohortForm').style.display = 'none';
}

function hideAddForm() {
    document.getElementById('addCohortForm').style.display = 'none';
}

function showEditForm() {
    document.getElementById('editCohortForm').style.display = 'block';
    document.getElementById('addCohortForm').style.display = 'none';
}

function hideEditForm() {
    document.getElementById('editCohortForm').style.display = 'none';
}

function editCohort(id) {
    fetch(`manage-cohort-actions.php?action=get_cohort&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('edit_id').value = data.cohort.id;
                document.getElementById('edit_academic_session_id').value = data.cohort.academic_session_id;
                document.getElementById('edit_description').value = data.cohort.description;
                document.getElementById('edit_status').value = data.cohort.status;
                showEditForm();
            } else {
                alert('Error fetching cohort data: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error fetching cohort data');
        });
}

function deleteCohort(id) {
    if (confirm('Are you sure you want to delete this cohort?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'manage-cohort-actions.php';

        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';

        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id';
        idInput.value = id;

        form.appendChild(actionInput);
        form.appendChild(idInput);
        document.body.appendChild(form);
        form.submit();
    }
}

// Initialize DataTable
$(document).ready(function() {
    $('table').DataTable({
        order: [[0, 'asc'], [1, 'asc'], [2, 'asc']],  // Sort by Cohort, Term, Session
        responsive: true
    });
});
</script>

<?php include 'partials/footer.php'; ?>