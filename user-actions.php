<?php
// Start output buffering at the very beginning
ob_start();
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || !in_array('manage_users', $_SESSION['permissions'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// For GET requests (like get_user)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'get_user':
            // Clear any previous output
            ob_end_clean();
            // Start fresh buffer
            ob_start();
            header('Content-Type: application/json');
            
            if (!isset($_GET['id'])) {
                echo json_encode(['success' => false, 'message' => 'Missing user ID']);
                ob_end_flush();
                exit();
            }
            
            $userId = $_GET['id'];
        
            try {
                // First get user data
                $stmt = $db->prepare("SELECT id, username, email FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
                if ($user) {
                    // Then get roles separately
                    $stmt = $db->prepare("SELECT role_id FROM user_roles WHERE user_id = ?");
                    $stmt->execute([$userId]);
                    $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    $user['roles'] = $roles ?: [];
                    echo json_encode(['success' => true, 'user' => $user]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'User not found']);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            }
            ob_end_flush();
            exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'add':
            $username = $_POST['username'] ?? '';
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
            $roles = $_POST['roles'] ?? [];

            if (empty($username) || empty($email) || empty($password) || empty($roles)) {
                header('Location: user-management.php?error=empty_fields');
                exit();
            }

            try {
                $db->beginTransaction();

                // Insert user
                $stmt = $db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                $stmt->execute([
                    $username,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT)
                ]);
                $userId = $db->lastInsertId();

                // Assign roles
                $stmt = $db->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
                foreach ($roles as $roleId) {
                    $stmt->execute([$userId, $roleId]);
                }

                // Log the action in audit trail
                $stmt = $db->prepare("INSERT INTO users_audits (user_id, action_type, page, ip_address, user_agent, platform) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'Create',
                    'user-management.php',
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT'],
                    PHP_OS
                ]);

                $db->commit();
                header('Location: user-management.php?success=user_added');
            } catch (Exception $e) {
                $db->rollBack();
                header('Location: user-management.php?error=database_error');
            }
            break;

        case 'edit':
            $userId = $_POST['user_id'] ?? '';
            $username = $_POST['username'] ?? '';
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? ''; // Optional: leave blank to keep current
            $roles = $_POST['roles'] ?? [];

            if (empty($userId) || empty($username) || empty($email) || empty($roles)) {
                header('Location: user-management.php?error=empty_fields');
                exit();
            }

            try {
                $db->beginTransaction();

                // Update user details
                $sql = "UPDATE users SET username = ?, email = ? WHERE id = ?";
                $params = [$username, $email, $userId];

                if (!empty($password)) {
                    $sql = "UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?";
                    $params = [$username, $email, password_hash($password, PASSWORD_DEFAULT), $userId];
                }

                $stmt = $db->prepare($sql);
                $stmt->execute($params);

                // Update user roles
                $stmt = $db->prepare("DELETE FROM user_roles WHERE user_id = ?");
                $stmt->execute([$userId]);

                $stmt = $db->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
                foreach ($roles as $roleId) {
                    $stmt->execute([$userId, $roleId]);
                }

                // Log the action in audit trail - corrected table name and fields
                $stmt = $db->prepare("INSERT INTO users_audits (user_id, action_type, page, ip_address, user_agent, platform) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'Modify',  // Changed from 'Edit' to 'Modify'
                    'user-management.php',
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT'],
                    PHP_OS
                ]);

                $db->commit();
                header('Location: user-management.php?success=user_updated');
            } catch (Exception $e) {
                $db->rollBack();
                header('Location: user-management.php?error=database_error');
            }
            exit();
            break;

        case 'delete':
            $userId = $_POST['user_id'] ?? '';

            if (empty($userId)) {
                header('Location: user-management.php?error=missing_id');
                exit();
            }

            try {
                $db->beginTransaction();

                // Get username for audit log before deleting
                $stmt = $db->prepare("SELECT username FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                $username = $user['username'] ?? 'Unknown User';

                // First, update the user_id to NULL in users_audits
                $stmt = $db->prepare("UPDATE users_audits SET user_id = NULL WHERE user_id = ?");
                $stmt->execute([$userId]);

                // Delete user roles
                $stmt = $db->prepare("DELETE FROM user_roles WHERE user_id = ?");
                $stmt->execute([$userId]);

                // Delete user
                $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$userId]);

                // Log the deletion in audit trail
                $stmt = $db->prepare("INSERT INTO users_audits (user_id, action_type, page, ip_address, user_agent, platform) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'Delete',
                    'user-management.php',
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT'],
                    PHP_OS
                ]);

                $db->commit();
                echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
            } catch (Exception $e) {
                $db->rollBack();
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            }
            exit();

        case 'get_user':
            // Ensure no output before JSON response
            ob_end_clean(); // Change from ob_clean to ob_end_clean
            header('Content-Type: application/json');
            
            if (!isset($_GET['id'])) {
                echo json_encode(['success' => false, 'message' => 'Missing user ID']);
                exit();
            }
            
            $userId = $_GET['id'];
        
            try {
                // First get user data
                $stmt = $db->prepare("SELECT id, username, email FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
                if ($user) {
                    // Then get roles separately
                    $stmt = $db->prepare("SELECT role_id FROM user_roles WHERE user_id = ?");
                    $stmt->execute([$userId]);
                    $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    $user['roles'] = $roles ?: [];
                    echo json_encode(['success' => true, 'user' => $user]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'User not found']);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            }
            exit(); // Make sure to exit after sending JSON response

        // Add other actions (edit, delete) here
    }
}