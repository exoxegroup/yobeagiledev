<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || !in_array('manage_users', $_SESSION['permissions'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get all users with their roles
$stmt = $db->query("SELECT u.*, GROUP_CONCAT(r.name) as roles 
                    FROM users u 
                    LEFT JOIN user_roles ur ON u.id = ur.user_id 
                    LEFT JOIN roles r ON ur.role_id = r.id 
                    GROUP BY u.id");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all roles for the dropdown
$stmt = $db->query("SELECT * FROM roles");
$roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'partials/header.php'; ?>

<div class="container-fluid">
    <h2 class="mb-4">User Management</h2>
    
    <!-- Add User Form (Initially Hidden) -->
    <div id="addUserForm" class="card mb-4" style="display: none;">
        <div class="card-header">
            <h5 class="mb-0">Add New User</h5>
        </div>
        <div class="card-body">
            <form action="user-actions.php" method="POST">
                <div class="mb-3">
                    <label for="new_username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="new_username" name="username" required>
                </div>
                <div class="mb-3">
                    <label for="new_email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="new_email" name="email" required>
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="new_password" name="password" required>
                </div>
                <div class="mb-3">
                    <label for="new_roles" class="form-label">Roles</label>
                    <select multiple class="form-select" id="new_roles" name="roles[]" required>
                        <?php foreach ($roles as $role): ?>
                        <option value="<?php echo $role['id']; ?>">
                            <?php echo htmlspecialchars($role['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <input type="hidden" name="action" value="add">
                <button type="submit" class="btn btn-primary">Add User</button>
                <button type="button" class="btn btn-secondary" onclick="hideAddForm()">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Edit User Form (Initially Hidden) -->
    <div id="editUserForm" class="card mb-4" style="display: none;">
        <div class="card-header">
            <h5 class="mb-0">Edit User</h5>
        </div>
        <div class="card-body">
            <form action="user-actions.php" method="POST">
                <div class="mb-3">
                    <label for="edit_username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="edit_username" name="username" required>
                </div>
                <div class="mb-3">
                    <label for="edit_email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="edit_email" name="email" required>
                </div>
                <div class="mb-3">
                    <label for="edit_password" class="form-label">New Password (leave blank to keep current)</label>
                    <input type="password" class="form-control" id="edit_password" name="password">
                </div>
                <div class="mb-3">
                    <label for="edit_roles" class="form-label">Roles</label>
                    <select multiple class="form-select" id="edit_roles" name="roles[]" required>
                        <?php foreach ($roles as $role): ?>
                        <option value="<?php echo $role['id']; ?>">
                            <?php echo htmlspecialchars($role['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <input type="hidden" name="user_id" id="edit_user_id">
                <input type="hidden" name="action" value="edit">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <button type="button" class="btn btn-secondary" onclick="hideEditForm()">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Users</h5>
            <button type="button" class="btn btn-primary" onclick="showAddForm()">
                <i class="bi bi-plus"></i> Add User
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Roles</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr id="user_row_<?php echo $user['id']; ?>">
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['roles'] ?? 'No roles'); ?></td>
                            <td><?php echo htmlspecialchars($user['created_at']); ?></td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick="showEditForm(<?php echo $user['id']; ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="deleteUser(<?php echo $user['id']; ?>)">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>