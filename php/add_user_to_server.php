<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->userId) && !empty($data->serverId)) {
    $userId = $data->userId;
    $serverId = $data->serverId;

    // Check if the user is already in the server
    $stmt = $conn->prepare("SELECT * FROM server_members WHERE server_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $serverId, $userId);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "User is already a member of the server"]);
        exit;
    }

    // Insert the user into the server
    $stmt = $conn->prepare("INSERT INTO server_members (server_id, user_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $serverId, $userId);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "User added to server"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to add user"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid input"]);
}
?>
