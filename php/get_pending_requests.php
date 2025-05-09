<?php
session_name("litecord");
session_start();
require 'db.php';

header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Not logged in"]);
    exit();
}

$userId = $_SESSION['user_id'];

// Fetch pending friend requests where the current user is the receiver
$stmt = $conn->prepare("
    SELECT fr.id AS request_id, u.id AS sender_id, u.username, 
           COALESCE(u.profile_picture, 'images/default.jpg') AS profile_picture
    FROM friend_requests fr
    JOIN users u ON fr.sender_id = u.id
    WHERE fr.receiver_id = ? AND fr.status = 'pending'
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$pendingRequests = [];

while ($row = $result->fetch_assoc()) {
    $pendingRequests[] = [
        "request_id" => $row["request_id"],
        "sender_id" => $row["sender_id"],
        "username" => $row["username"],
        "profile_picture" => $row["profile_picture"]
    ];
}

echo json_encode(["status" => "success", "pending_requests" => $pendingRequests]);
