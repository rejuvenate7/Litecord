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
if (!isset($data["requestId"]) || !isset($data["action"])) {
    echo json_encode(["status" => "error", "message" => "Invalid input"]);
    exit();
}

$requestId = intval($data["requestId"]);
$action = $data["action"];

// Get sender and receiver from friend request
$stmt = $conn->prepare("SELECT sender_id, receiver_id FROM friend_requests WHERE id = ?");
$stmt->bind_param("i", $requestId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "Friend request not found"]);
    exit();
}

$request = $result->fetch_assoc();
$senderId = $request["sender_id"];
$receiverId = $request["receiver_id"];

// Get usernames for JavaScript function call
$stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt->bind_param("i", $senderId);
$stmt->execute();
$result = $stmt->get_result();
$sender = $result->fetch_assoc();
$senderUsername = $sender["username"];

$stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt->bind_param("i", $receiverId);
$stmt->execute();
$result = $stmt->get_result();
$receiver = $result->fetch_assoc();
$receiverUsername = $receiver["username"];

if ($action === "accepted") {
    // Remove the request (Adding friends is handled in JavaScript)
    $stmt = $conn->prepare("DELETE FROM friend_requests WHERE id = ?");
    $stmt->bind_param("i", $requestId);
    $stmt->execute();

    echo json_encode([
        "status" => "success",
        "message" => "Friend request accepted",
        "senderUsername" => $senderUsername,
        "receiverUsername" => $receiverUsername
    ]);
} elseif ($action === "declined") {
    // Simply remove the request
    $stmt = $conn->prepare("DELETE FROM friend_requests WHERE id = ?");
    $stmt->bind_param("i", $requestId);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "Friend request declined"]);
} else {
    echo json_encode(["status" => "error", "message" => "Invalid action"]);
}

$conn->close();
