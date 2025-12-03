<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get filter parameters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$user_filter = isset($_GET['user']) ? $_GET['user'] : '';
$action_filter = isset($_GET['action_type']) ? $_GET['action_type'] : '';
$page_filter = isset($_GET['page']) ? $_GET['page'] : '';

// Base query
$query = "SELECT a.*, u.username, u.full_name, u.designation, r.name as role_name 
          FROM users_audits a 
          LEFT JOIN users u ON a.user_id = u.id 
          LEFT JOIN user_roles ur ON u.id = ur.user_id 
          LEFT JOIN roles r ON ur.role_id = r.id 
          WHERE DATE(a.log_time) BETWEEN :start_date AND :end_date";

// Add filters
if ($user_filter) $query .= " AND u.id = :user_filter";
if ($action_filter) $query .= " AND a.action_type = :action_filter";
if ($page_filter) $query .= " AND a.page = :page_filter";

$query .= " ORDER BY a.log_time DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':start_date', $start_date);
$stmt->bindParam(':end_date', $end_date);
if ($user_filter) $stmt->bindParam(':user_filter', $user_filter);
if ($action_filter) $stmt->bindParam(':action_filter', $action_filter);
if ($page_filter) $stmt->bindParam(':page_filter', $page_filter);
$stmt->execute();

// Get users for filter dropdown
$users_stmt = $db->query("SELECT id, username, full_name FROM users ORDER BY username");
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique pages for filter dropdown
$pages_stmt = $db->query("SELECT DISTINCT page FROM users_audits WHERE page IS NOT NULL ORDER BY page");
$pages = $pages_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Audit Trail - Yobe AGILE MIS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="wrapper">
        <?php include 'includes/sidebar.php'; ?>

        <div id="content">
            <div class="container-fluid">
                <h2 class="mb-4">Users Audit Trail</h2>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Date Range</label>
                                <div class="input-group">
                                    <input type="date" class="form-control" name="start_date" value="<?php echo $start_date; ?>">
                                    <span class="input-group-text">to</span>
                                    <input type="date" class="form-control" name="end_date" value="<?php echo $end_date; ?>">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">User</label>
                                <select class="form-select" name="user">
                                    <option value="">All Users</option>
                                    <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>" <?php echo $user_filter == $user['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($user['username']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Action Type</label>
                                <select class="form-select" name="action_type">
                                    <option value="">All Actions</option>
                                    <option value="Log in" <?php echo $action_filter == 'Log in' ? 'selected' : ''; ?>>Log in</option>
                                    <option value="Log out" <?php echo $action_filter == 'Log out' ? 'selected' : ''; ?>>Log out</option>
                                    <option value="Create" <?php echo $action_filter == 'Create' ? 'selected' : ''; ?>>Create</option>
                                    <option value="Modify" <?php echo $action_filter == 'Modify' ? 'selected' : ''; ?>>Modify</option>
                                    <option value="Delete" <?php echo $action_filter == 'Delete' ? 'selected' : ''; ?>>Delete</option>
                                    <option value="View" <?php echo $action_filter == 'View' ? 'selected' : ''; ?>>View</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Page</label>
                                <!-- Add this where your page dropdown is located in the HTML -->
                                <select name="page" class="form-control">
                                    <option value="">All Pages</option>
                                    <?php foreach ($pages as $page): ?>
                                    <option value="<?php echo htmlspecialchars($page['page']); ?>" <?php echo ($page_filter === $page['page']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($page['page']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary">Apply Filters</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Audit Trail Table -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive"> <!-- Add this wrapper -->
                            <table id="auditTable" class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date/Time</th>
                                        <th>User</th>
                                        <th>Role</th>
                                        <th>Action</th>
                                        <th>Page</th>
                                        <th>Description</th>
                                        <th>IP Address</th>
                                        <th>Platform</th>
                                        <th>User Agent</th> <!-- Changed from Details to User Agent -->
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                    <tr data-id="<?php echo $row['id']; ?>">
                                        <td><?php echo date('Y-m-d H:i:s', strtotime($row['log_time'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                                        <td><?php echo htmlspecialchars($row['role_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['action_type']); ?></td>
                                        <td><?php echo htmlspecialchars($row['page']); ?></td>
                                        <td>
                                            <?php 
                                            echo htmlspecialchars($row['full_name']);
                                            if ($row['designation']) {
                                                echo ' (' . htmlspecialchars($row['designation']) . ')';
                                            }
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['ip_address']); ?></td>
                                        <td><?php echo htmlspecialchars($row['platform']); ?></td>
                                        <td><?php echo htmlspecialchars($row['user_agent']); ?></td> <!-- Display user_agent directly -->
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div> <!-- Close the wrapper -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Removed Audit Details Modal -->

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="assets/js/script.js"></script>
    <script>
        $(document).ready(function() {
            $('#auditTable').DataTable({
                order: [[0, 'desc']],
                pageLength: 25
            });

            // Removed modal handling JavaScript
        });
    </script>
</body>
</html>
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>