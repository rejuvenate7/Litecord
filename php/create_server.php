<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->ownerId) && !empty($data->serverName)) {
    $stmt = $conn->prepare("INSERT INTO servers (owner_id, name) VALUES (?, ?)");
    $stmt->bind_param("is", $data->ownerId, $data->serverName);

    if ($stmt->execute()) {
        $serverId = $conn->insert_id; // ✅ Get the ID of the inserted server
        echo json_encode([
            "status" => "success",
            "serverId" => $serverId // ✅ Return it in the JSON
        ]);
    } else {
        echo json_encode(["status" => "error"]);
    }
}
