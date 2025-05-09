<?php
session_name("litecord");
session_start();
require 'db.php';

header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit();
}

// Get input data
$data = json_decode(file_get_contents("php://input"), true);
if (!isset($data["userId1"]) || !isset($data["userId2"])) {
    echo json_encode(["status" => "error", "message" => "Invalid input"]);
    exit();
}

$userId1 = intval($data["userId1"]);
$userId2 = intval($data["userId2"]);

// Remove friendship from the friends table
$stmt = $conn->prepare("DELETE FROM friends WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)");
$stmt->bind_param("iiii", $userId1, $userId2, $userId2, $userId1);
$stmt->execute();

// Delete private conversation if it exists
$stmt = $conn->prepare("DELETE FROM private_conversations WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?)");
$stmt->bind_param("iiii", $userId1, $userId2, $userId2, $userId1);
$stmt->execute();

echo json_encode(["status" => "success", "message" => "Friendship and conversation removed"]);

$conn->close();
