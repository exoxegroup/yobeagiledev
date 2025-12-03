<?php
session_start();
require_once 'config/database.php';

// Initialize database connection
$database = new Database();
$pdo = $database->getConnection();

// Function to get user's friendly user agent
function get_friendly_user_agent() {
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    $browser = 'Unknown Browser';
    $os = 'Unknown OS';

    // Detect Operating System
    if (preg_match('/windows nt (\d+\.\d+)/i', $user_agent, $matches)) {
        $os_version = floatval($matches[1]);
        if ($os_version >= 10.0) $os = 'Windows 10/11';
        else if ($os_version == 6.3) $os = 'Windows 8.1';
        else if ($os_version == 6.2) $os = 'Windows 8';
        else if ($os_version == 6.1) $os = 'Windows 7';
        else if ($os_version == 6.0) $os = 'Windows Vista';
        else if ($os_version == 5.1) $os = 'Windows XP';
        else $os = 'Windows';
    } elseif (preg_match('/mac os x/i', $user_agent)) {
        $os = 'macOS';
    } elseif (preg_match('/android/i', $user_agent)) {
        $os = 'Android';
    } elseif (preg_match('/iphone|ipad|ipod/i', $user_agent)) {
        $os = 'iOS';
    } elseif (preg_match('/linux/i', $user_agent)) {
        $os = 'Linux';
    }

    // Detect Browser
    if (preg_match('/MSIE/i', $user_agent) && !preg_match('/Opera/i', $user_agent)) {
        $browser = 'Internet Explorer';
    } elseif (preg_match('/Firefox/i', $user_agent)) {
        $browser = 'Firefox';
    } elseif (preg_match('/Chrome/i', $user_agent)) {
        $browser = 'Chrome';
    } elseif (preg_match('/Safari/i', $user_agent)) {
        $browser = 'Safari';
    } elseif (preg_match('/Opera/i', $user_agent)) {
        $browser = 'Opera';
    } elseif (preg_match('/Edge/i', $user_agent)) {
        $browser = 'Edge';
    } elseif (preg_match('/Trident/i', $user_agent)) {
        $browser = 'Internet Explorer'; // For IE11
    }

    return $browser . ' on ' . $os;
}

// Function to get browser platform
function get_browser_platform() {
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    
    if (strpos($user_agent, 'Android') !== false) {
        return 'Android';
    } elseif (strpos($user_agent, 'iPhone') !== false || strpos($user_agent, 'iPad') !== false) {
        return 'iOS';
    } else {
        return 'PC';
    }
}

// Function to log user actions
function logUserAction($db, $user_id, $action_type, $page) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $friendly_user_agent = get_friendly_user_agent();
    $platform = get_browser_platform();
    
    $stmt = $db->prepare("INSERT INTO users_audits (user_id, action_type, page, ip_address, user_agent, platform) 
                         VALUES (:user_id, :action_type, :page, :ip_address, :user_agent, :platform)");
    
    return $stmt->execute([
        ':user_id' => $user_id,
        ':action_type' => $action_type,
        ':page' => $page,
        ':ip_address' => $ip,
        ':user_agent' => $friendly_user_agent,
        ':platform' => $platform
    ]);
}

