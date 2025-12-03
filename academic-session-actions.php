<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || !in_array('manage_academic_sessions', $_SESSION['permissions'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Handle GET requests (like get_session)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'get_session':
            ob_end_clean();
            header('Content-Type: application/json');
            
            if (!isset($_GET['id'])) {
                echo json_encode(['success' => false, 'message' => 'Missing session ID']);
                exit();
            }
            
            try {
                $stmt = $db->prepare("SELECT * FROM academic_session WHERE id = ?");
                $stmt->execute([$_GET['id']]);
                $session = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($session) {
                    echo json_encode(['success' => true, 'session' => $session]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Session not found']);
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
            $cohort = $_POST['cohort'] ?? '';
            $term = $_POST['term'] ?? '';
            $session = $_POST['session'] ?? '';
            $start_date = $_POST['start_date'] ?? '';
            $end_date = $_POST['end_date'] ?? '';

            if (empty($cohort) || empty($term) || empty($session) || empty($start_date) || empty($end_date)) {
                header('Location: academic-session.php?error=empty_fields');
                exit();
            }

            try {
                $db->beginTransaction();

                // Validate term sequence
                $stmt = $db->prepare("SELECT term FROM academic_session WHERE cohort = ? ORDER BY FIELD(term, '1st', '2nd', '3rd') DESC LIMIT 1");
                $stmt->execute([$cohort]);
                $lastTerm = $stmt->fetchColumn();

                if ($lastTerm) {
                    $termOrder = ['1st' => 1, '2nd' => 2, '3rd' => 3];
                    if ($termOrder[$term] <= $termOrder[$lastTerm]) {
                        throw new Exception('Terms must be added in sequence');
                    }
                } elseif ($term !== '1st') {
                    throw new Exception('First term of a cohort must be 1st term');
                }

                // Insert session
                $stmt = $db->prepare("INSERT INTO academic_session (cohort, term, session, start_date, end_date, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $cohort,
                    $term,
                    $session,
                    $start_date,
                    $end_date,
                    $_SESSION['user_id']
                ]);

                // Log the action in audit trail
                $stmt = $db->prepare("INSERT INTO users_audits (user_id, action_type, page, ip_address, user_agent, platform) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'Create',
                    'academic-session.php',
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT'],
                    PHP_OS
                ]);

                $db->commit();
                header('Location: academic-session.php?success=session_added');
            } catch (Exception $e) {
                $db->rollBack();
                header('Location: academic-session.php?error=' . urlencode($e->getMessage()));
            }
            break;

        case 'edit':
            $sessionId = $_POST['session_id'] ?? '';
            $cohort = $_POST['cohort'] ?? '';
            $term = $_POST['term'] ?? '';
            $session = $_POST['session'] ?? '';
            $start_date = $_POST['start_date'] ?? '';
            $end_date = $_POST['end_date'] ?? '';

            if (empty($sessionId) || empty($cohort) || empty($term) || empty($session) || empty($start_date) || empty($end_date)) {
                header('Location: academic-session.php?error=empty_fields');
                exit();
            }

            try {
                $db->beginTransaction();

                // Update session
                $stmt = $db->prepare("UPDATE academic_session SET cohort = ?, term = ?, session = ?, start_date = ?, end_date = ? WHERE id = ?");
                $stmt->execute([
                    $cohort,
                    $term,
                    $session,
                    $start_date,
                    $end_date,
                    $sessionId
                ]);

                // Log the action in audit trail
                $stmt = $db->prepare("INSERT INTO users_audits (user_id, action_type, page, ip_address, user_agent, platform) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'Modify',
                    'academic-session.php',
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT'],
                    PHP_OS
                ]);

                $db->commit();
                header('Location: academic-session.php?success=session_updated');
            } catch (Exception $e) {
                $db->rollBack();
                header('Location: academic-session.php?error=database_error');
            }
            break;

        case 'delete':
            $sessionId = $_POST['session_id'] ?? '';

            if (empty($sessionId)) {
                header('Location: academic-session.php?error=missing_id');
                exit();
            }

            try {
                $db->beginTransaction();

                // Delete session
                $stmt = $db->prepare("DELETE FROM academic_session WHERE id = ?");
                $stmt->execute([$sessionId]);

                // Log the action in audit trail
                $stmt = $db->prepare("INSERT INTO users_audits (user_id, action_type, page, ip_address, user_agent, platform) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'Delete',
                    'academic-session.php',
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT'],
                    PHP_OS
                ]);

                $db->commit();
                header('Location: academic-session.php?success=session_deleted');
            } catch (Exception $e) {
                $db->rollBack();
                header('Location: academic-session.php?error=database_error');
            }
            break;
    }
}