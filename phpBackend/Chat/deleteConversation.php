<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

include("../api/db.php");

$input = json_decode(file_get_contents("php://input"), true);
if (!$input) {
    echo json_encode(["success" => false, "message" => "No input received"]);
    exit;
}

$conversation_id = intval($input["conversation_id"] ?? 0);
$user_id = intval($input["user_id"] ?? 0);

if (!$conversation_id || !$user_id) {
    echo json_encode(["success" => false, "message" => "Missing params"]);
    exit;
}

// Fetch conversation
$stmt = $conn->prepare("SELECT tenant_id, landlord_id FROM chat_conversations WHERE id=? LIMIT 1");
$stmt->bind_param("i", $conversation_id);
$stmt->execute();
$res = $stmt->get_result();

if (!$row = $res->fetch_assoc()) {
    echo json_encode(["success" => false, "message" => "Conversation not found"]);
    exit;
}

$tenant_id = $row["tenant_id"];
$landlord_id = $row["landlord_id"];

// Mark deletion
if ($user_id == $tenant_id) {
    $update = $conn->prepare("UPDATE chat_conversations SET deleted_by_tenant = 1 WHERE id=?");
} elseif ($user_id == $landlord_id) {
    $update = $conn->prepare("UPDATE chat_conversations SET deleted_by_landlord = 1 WHERE id=?");
} else {
    echo json_encode(["success" => false, "message" => "User not part of conversation"]);
    exit;
}

$update->bind_param("i", $conversation_id);
$update->execute();

echo json_encode(["success" => true, "message" => "Conversation deleted"]);
?>
