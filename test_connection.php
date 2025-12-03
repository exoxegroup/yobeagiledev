<?php
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

if($conn) {
    echo "Connected successfully to the database!";
} else {
    echo "Connection failed!";
}