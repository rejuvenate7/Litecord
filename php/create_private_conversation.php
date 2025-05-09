<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->userId1) && !empty($data->userId2)) {
    $userId1 = $data->userId1;
    $userId2 = $data->userId2;

    // Ensure the conversation does not already exist
    $stmt = $conn->prepare("SELECT id FROM private_conversations WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?)");
    $stmt->bind_param("iiii", $userId1, $userId2, $userId2, $userId1);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 0) {
        // Create a new conversation
        $stmt = $conn->prepare("INSERT INTO private_conversations (user1_id, user2_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $userId1, $userId2);
        
        if ($stmt->execute()) {
            echo json_encode(["status" => "success", "conversationId" => $conn->insert_id]);
        } else {
            echo json_encode(["status" => "error", "message" => "Failed to create conversation"]);
        }
    } else {
        echo json_encode(["status" => "exists", "message" => "Conversation already exists"]);
    }
}
?>
