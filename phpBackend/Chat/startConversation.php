<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");
include("../api/db.php");

$input = json_decode(file_get_contents("php://input"), true);

$tenant_id = intval($input["tenant_id"] ?? 0);
$landlord_id = intval($input["landlord_id"] ?? 0);

// Validation
if (!$tenant_id || !$landlord_id) {
    echo json_encode(["success" => false, "message" => "Missing IDs"]);
    exit;
}

// Check if conversation exists in either direction
$stmt = $conn->prepare("
    SELECT id 
    FROM chat_conversations 
    WHERE (tenant_id=? AND landlord_id=?) 
       OR (tenant_id=? AND landlord_id=?) 
    LIMIT 1
");
$stmt->bind_param("iiii", $tenant_id, $landlord_id, $landlord_id, $tenant_id);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    // Return existing conversation id
    echo json_encode(["success" => true, "conversation_id" => $row["id"]]);
    exit;
}

// Conversation does not exist → return null
echo json_encode([
    "success" => true,
    "conversation_id" => null
]);
?>
