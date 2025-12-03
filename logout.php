<?php
session_start();
require_once 'config/database.php';

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Define logUserAction and related functions here, as they are needed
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

// Log the logout action before destroying the session
if (isset($_SESSION['user_id'])) {
    logUserAction($db, $_SESSION['user_id'], 'Log out', 'Logout');
}

// Unset all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Redirect to login page
header('Location: login.php');
exit();