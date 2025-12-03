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

$roleId = $_GET['role_id'] ?? null;
$roleDetails = null;
$rolePermissions = [];

if ($roleId) {
    try {
        // Get role details
        $stmtRole = $pdo->prepare("SELECT id, name, description FROM roles WHERE id = :id");
        $stmtRole->execute([':id' => $roleId]);
        $roleDetails = $stmtRole->fetch(PDO::FETCH_ASSOC);

        if ($roleDetails) {
            // Get permissions for the specific role
            $stmtPermissions = $pdo->prepare("
                SELECT p.id, p.name, p.description
                FROM permissions p
                JOIN role_permissions rp ON p.id = rp.permission_id
                WHERE rp.role_id = :role_id
                ORDER BY p.name
            ");
            $stmtPermissions->execute([':role_id' => $roleId]);
            $rolePermissions = $stmtPermissions->fetchAll(PDO::FETCH_ASSOC);

            logUserAction($pdo, $_SESSION['user_id'], 'View', 'Role Details: ' . $roleDetails['name']);
        } else {
            // Role not found, redirect or show error
            header('Location: roles-management.php?error=Role not found');
            exit();
        }
    } catch (PDOException $e) {
        // Handle database error
        header('Location: roles-management.php?error=Database error: ' . urlencode($e->getMessage()));
        exit();
    }
} else {
    // No role ID provided, redirect or show error
    header('Location: roles-management.php?error=No role ID provided');
    exit();
}

?>


            <?php include 'partials/header.php'; // Includes Bootstrap CSS and DataTables CSS ?>

            <div class="container-fluid">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="card mt-4">
                            <div class="card-header">
                                <h2>Role Details: <?php echo htmlspecialchars($roleDetails['name'] ?? 'N/A'); ?></h2>
                            </div>
                            <div class="card-body">
                                <p><strong>Description:</strong> <?php echo htmlspecialchars($roleDetails['description'] ?? 'N/A'); ?></p>
                                <h4>Assigned Permissions:</h4>
                                <ul class="list-group">
                                    <?php if (!empty($rolePermissions)): ?>
                                        <?php foreach ($rolePermissions as $permission): ?>
                                            <li class="list-group-item">
                                                <strong><?php echo htmlspecialchars($permission['name']); ?></strong>: <?php echo htmlspecialchars($permission['description']); ?>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <li class="list-group-item">No permissions assigned to this role.</li>
                                    <?php endif; ?>
                                </ul>
                                <a href="roles-management.php" class="btn btn-secondary mt-3"><i class="fas fa-arrow-left"></i> Back to Roles Management</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php include 'partials/footer.php'; // Includes Bootstrap JS and DataTables JS ?>
   