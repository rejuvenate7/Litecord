<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->user1_id) && !empty($data->user2_id)) {
  $user1_id = $data->user1_id;
  $user2_id = $data->user2_id;

  // Query to check for a private conversation in either order
  $stmt = $conn->prepare("
        SELECT id FROM private_conversations 
        WHERE (user1_id = ? AND user2_id = ?) 
        OR (user1_id = ? AND user2_id = ?)
    ");
  $stmt->bind_param("iiii", $user1_id, $user2_id, $user2_id, $user1_id);
  $stmt->execute();
  $stmt->store_result();

  $response = ["status" => "not_found"];

  if ($stmt->num_rows == 1) {
    $stmt->bind_result($conversationId);
    $stmt->fetch();
    $response = ["status" => "success", "conversation_id" => $conversationId];
  }

  $stmt->close();
  echo json_encode($response);
}
