<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

include("../api/db.php");

$input = json_decode(file_get_contents("php://input"), true);

$conversation_id = intval($input["conversation_id"] ?? 0);
$sender_id = intval($input["sender_id"] ?? 0);
$message = trim($input["message"] ?? "");

if (!$conversation_id || !$sender_id || $message === "") {
    echo json_encode(["success" => false, "message" => "Missing fields"]);
    exit;
}

// 1️⃣ Check conversation exists and deleted flags
$stmt = $conn->prepare("SELECT tenant_id, landlord_id, deleted_by_tenant, deleted_by_landlord FROM chat_conversations WHERE id=? LIMIT 1");
$stmt->bind_param("i", $conversation_id);
$stmt->execute();
$conv = $stmt->get_result()->fetch_assoc();

if (!$conv) {
    echo json_encode(["success"=>false,"message"=>"Conversation not found"]);
    exit;
}

// 2️⃣ Reset deleted flag for sender
if ($sender_id == $conv['tenant_id'] && $conv['deleted_by_tenant'] == 1) {
    $conn->query("UPDATE chat_conversations SET deleted_by_tenant=0 WHERE id=$conversation_id");
} elseif ($sender_id == $conv['landlord_id'] && $conv['deleted_by_landlord'] == 1) {
    $conn->query("UPDATE chat_conversations SET deleted_by_landlord=0 WHERE id=$conversation_id");
}

// 3️⃣ Insert the message
$stmt = $conn->prepare("INSERT INTO chat_messages (conversation_id, sender_id, message) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $conversation_id, $sender_id, $message);
$stmt->execute();

echo json_encode([
    "success" => true,
    "message_id" => $conn->insert_id,
    "created_at" => date("Y-m-d H:i:s")
]);
?>
