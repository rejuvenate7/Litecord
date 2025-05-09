<?php
session_name("litecord");
session_start();
require 'db.php';

header("Content-Type: application/json");

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized access"]);
    exit();
}

// Get input data
$data = json_decode(file_get_contents("php://input"), true);
if (!isset($data["senderId"]) || !isset($data["recipientId"])) {
    echo json_encode(["status" => "error", "message" => "Invalid input"]);
    exit();
}

$senderId = intval($data["senderId"]);
$recipientId = intval($data["recipientId"]);

// Prevent sending a request to oneself
if ($senderId === $recipientId) {
    echo json_encode(["status" => "error", "message" => "You cannot send a friend request to yourself."]);
    exit();
}

// Check if they are already friends
$friendCheckStmt = $conn->prepare("
    SELECT * FROM friends 
    WHERE (user_id = ? AND friend_id = ?) 
       OR (user_id = ? AND friend_id = ?)
");
$friendCheckStmt->bind_param("iiii", $senderId, $recipientId, $recipientId, $senderId);
$friendCheckStmt->execute();
$result = $friendCheckStmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "You're already friends with that user!"]);
    exit();
}

// Check if a friend request already exists
$requestCheckStmt = $conn->prepare("
    SELECT * FROM friend_requests 
    WHERE sender_id = ? AND receiver_id = ? AND status = 'pending'
");
$requestCheckStmt->bind_param("ii", $senderId, $recipientId);
$requestCheckStmt->execute();
$result = $requestCheckStmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Friend request already sent."]);
    exit();
}

// Insert the friend request
$stmt = $conn->prepare("INSERT INTO friend_requests (sender_id, receiver_id, status) VALUES (?, ?, 'pending')");
$stmt->bind_param("ii", $senderId, $recipientId);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Friend request sent."]);
} else {
    echo json_encode(["status" => "error", "message" => "Database error."]);
}

$stmt->close();
$conn->close();
