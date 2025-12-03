<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Log the view action
function logUserAction($db, $user_id, $action_type, $page) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $friendly_user_agent = get_friendly_user_agent(); // Use the new function
    $platform = get_browser_platform(); // Keep this if you still need the platform separately
    
    $stmt = $db->prepare("INSERT INTO users_audits (user_id, action_type, page, ip_address, user_agent, platform) 
                         VALUES (:user_id, :action_type, :page, :ip_address, :user_agent, :platform)");
    
    return $stmt->execute([
        ':user_id' => $user_id,
        ':action_type' => $action_type,
        ':page' => $page,
        ':ip_address' => $ip,
        ':user_agent' => $friendly_user_agent, // Save the friendly user agent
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

// Log the dashboard view
logUserAction($db, $_SESSION['user_id'], 'View', 'ATM and ID distribution');
?>
<?php include 'partials/header.php'; ?>
            <div class="container-fluid">
                <h2>ATM and ID distribution</h2>
                <!-- Add your dashboard content here -->
            </div>
<?php include 'partials/footer.php'; ?>