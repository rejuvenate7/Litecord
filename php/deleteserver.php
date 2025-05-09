<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->ownerId) && !empty($data->serverName)) {
    // Corrected: match on server name and owner ID
    $stmt = $conn->prepare("DELETE FROM servers WHERE name = ? AND owner_id = ?");
    $stmt->bind_param("si", $data->serverName, $data->ownerId); // s = string, i = integer

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode([
                "status" => "success",
                "message" => "Server deleted."
            ]);
        } else {
            echo json_encode([
                "status" => "not_found",
                "message" => "No matching server found or you’re not the owner."
            ]);
        }
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Database error during deletion."
        ]);
    }
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Missing ownerId or serverName."
    ]);
}
