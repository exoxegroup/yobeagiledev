<?php
require_once 'config/database.php';

// Generate the password hash
$password = '2Er@dicate!';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "Generated hash for testing: " . $hash . "\n\n";

// Connect to database and verify user
$database = new Database();
$db = $database->getConnection();

// Check if user exists
$stmt = $db->prepare("SELECT * FROM users WHERE username = 'superadmin'");
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    echo "User found in database\n";
    echo "Current password hash in DB: " . $user['password'] . "\n";
    
    // Test password verification
    if (password_verify($password, $user['password'])) {
        echo "Password verification successful!\n";
    } else {
        echo "Password verification failed!\n";
        
        // Update the password with new hash
        $stmt = $db->prepare("UPDATE users SET password = ? WHERE username = 'superadmin'");
        if ($stmt->execute([$hash])) {
            echo "\nPassword updated with new hash. Try logging in again.\n";
        } else {
            echo "\nFailed to update password.\n";
        }
    }
} else {
    echo "Superadmin user not found in database!\n";
}