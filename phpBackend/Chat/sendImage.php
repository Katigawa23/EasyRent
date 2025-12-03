<?php
include("../api/db.php");

$input = json_decode(file_get_contents("php://input"), true);
$conversation_id = intval($input["conversation_id"] ?? 0);
$sender_id = intval($input["sender_id"] ?? 0);
$message = $input["message"] ?? '';

if (!$conversation_id || !$sender_id || !$message) {
    echo json_encode(["success"=>false,"message"=>"Missing params"]);
    exit;
}

// Check conversation
$stmt = $conn->prepare("SELECT tenant_id, landlord_id, deleted_by_tenant, deleted_by_landlord FROM chat_conversations WHERE id=? LIMIT 1");
$stmt->bind_param("i", $conversation_id);
$stmt->execute();
$conv = $stmt->get_result()->fetch_assoc();
if (!$conv) {
    echo json_encode(["success"=>false,"message"=>"Conversation not found"]);
    exit;
}

// Reset deleted flag if needed
if ($sender_id == $conv['tenant_id'] && $conv['deleted_by_tenant'] == 1) {
    $conn->query("UPDATE chat_conversations SET deleted_by_tenant=0 WHERE id=$conversation_id");
} elseif ($sender_id == $conv['landlord_id'] && $conv['deleted_by_landlord'] == 1) {
    $conn->query("UPDATE chat_conversations SET deleted_by_landlord=0 WHERE id=$conversation_id");
}

// Insert message
$stmt = $conn->prepare("INSERT INTO chat_messages (conversation_id, sender_id, message, created_at) VALUES (?, ?, ?, NOW())");
$stmt->bind_param("iis", $conversation_id, $sender_id, $message);
$stmt->execute();

echo json_encode(["success"=>true]);
?>
