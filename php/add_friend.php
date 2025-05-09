<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require 'db.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->userId) && !empty($data->friendId)) {
    $stmt = $conn->prepare("INSERT INTO friends (user_id, friend_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $data->userId, $data->friendId);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error"]);
    }
}
