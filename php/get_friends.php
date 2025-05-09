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

// Fetch user's friends along with their profile pictures
$stmt = $conn->prepare("
    SELECT u.id AS friend_id, u.username, 
           COALESCE(u.profile_picture, 'images/default.jpg') AS profile_picture 
    FROM users u
    JOIN friends f 
        ON (f.user_id = ? AND f.friend_id = u.id) 
        OR (f.friend_id = ? AND f.user_id = u.id)
");
$stmt->bind_param("ii", $userId, $userId);
$stmt->execute();
$result = $stmt->get_result();

$friends = [];

while ($friend = $result->fetch_assoc()) {
    $friends[] = [
        "friend_id" => $friend["friend_id"],
        "username" => $friend["username"],
        "profile_picture" => $friend["profile_picture"] // Profile picture included
    ];
}

echo json_encode(["status" => "success", "friends" => $friends]);
