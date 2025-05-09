<?php
session_name("litecord");
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Not logged in"]);
    exit();
}

$userId = $_SESSION['user_id'];
$type = $_GET['type'] ?? '';
$id = $_GET['id'] ?? '';

if (!$type || !$id || !is_numeric($id)) {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit();
}

$users = [];

if ($type === "channel") {
    // Get users who are members of the server that the channel belongs to
    $stmt = $conn->prepare("
        SELECT DISTINCT u.id, u.username
        FROM users u
        JOIN server_members sm ON u.id = sm.user_id
        JOIN channels c ON sm.server_id = c.server_id
        WHERE c.id = ?
    ");
    $stmt->bind_param("i", $id);
} elseif ($type === "dm") {
    // Fetch the correct private conversation ID first
    $stmt = $conn->prepare("
        SELECT id FROM private_conversations
        WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?)
    ");
    $stmt->bind_param("iiii", $userId, $id, $id, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $conversation = $result->fetch_assoc();

    if (!$conversation) {
        echo json_encode(["status" => "error", "message" => "No conversation found"]);
        exit();
    }

    $conversationId = $conversation['id'];

    // Now fetch both users in the conversation
    $stmt = $conn->prepare("
        SELECT u.id, u.username
        FROM users u
        JOIN private_conversations pc 
        ON (pc.user1_id = u.id OR pc.user2_id = u.id)
        WHERE pc.id = ?
    ");
    $stmt->bind_param("i", $conversationId);
} else {
    echo json_encode(["status" => "error", "message" => "Invalid type"]);
    exit();
}

$stmt->execute();
$result = $stmt->get_result();

while ($user = $result->fetch_assoc()) {
    $users[] = $user;
}

echo json_encode(["status" => "success", "users" => $users]);
