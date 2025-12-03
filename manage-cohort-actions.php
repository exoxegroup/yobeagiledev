<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || !in_array('manage_cohort', $_SESSION['permissions'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Handle GET requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'get_cohort':
            ob_end_clean();
            header('Content-Type: application/json');
            
            if (!isset($_GET['id'])) {
                echo json_encode(['success' => false, 'message' => 'Missing cohort ID']);
                exit();
            }
            
            try {
                $stmt = $db->prepare("SELECT * FROM manage_cohort WHERE id = ?");
                $stmt->execute([$_GET['id']]);
                $cohort = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($cohort) {
                    echo json_encode(['success' => true, 'cohort' => $cohort]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Cohort not found']);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            }
            exit();
    }
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'add':
            try {
                // Verify academic session exists
                $stmt = $db->prepare("SELECT cohort FROM academic_session WHERE id = ?");
                $stmt->execute([$_POST['academic_session_id']]);
                $session = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$session) {
                    $_SESSION['error'] = "No academic session record is found for this cohort, please create academic session record for this record before proceeding";
                    header('Location: manage-cohort.php');
                    exit();
                }

                // If status is Active, update all other records to Completed
                if ($_POST['status'] === 'Active') {
                    $stmt = $db->prepare("UPDATE manage_cohort SET status = 'Completed' WHERE status = 'Active'");
                    $stmt->execute();
                }

                // Insert new cohort
                $stmt = $db->prepare("INSERT INTO manage_cohort (academic_session_id, description, status, created_by) VALUES (?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['academic_session_id'],
                    $_POST['description'],
                    $_POST['status'],
                    $_SESSION['user_id']
                ]);

                // Log the action
                $cohort_id = $db->lastInsertId();
                // In the 'add' case:
                $stmt = $db->prepare("INSERT INTO users_audits (user_id, action_type, page, ip_address, user_agent, platform) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'Create',  // Make sure it's exactly 'Create'
                    'manage-cohort.php',
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT'],
                    PHP_OS
                ]);

                // In the 'edit' case:
                $stmt = $db->prepare("INSERT INTO users_audits (user_id, action_type, page, ip_address, user_agent, platform) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'Modify',  // Make sure it's exactly 'Modify'
                    'manage-cohort.php',
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT'],
                    PHP_OS
                ]);

                // In the 'delete' case:
                $stmt = $db->prepare("INSERT INTO users_audits (user_id, action_type, page, ip_address, user_agent, platform) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'Delete',  // Make sure it's exactly 'Delete'
                    'manage-cohort.php',
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT'],
                    PHP_OS
                ]);

                $_SESSION['success'] = 'Cohort added successfully';
            } catch (Exception $e) {
                $_SESSION['error'] = 'Error adding cohort: ' . $e->getMessage();
            }
            header('Location: manage-cohort.php');
            exit();

        case 'edit':
            try {
                // Verify academic session exists
                $stmt = $db->prepare("SELECT cohort FROM academic_session WHERE id = ?");
                $stmt->execute([$_POST['academic_session_id']]);
                $session = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$session) {
                    $_SESSION['error'] = "No academic session record is found for this cohort, please create academic session record for this record before proceeding";
                    header('Location: manage-cohort.php');
                    exit();
                }

                // If status is being set to Active, update all other records to Completed
                if ($_POST['status'] === 'Active') {
                    $stmt = $db->prepare("UPDATE manage_cohort SET status = 'Completed' WHERE id != ? AND status = 'Active'");
                    $stmt->execute([$_POST['id']]);
                }

                // Update cohort
                $stmt = $db->prepare("UPDATE manage_cohort SET academic_session_id = ?, description = ?, status = ? WHERE id = ?");
                $stmt->execute([
                    $_POST['academic_session_id'],
                    $_POST['description'],
                    $_POST['status'],
                    $_POST['id']
                ]);

                // Log the action
                $stmt = $db->prepare("INSERT INTO users_audits (user_id, action_type, page, ip_address, user_agent, platform) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'Modify',
                    'manage-cohort.php',
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT'],
                    PHP_OS
                ]);

                $_SESSION['success'] = 'Cohort updated successfully';
            } catch (Exception $e) {
                $_SESSION['error'] = 'Error updating cohort: ' . $e->getMessage();
            }
            header('Location: manage-cohort.php');
            exit();

        case 'delete':
            try {
                $stmt = $db->prepare("DELETE FROM manage_cohort WHERE id = ?");
                $stmt->execute([$_POST['id']]);

                // Log the action
                $stmt = $db->prepare("INSERT INTO users_audits (user_id, action_type, page, ip_address, user_agent, platform) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'Delete',
                    'manage-cohort.php',
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT'],
                    PHP_OS
                ]);

                $_SESSION['success'] = 'Cohort deleted successfully';
            } catch (Exception $e) {
                $_SESSION['error'] = 'Error deleting cohort: ' . $e->getMessage();
            }
            header('Location: manage-cohort.php');
            exit();
    }
}