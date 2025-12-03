<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || !in_array('manage_academic_sessions', $_SESSION['permissions'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get all academic sessions
$stmt = $db->query("SELECT acs.*, u.username as created_by_name 
                    FROM academic_session acs 
                    LEFT JOIN users u ON acs.created_by = u.id 
                    ORDER BY acs.cohort ASC, FIELD(acs.term, '1st', '2nd', '3rd'), acs.session ASC");
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'partials/header.php'; ?>

<div class="container-fluid">
    <h2 class="mb-4">Academic Session Management</h2>
    
    <!-- Add Session Form (Initially Hidden) -->
    <div id="addSessionForm" class="card mb-4" style="display: none;">
        <div class="card-header">
            <h5 class="mb-0">Add New Academic Session</h5>
        </div>
        <div class="card-body">
            <form action="academic-session-actions.php" method="POST">
                <div class="mb-3">
                    <label for="new_cohort" class="form-label">Cohort</label>
                    <input type="number" class="form-control" id="new_cohort" name="cohort" required min="1">
                </div>
                <div class="mb-3">
                    <label for="new_term" class="form-label">Term</label>
                    <select class="form-select" id="new_term" name="term" required>
                        <option value="1st">1st Term</option>
                        <option value="2nd">2nd Term</option>
                        <option value="3rd">3rd Term</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="new_session" class="form-label">Session (e.g., 2024/2025)</label>
                    <input type="text" class="form-control" id="new_session" name="session" required 
                           pattern="\d{4}/\d{4}" title="Format: YYYY/YYYY (e.g., 2024/2025)">
                </div>
                <div class="mb-3">
                    <label for="new_start_date" class="form-label">Start Date</label>
                    <input type="date" class="form-control" id="new_start_date" name="start_date" required>
                </div>
                <div class="mb-3">
                    <label for="new_end_date" class="form-label">End Date</label>
                    <input type="date" class="form-control" id="new_end_date" name="end_date" required>
                </div>
                <input type="hidden" name="action" value="add">
                <button type="submit" class="btn btn-primary">Add Session</button>
                <button type="button" class="btn btn-secondary" onclick="hideAddForm()">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Edit Session Form (Initially Hidden) -->
    <div id="editSessionForm" class="card mb-4" style="display: none;">
        <div class="card-header">
            <h5 class="mb-0">Edit Academic Session</h5>
        </div>
        <div class="card-body">
            <form action="academic-session-actions.php" method="POST">
                <div class="mb-3">
                    <label for="edit_cohort" class="form-label">Cohort</label>
                    <input type="number" class="form-control" id="edit_cohort" name="cohort" required min="1">
                </div>
                <div class="mb-3">
                    <label for="edit_term" class="form-label">Term</label>
                    <select class="form-select" id="edit_term" name="term" required>
                        <option value="1st">1st Term</option>
                        <option value="2nd">2nd Term</option>
                        <option value="3rd">3rd Term</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="edit_session" class="form-label">Session</label>
                    <input type="text" class="form-control" id="edit_session" name="session" required 
                           pattern="\d{4}/\d{4}" title="Format: YYYY/YYYY (e.g., 2024/2025)">
                </div>
                <div class="mb-3">
                    <label for="edit_start_date" class="form-label">Start Date</label>
                    <input type="date" class="form-control" id="edit_start_date" name="start_date" required>
                </div>
                <div class="mb-3">
                    <label for="edit_end_date" class="form-label">End Date</label>
                    <input type="date" class="form-control" id="edit_end_date" name="end_date" required>
                </div>
                <input type="hidden" name="session_id" id="edit_session_id">
                <input type="hidden" name="action" value="edit">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <button type="button" class="btn btn-secondary" onclick="hideEditForm()">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="mb-3">
        <button class="btn btn-primary" onclick="showAddForm()">Add New Session</button>
    </div>

    <!-- Sessions Table -->
    <div class="card">
        <div class="card-body">
            <table id="sessionsTable" class="table table-striped">
                <thead>
                    <tr>
                        <th>Cohort</th>
                        <th>Term</th>
                        <th>Session</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Created By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sessions as $session): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($session['cohort']); ?></td>
                        <td><?php echo htmlspecialchars($session['term']); ?></td>
                        <td><?php echo htmlspecialchars($session['session']); ?></td>
                        <td><?php echo htmlspecialchars($session['start_date']); ?></td>
                        <td><?php echo htmlspecialchars($session['end_date']); ?></td>
                        <td><?php echo htmlspecialchars($session['created_by_name']); ?></td>
                        <td>
                            <button class="btn btn-sm btn-primary" onclick="showEditForm(<?php echo $session['id']; ?>)">Edit</button>
                            <button class="btn btn-sm btn-danger" onclick="deleteSession(<?php echo $session['id']; ?>)">Delete</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?>

<script>
$(document).ready(function() {
    $('#sessionsTable').DataTable({
        order: [[0, 'asc'], [1, 'asc'], [2, 'asc']],
        columnDefs: [
            { orderable: false, targets: 6 } // Disable sorting on Actions column
        ]
    });
});

function showAddForm() {
    document.getElementById('editSessionForm').style.display = 'none';
    document.getElementById('addSessionForm').style.display = 'block';
}

function hideAddForm() {
    document.getElementById('addSessionForm').style.display = 'none';
}

function showEditForm(sessionId) {
    document.getElementById('addSessionForm').style.display = 'none';
    const editForm = document.getElementById('editSessionForm');
    
    // Fetch session data
    fetch(`academic-session-actions.php?action=get_session&id=${sessionId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.session) {
                document.getElementById('edit_cohort').value = data.session.cohort;
                document.getElementById('edit_term').value = data.session.term;
                document.getElementById('edit_session').value = data.session.session;
                document.getElementById('edit_start_date').value = data.session.start_date;
                document.getElementById('edit_end_date').value = data.session.end_date;
                document.getElementById('edit_session_id').value = sessionId;
                
                editForm.style.display = 'block';
            } else {
                alert('Error fetching session data');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error fetching session data');
        });
}

function hideEditForm() {
    document.getElementById('editSessionForm').style.display = 'none';
}

function deleteSession(sessionId) {
    if (confirm('Are you sure you want to delete this session?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'academic-session-actions.php';

        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';

        const sessionInput = document.createElement('input');
        sessionInput.type = 'hidden';
        sessionInput.name = 'session_id';
        sessionInput.value = sessionId;

        form.appendChild(actionInput);
        form.appendChild(sessionInput);
        document.body.appendChild(form);
        form.submit();
    }
}
</script>