// Check if user is logged in and is superadmin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header('Location: login.php');
    exit();
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];

    $action = $_POST['action'] ?? '';
    $user_id = $_SESSION['user_id'] ?? null;

    switch ($action) {
        case 'add_role':
            $roleName = trim($_POST['roleName'] ?? '');
            $roleDescription = trim($_POST['roleDescription'] ?? '');

            if (empty($roleName)) {
                $response['message'] = 'Role name cannot be empty.';
            } else if (strtolower($roleName) === 'superadmin') {
                $response['message'] = 'The role name "superadmin" is reserved and cannot be added.';
            } else {
                try {
                    // Check if role name already exists
                    $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM roles WHERE name = :name");
                    $stmtCheck->execute([':name' => $roleName]);
                    if ($stmtCheck->fetchColumn() > 0) {
                        $response['message'] = 'This role already exists, and cannot be added.';
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO roles (name, description) VALUES (:name, :description)");
                        $stmt->execute([':name' => $roleName, ':description' => $roleDescription]);
                        logUserAction($pdo, $user_id, 'Create', 'Role: ' . $roleName);
                        $response['success'] = true;
                        $response['message'] = 'Role added successfully.';
                    }
                } catch (PDOException $e) {
                    $response['message'] = 'Error adding role: ' . $e->getMessage();
                }
            }
            break;

        case 'edit_role':
            $roleId = $_POST['roleId'] ?? null;
            $roleName = trim($_POST['roleName'] ?? '');
            $roleDescription = trim($_POST['roleDescription'] ?? '');

            if (empty($roleName) || empty($roleId)) {
                $response['message'] = 'Role ID and name cannot be empty.';
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE roles SET name = :name, description = :description WHERE id = :id");
                    $stmt->execute([':name' => $roleName, ':description' => $roleDescription, ':id' => $roleId]);
                    logUserAction($pdo, $user_id, 'Modify', 'Role: ' . $roleName);
                    $response['success'] = true;
                    $response['message'] = 'Role updated successfully.';
                } catch (PDOException $e) {
                    $response['message'] = 'Error updating role: ' . $e->getMessage();
                }
            }
            break;

        case 'delete_role':
            $roleId = $_POST['roleId'] ?? null;

            if (empty($roleId)) {
                $response['message'] = 'Role ID cannot be empty.';
            } else {
                try {
                    // Prevent deletion of superadmin role
                    $stmt = $pdo->prepare("SELECT name FROM roles WHERE id = :id");
                    $stmt->execute([':id' => $roleId]);
                    $role = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($role && $role['name'] === 'superadmin') {
                        $response['message'] = 'Superadmin role cannot be deleted.';
                    } else {
                        $pdo->beginTransaction();
                        // Delete from role_permissions first
                        $stmt = $pdo->prepare("DELETE FROM role_permissions WHERE role_id = :role_id");
                        $stmt->execute([':role_id' => $roleId]);

                        // Delete from user_roles
                        $stmt = $pdo->prepare("DELETE FROM user_roles WHERE role_id = :role_id");
                        $stmt->execute([':role_id' => $roleId]);

                        // Delete the role
                        $stmt = $pdo->prepare("DELETE FROM roles WHERE id = :id");
                        $stmt->execute([':id' => $roleId]);
                        $pdo->commit();

                        logUserAction($pdo, $user_id, 'Delete', 'Role ID: ' . $roleId);
                        $response['success'] = true;
                        $response['message'] = 'Role deleted successfully.';
                    }
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    $response['message'] = 'Error deleting role: ' . $e->getMessage();
                }
            }
            break;

        case 'get_permissions':
            $roleId = $_POST['roleId'] ?? null;
            if (empty($roleId)) {
                $response['message'] = 'Role ID is required.';
            } else {
                try {
                    // Get all available permissions
                    $allPermissionsStmt = $pdo->query("SELECT id, name, description FROM permissions ORDER BY name");
                    $allPermissions = $allPermissionsStmt->fetchAll(PDO::FETCH_ASSOC);

                    // Get permissions for the specific role
                    $rolePermissionsStmt = $pdo->prepare("SELECT permission_id FROM role_permissions WHERE role_id = :role_id");
                    $rolePermissionsStmt->execute([':role_id' => $roleId]);
                    $currentRolePermissions = $rolePermissionsStmt->fetchAll(PDO::FETCH_COLUMN);

                    $response['success'] = true;
                    $response['allPermissions'] = $allPermissions;
                    $response['currentRolePermissions'] = $currentRolePermissions;
                } catch (PDOException $e) {
                    $response['message'] = 'Error fetching permissions: ' . $e->getMessage();
                }
            }
            break;

        case 'update_permissions':
            $roleId = $_POST['roleId'] ?? null;
            $selectedPermissions = $_POST['permissions'] ?? []; // Array of permission IDs

            if (empty($roleId)) {
                $response['message'] = 'Role ID is required.';
            } else {
                try {
                    $pdo->beginTransaction();

                    // Delete existing permissions for the role
                    $stmt = $pdo->prepare("DELETE FROM role_permissions WHERE role_id = :role_id");
                    $stmt->execute([':role_id' => $roleId]);

                    // Insert new permissions
                    if (!empty($selectedPermissions)) {
                        $insertSql = "INSERT INTO role_permissions (role_id, permission_id) VALUES ";
                        $values = [];
                        foreach ($selectedPermissions as $permissionId) {
                            $values[] = "({$roleId}, {$permissionId})";
                        }
                        $insertSql .= implode(', ', $values);
                        $pdo->exec($insertSql);
                    }

                    $pdo->commit();
                    logUserAction($pdo, $user_id, 'Modify', 'Permissions for Role ID: ' . $roleId);
                    $response['success'] = true;
                    $response['message'] = 'Permissions updated successfully.';
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    $response['message'] = 'Error updating permissions: ' . $e->getMessage();
                }
            }
            break;

        case 'get_roles':
            try {
                $stmt = $pdo->query("SELECT id, name, description FROM roles");
                $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $response['success'] = true;
                $response['roles'] = $roles;
            } catch (PDOException $e) {
                $response['message'] = 'Error fetching roles: ' . $e->getMessage();
            }
            break;

        case 'get_role_details': // This case will be removed as it's now handled by roles-permission.php
            $response['message'] = 'This action is no longer handled via AJAX. Please use roles-permission.php.';
            break;

        default:
            $response['message'] = 'Invalid action.';
            break;
    }

    echo json_encode($response);
    exit();
}

