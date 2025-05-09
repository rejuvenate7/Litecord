<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->serverId) && !empty($data->channelName) && !empty($data->type)) {
    $stmt = $conn->prepare("INSERT INTO channels (server_id, name, type) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $data->serverId, $data->channelName, $data->type);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error"]);
    }
}
?>
