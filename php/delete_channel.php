<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->serverId) && !empty($data->channelName)) {
    // ✅ No more type in query
    $stmt = $conn->prepare("DELETE FROM channels WHERE server_id = ? AND name = ?");
    $stmt->bind_param("is", $data->serverId, $data->channelName);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode(["status" => "success"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Channel not found or already deleted."]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Database error during deletion."]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Missing serverId or channelName."]);
}
