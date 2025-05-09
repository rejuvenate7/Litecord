<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->senderId) && !empty($data->content) && !empty($data->type)) {
    $senderId = $data->senderId;
    $content = htmlspecialchars($data->content);

    if ($data->type === "private" && !empty($data->recipientId)) {
        // Private message
        $recipientId = $data->recipientId;

        // Get the conversation ID between the two users
        $stmt = $conn->prepare("SELECT id FROM private_conversations WHERE 
                               (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?)");
        $stmt->bind_param("iiii", $senderId, $recipientId, $recipientId, $senderId);
        $stmt->execute();
        $stmt->bind_result($conversationId);
        $stmt->fetch();
        $stmt->close();

        if (!$conversationId) {
            echo json_encode(["status" => "error", "message" => "No conversation found"]);
            exit;
        }

        // Insert the private message
        $stmt = $conn->prepare("INSERT INTO private_messages (conversation_id, sender_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $conversationId, $senderId, $content);
    } elseif ($data->type === "channel" && !empty($data->channelId)) {
        // Channel message
        $channelId = $data->channelId;

        // Insert the channel message (corrected column name: message instead of content)
        $stmt = $conn->prepare("INSERT INTO channel_messages (channel_id, sender_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $channelId, $senderId, $content);
    } else {
        echo json_encode(["status" => "error", "message" => "Invalid message type or missing fields"]);
        exit;
    }

    if ($stmt->execute()) {
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to send message"]);
    }
}
