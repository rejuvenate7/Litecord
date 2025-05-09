<?php
session_name("litecord");
session_start();
require 'db.php';

header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);
if (!isset($data["userId"])) {
    echo json_encode(["status" => "error", "message" => "User ID required"]);
    exit();
}

$user_id = intval($data["userId"]);

$query = "SELECT profile_picture FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if ($row) {
    $profile_picture = $row["profile_picture"] ? $row["profile_picture"] : "images/default.jpg";
    echo json_encode(["status" => "success", "profile_picture" => $profile_picture]);
} else {
    echo json_encode(["status" => "error", "message" => "User not found"]);
}
