<?php
session_name("litecord");
session_start();
require 'db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Not authenticated"]);
    exit();
}

$user_id = $_SESSION['user_id'];

// Validate request parameters
if (!isset($_GET['type']) || !isset($_GET['id'])) {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit();
}

$type = $_GET['type'];
$id = intval($_GET['id']);  // This could be a channel_id or conversation_id
$lastMessageId = isset($_GET['lastMessageId']) ? intval($_GET['lastMessageId']) : null;
$limit = 1000; // Number of messages to load per request

if ($type === "dm" && $id == $user_id) {
    echo json_encode(["status" => "error", "message" => "Invalid session"]);
    exit();
}

if ($type === "channel") {
    // Ensure the user is part of the server before fetching channel messages
    $query = "SELECT cm.id, cm.message AS content, cm.sender_id, cm.timestamp, u.username, u.profile_picture
              FROM channel_messages cm
              JOIN users u ON cm.sender_id = u.id
              JOIN channels ch ON cm.channel_id = ch.id
              JOIN server_members sm ON ch.server_id = sm.server_id
              WHERE cm.channel_id = ? AND sm.user_id = ?
              " . ($lastMessageId ? "AND cm.id < ? " : "") . "
              ORDER BY cm.id DESC
              LIMIT ?";
    $stmt = $conn->prepare($query);
    if ($lastMessageId) {
        $stmt->bind_param("iiii", $id, $user_id, $lastMessageId, $limit);
    } else {
        $stmt->bind_param("iii", $id, $user_id, $limit);
    }
} elseif ($type === "dm") {
    // Get the conversation ID based on user1 and user2
    $conv_query = "SELECT id FROM private_conversations 
                   WHERE (user1_id = ? AND user2_id = ?) 
                      OR (user1_id = ? AND user2_id = ?)";
    $conv_stmt = $conn->prepare($conv_query);
    $conv_stmt->bind_param("iiii", $user_id, $id, $id, $user_id);
    $conv_stmt->execute();
    $conv_result = $conv_stmt->get_result();

    if ($conv_result->num_rows === 0) {
        echo json_encode(["status" => "error", "message" => "No conversation found"]);
        exit();
    }

    $conversation = $conv_result->fetch_assoc();
    $conversation_id = $conversation['id'];

    // Fetch messages for the verified conversation
    $query = "SELECT pm.id, pm.message AS content, pm.sender_id, pm.timestamp, u.username, u.profile_picture
              FROM private_messages pm
              JOIN users u ON pm.sender_id = u.id
              WHERE pm.conversation_id = ?
              " . ($lastMessageId ? "AND pm.id < ? " : "") . "
              ORDER BY pm.id DESC
              LIMIT ?";
    $stmt = $conn->prepare($query);
    if ($lastMessageId) {
        $stmt->bind_param("iii", $conversation_id, $lastMessageId, $limit);
    } else {
        $stmt->bind_param("ii", $conversation_id, $limit);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid type"]);
    exit();
}

$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

// Return messages as JSON
echo json_encode(["status" => "success", "messages" => $messages]);