// Log 'View' action when the page is accessed
logUserAction($pdo, $_SESSION['user_id'], 'View', 'Roles Management');

// Fetch all roles
$stmt = $pdo->query("SELECT id, name, description FROM roles ORDER BY created_at DESC");
$roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<?php include 'partials/header.php'; ?>
            <div class="container-fluid">
                <h2 class="mb-4">Roles Management</h2>
                
                <!-- Add Role Button -->
                <div class="mb-3">
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRoleModal">Add New Role</button>
                </div>

                <div class="card">
                    <div class="card-header">
                        Roles List
                    </div>
                    <div class="card-body">
                        <table id="rolesTable" class="table table-striped table-bordered" style="width:100%">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($roles as $role): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($role['id']); ?></td>
                                        <td><?php echo htmlspecialchars($role['name']); ?></td>
                                        <td><?php echo htmlspecialchars($role['description']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-info btn-edit-role" data-id="<?php echo $role['id']; ?>" data-name="<?php echo htmlspecialchars($role['name']); ?>" data-description="<?php echo htmlspecialchars($role['description']); ?>">Edit</button>
                                            <button class="btn btn-sm btn-warning btn-manage-permissions" data-id="<?php echo $role['id']; ?>" data-name="<?php echo htmlspecialchars($role['name']); ?>">Permissions</button>
                                            <?php if ($role['name'] !== 'superadmin'): ?>
                                                <button class="btn btn-sm btn-danger btn-delete-role" data-id="<?php echo $role['id']; ?>">Delete</button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Add Role Modal -->
                <div class="modal fade" id="addRoleModal" tabindex="-1" aria-labelledby="addRoleModalLabel" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="addRoleModalLabel">Add New Role</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <form id="addRoleForm">
                                    <div class="mb-3">
                                        <label for="roleName" class="form-label">Role Name</label>
                                        <input type="text" class="form-control" id="roleName" name="roleName" required>
                                        <small class="form-text text-muted">Enter a unique name for the role (e.g., editor, viewer).</small>
                                    </div>
                                    <div class="mb-3">
                                        <label for="roleDescription" class="form-label">Description</label>
                                        <textarea class="form-control" id="roleDescription" name="roleDescription" rows="3"></textarea>
                                        <small class="form-text text-muted">Briefly describe what this role can do.</small>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="button" class="btn btn-primary" id="saveRoleButton">Save Role</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Edit Role Modal (Structure similar to Add Role Modal) -->
                <div class="modal fade" id="editRoleModal" tabindex="-1" aria-labelledby="editRoleModalLabel" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="editRoleModalLabel">Edit Role</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <form id="editRoleForm">
                                    <input type="hidden" id="editRoleId" name="editRoleId">
                                    <div class="mb-3">
                                        <label for="editRoleName" class="form-label">Role Name</label>
                                        <input type="text" class="form-control" id="editRoleName" name="editRoleName" required>
                                        <small class="form-text text-muted">Role name must be unique.</small>
                                    </div>
                                    <div class="mb-3">
                                        <label for="editRoleDescription" class="form-label">Description</label>
                                        <textarea class="form-control" id="editRoleDescription" name="editRoleDescription" rows="3"></textarea>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="button" class="btn btn-primary" id="updateRoleButton">Update Role</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Manage Permissions Modal -->
                <div class="modal fade" id="managePermissionsModal" tabindex="-1" aria-labelledby="managePermissionsModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="managePermissionsModalLabel">Manage Permissions for <span id="permissionRoleName"></span></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <form id="managePermissionsForm">
                                    <input type="hidden" id="permissionsRoleId" name="permissionsRoleId">
                                    <p class="text-muted">Select the permissions this role should have.</p>
                                    <div id="permissionsList" class="mb-3">
                                        <!-- Permissions will be loaded here by JavaScript -->
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="button" class="btn btn-primary" id="savePermissionsButton">Save Permissions</button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

<?php include 'partials/footer.php'; ?>

<script>
$(document).ready(function() {
    // Initialize DataTable with AJAX data source
    var rolesTable = $('#rolesTable').DataTable({
        "processing": true,
        "serverSide": false, // Set to false for client-side processing with AJAX data
        "ajax": {
            "url": "roles-management.php",
            "type": "POST",
            "data": { action: 'get_roles' }, // Action to fetch roles
            "dataSrc": "roles" // DataTables expects the data array under the key 'roles'
        },
        "columns": [
            { "data": "id" },
            { "data": "name" },
            { "data": "description" },
            {
                "data": null,
                "render": function(data, type, row) {
                    var buttons = '';
                    var isSuperadmin = row.name.toLowerCase() === 'superadmin';

                    // Always show view button, now links to roles-permission.php
                    buttons += `<a href="roles-permission.php?role_id=${row.id}" class="btn btn-info btn-sm view-btn me-1" title="View Details"><i class="fas fa-eye"></i> Details</a>`;

                    if (!isSuperadmin) {
                        buttons += `<button class="btn btn-primary btn-sm edit-btn me-1" data-id="${row.id}" data-name="${htmlspecialchars(row.name)}" data-description="${htmlspecialchars(row.description)}" title="Edit Role"><i class="fas fa-edit"></i> Edit</button>`;
                        buttons += `<button class="btn btn-warning btn-sm permissions-btn me-1" data-id="${row.id}" data-name="${htmlspecialchars(row.name)}" title="Manage Permissions"><i class="fas fa-shield-alt"></i> Permissions</button>`;
                        buttons += `<button class="btn btn-danger btn-sm delete-btn" data-id="${row.id}" title="Delete Role"><i class="fas fa-trash"></i> Delete</button>`;
                    } else {
                        // Disabled buttons for superadmin
                        buttons += `<button class="btn btn-primary btn-sm me-1" disabled title="Cannot Edit Superadmin Role"><i class="fas fa-edit"></i> Edit</button>`;
                        buttons += `<button class="btn btn-warning btn-sm me-1" disabled title="Cannot Manage Superadmin Permissions"><i class="fas fa-shield-alt"></i> Permissions</button>`;
                        buttons += `<button class="btn btn-danger btn-sm" disabled title="Cannot Delete Superadmin Role"><i class="fas fa-trash"></i> Delete</button>`;
                    }
                    return buttons;
                }
            }
        ]
    });

    // Function to reload DataTable
    function reloadRolesTable() {
        rolesTable.ajax.reload(null, false); // Reloads data without resetting pagination
    }

    // Handle Add Role
    $('#saveRoleButton').on('click', function() {
        var roleName = $('#addRoleForm #roleName').val();
        var roleDescription = $('#addRoleForm #roleDescription').val();

        $.ajax({
            url: 'roles-management.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'add_role',
                roleName: roleName,
                roleDescription: roleDescription
            },
            success: function(response) {
                if (response.success) {
                    alert(response.message);
                    $('#addRoleModal').modal('hide');
                    $('#addRoleForm')[0].reset();
                    reloadRolesTable(); // Reload DataTables
                } else {
                    alert(response.message);
                }
            },
            error: function(xhr, status, error) {
                alert('AJAX Error: ' + status + ' - ' + error);
            }
        });
    });

    // Handle Edit Role - Populate Modal
    $(document).on('click', '.edit-btn', function() {
        var roleId = $(this).data('id');
        var roleName = $(this).data('name');
        var roleDescription = $(this).data('description');
        
        $('#editRoleId').val(roleId);
        $('#editRoleName').val(roleName);
        $('#editRoleDescription').val(roleDescription);
        
        $('#editRoleModal').modal('show');
    });

    // Handle Update Role
    $('#updateRoleButton').on('click', function() {
        var roleId = $('#editRoleId').val();
        var roleName = $('#editRoleName').val();
        var roleDescription = $('#editRoleDescription').val();

        $.ajax({
            url: 'roles-management.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'edit_role',
                roleId: roleId,
                roleName: roleName,
                roleDescription: roleDescription
            },
            success: function(response) {
                if (response.success) {
                    alert(response.message);
                    $('#editRoleModal').modal('hide');
                    reloadRolesTable(); // Reload DataTables
                } else {
                    alert(response.message);
                }
            },
            error: function(xhr, status, error) {
                alert('AJAX Error: ' + status + ' - ' + error);
            }
        });
    });

    // Handle Delete Role
    $(document).on('click', '.delete-btn', function() {
        var roleId = $(this).data('id');
        if (confirm('Are you sure you want to delete this role? This action cannot be undone.')) {
            $.ajax({
                url: 'roles-management.php',
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'delete_role',
                    roleId: roleId
                },
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        reloadRolesTable(); // Reload DataTables
                    } else {
                        alert(response.message);
                    }
                },
                error: function(xhr, status, error) {
                    alert('AJAX Error: ' + status + ' - ' + error);
                }
            });
        }
    });

    // Handle Manage Permissions - Populate Modal
    $(document).on('click', '.permissions-btn', function() {
        var roleId = $(this).data('id');
        var roleName = $(this).data('name');
        $('#permissionsRoleId').val(roleId);
        $('#permissionRoleName').text(roleName);
        
        $.ajax({
            url: 'roles-management.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'get_permissions',
                roleId: roleId
            },
            success: function(response) {
                if (response.success) {
                    var permissionsList = $('#permissionsList');
                    permissionsList.empty(); // Clear previous permissions

                    $.each(response.allPermissions, function(index, permission) {
                        var isChecked = $.inArray(permission.id.toString(), response.currentRolePermissions) !== -1 ? 'checked' : '';
                        permissionsList.append(
                            '<div class="form-check">' +
                                '<input class="form-check-input" type="checkbox" value="' + permission.id + '" id="permission_' + permission.id + '" name="permissions[]" ' + isChecked + '>' +
                                '<label class="form-check-label" for="permission_' + permission.id + '">' +
                                    htmlspecialchars(permission.name) + ' - ' + htmlspecialchars(permission.description) +
                                '</label>' +
                            '</div>'
                        );
                    });
                    $('#managePermissionsModal').modal('show');
                } else {
                    alert(response.message);
                }
            },
            error: function(xhr, status, error) {
                alert('AJAX Error: ' + status + ' - ' + error);
            }
        });
    });

    // Handle Save Permissions
    $('#savePermissionsButton').on('click', function() {
        var roleId = $('#permissionsRoleId').val();
        var selectedPermissions = [];
        $('#permissionsList input[type="checkbox"]:checked').each(function() {
            selectedPermissions.push($(this).val());
        });

        $.ajax({
            url: 'roles-management.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'update_permissions',
                roleId: roleId,
                permissions: selectedPermissions
            },
            success: function(response) {
                if (response.success) {
                    alert(response.message);
                    $('#managePermissionsModal').modal('hide');
                } else {
                    alert(response.message);
                }
            },
            error: function(xhr, status, error) {
                alert('AJAX Error: ' + status + ' - ' + error);
            }
        });
    });

    // View Role Details
    // This section is no longer needed as the 'Details' button now links directly to roles-permission.php
    // $(document).on('click', '.view-btn', function() {
    //     var id = $(this).data('id');
    //     $.ajax({
    //         url: 'roles-management.php',
    //         type: 'POST',
    //         data: { action: 'get_role_details', roleId: id },
    //         dataType: 'json',
    //         success: function(response) {
    //             if (response.success) {
    //                 $('#detailsRoleName').text(response.roleDetails.name);
    //                 $('#detailsRoleDescription').text(response.roleDetails.description);
    //                 var permissionsListHtml = '';
    //                 if (response.rolePermissions.length > 0) {
    //                     response.rolePermissions.forEach(function(permission) {
    //                         permissionsListHtml += `<li class="list-group-item">${htmlspecialchars(permission.name)} - ${htmlspecialchars(permission.description)}</li>`;
    //                     });
    //                 } else {
    //                     permissionsListHtml += `<li class="list-group-item">No permissions assigned.</li>`;
    //                 }
    //                 $('#detailsRolePermissions').html(permissionsListHtml);
    //                 $('#roleDetailsModal').modal('show');
    //             } else {
    //                 alert(response.message);
    //             }
    //         },
    //         error: function(xhr, status, error) {
    //             alert('An error occurred: ' + xhr.responseText);
    //         }
    //     });
    // });
    // <div class="modal fade" id="roleDetailsModal" tabindex="-1" aria-labelledby="roleDetailsModalLabel" aria-hidden="true">
    //     <div class="modal-dialog modal-lg">
    //         <div class="modal-content">
    //             <div class="modal-header">
    //                 <h5 class="modal-title" id="roleDetailsModalLabel">Role Details: <span id="detailsRoleName"></span></h5>
    //                 <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
    //             </div>
    //             <div class="modal-body">
    //                 <p><strong>Description:</strong> <span id="detailsRoleDescription"></span></p>
    //                 <h6 class="mt-3">Permissions:</h6>
    //                 <ul class="list-group" id="detailsRolePermissions"></ul>
    //             </div>
    //             <div class="modal-footer">
    //                 <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
    //             </div>
    //         </div>
    //     </div>
    // </div>

});

// Helper function for HTML escaping
function htmlspecialchars(str) {
    var map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return str.replace(/[&<>"]'/g, function(m) { return map[m]; });
}
</script>