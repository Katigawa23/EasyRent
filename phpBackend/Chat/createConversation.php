<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

include("../api/db.php");

$tenant_id = isset($_GET['tenant_id']) ? intval($_GET['tenant_id']) : 0;
$landlord_id = isset($_GET['landlord_id']) ? intval($_GET['landlord_id']) : 0;

if (!$tenant_id || !$landlord_id) {
    echo json_encode(["success" => false, "message" => "Missing ids"]);
    exit;
}

// Find existing
$stmt = $conn->prepare("SELECT id FROM chat_conversations WHERE tenant_id = ? AND landlord_id = ? LIMIT 1");
$stmt->bind_param("ii",$tenant_id,$landlord_id);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    echo json_encode(["success"=>true,"conversation_id"=>$row['id']]);
    exit;
}

// Create new
$stmt = $conn->prepare("INSERT INTO chat_conversations (tenant_id, landlord_id) VALUES (?,?)");
$stmt->bind_param("ii",$tenant_id,$landlord_id);
if ($stmt->execute()) {
    echo json_encode(["success"=>true,"conversation_id"=>$conn->insert_id]);
} else {
    echo json_encode(["success"=>false,"message"=>"Failed to create conversation"]);
}
?>
