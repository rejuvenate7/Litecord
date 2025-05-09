<?php
session_name("litecord");
session_start();
require 'db.php'; // Ensure this includes the database connection

header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch the username from the database
$stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if ($user) {
    echo json_encode(["status" => "success", "user_id" => $user_id, "username" => $user["username"]]);
} else {
    echo json_encode(["status" => "error", "message" => "User not found"]);
}
