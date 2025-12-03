<?php
session_start();
require_once 'config/database.php';
require 'vendor/autoload.php'; // You'll need to install PhpSpreadsheet via Composer

use PhpOffice\PhpSpreadsheet\IOFactory;

if (!isset($_SESSION['user_id']) || !in_array('manage_enrollment', $_SESSION['permissions'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Handle GET requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['action']) && $_GET['action'] === 'get_sessions') {
        header('Content-Type: application/json');
        
        $stmt = $db->prepare("SELECT DISTINCT session FROM academic_session WHERE cohort = ? ORDER BY session");
        $stmt->execute([$_GET['cohort']]);
        $sessions = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        echo json_encode(['sessions' => $sessions]);
        exit();
    }
}

// Handle POST requests (file upload)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_FILES['xlsxFile']) || $_FILES['xlsxFile']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('No file uploaded or upload error');
        }

        $cohort = $_POST['cohort'] ?? '';
        if (empty($cohort)) {
            throw new Exception('Cohort is required');
        }

        // Load the Excel file
        $spreadsheet = IOFactory::load($_FILES['xlsxFile']['tmp_name']);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();

        // Remove header row
        array_shift($rows);

        $db->beginTransaction();
        $duplicates = 0;
        $inserted = 0;

        foreach ($rows as $row) {
            $studentId = $row[38]; // Column AM (Student ID)
            $studentHash = hash('sha256', $studentId . $cohort);

            // Check for duplicate
            $stmt = $db->prepare("SELECT COUNT(*) FROM students WHERE student_hash = ?");
            $stmt->execute([$studentHash]);
            if ($stmt->fetchColumn() > 0) {
                $duplicates++;
                continue;
            }

            // Insert new record
            $stmt = $db->prepare("INSERT INTO students (cohort, student_hash, submission_id, zone, lga, school, 
                enumerator_name, enumerator_phone, student_class, gps_coordinates, student_name, student_nin, 
                student_picture_url, gender, date_of_birth, is_disabled, disability_type, visual_impairment, 
                hearing_impairment, physical_impairment, intellectual_impairment, communication_impairment, 
                school_distance, has_textbooks, has_uniform, has_writing_materials, has_school_bag, 
                caregiver_name, caregiver_phone, caregiver_address, caregiver_community, caregiver_gender, 
                caregiver_qualification, caregiver_employment_status, student_id, account_number, bank_name, 
                caregiver_picture_url, caregiver_nin, caregiver_bvn) 
                VALUES (?, ?, UUID(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmt->execute([
                $cohort, $studentHash, $row[0], $row[1], $row[2], $row[3], $row[4], $row[7],
                $row[8], $row[13], $row[14], $row[16], $row[17], $row[18], $row[19], $row[20],
                $row[21], $row[22], $row[23], $row[24], $row[25], $row[26], $row[27], $row[28],
                $row[29], $row[30], $row[31], $row[32], $row[33], $row[34], $row[35], $row[36],
                $row[37], $row[38], $row[39], $row[40], $row[42], $row[43], $row[44]
            ]);

            $inserted++;
        }

        // Log the action in audit trail
        $stmt = $db->prepare("INSERT INTO users_audits (user_id, action_type, page, ip_address, user_agent, platform) 
            VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_SESSION['user_id'],
            'Create',
            'enrollment-management.php',
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT'],
            PHP_OS
        ]);

        $db->commit();

        $_SESSION['success'] = "Successfully uploaded $inserted records. Skipped $duplicates duplicate records.";
        header('Location: enrollment-management.php');
        exit();

    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $_SESSION['error'] = 'Error: ' . $e->getMessage();
        header('Location: enrollment-management.php');
        exit();
    }
}