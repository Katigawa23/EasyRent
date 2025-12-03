<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");

include("../api/db.php");

// Get POST data
$input = json_decode(file_get_contents("php://input"), true);
$user1 = intval($input["user1"] ?? 0);
$user2 = intval($input["user2"] ?? 0);

if (!$user1 || !$user2) {
    echo json_encode(["success"=>false,"message"=>"Missing user IDs"]);
    exit;
}

// Get all roles of a user
function getRoles($conn, $user_id) {
    $stmt = $conn->prepare("SELECT role_id FROM user_roles WHERE user_id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $roles = [];
    while ($row = $res->fetch_assoc()) {
        $roles[] = $row['role_id'];
    }
    return $roles;
}

// Fetch roles
$user1Roles = getRoles($conn, $user1);
$user2Roles = getRoles($conn, $user2);

// Determine tenant and landlord IDs
$tenant_id = null;
$landlord_id = null;

// Only allow tenant ↔ landlord
if (in_array(1, $user1Roles) && in_array(2, $user2Roles)) {
    $tenant_id = $user1;
    $landlord_id = $user2;
} elseif (in_array(1, $user2Roles) && in_array(2, $user1Roles)) {
    $tenant_id = $user2;
    $landlord_id = $user1;
} else {
    echo json_encode(["success"=>false,"message"=>"Conversation not allowed (tenant ↔ landlord only)"]);
    exit;
}

// Check if conversation already exists
$stmt = $conn->prepare("SELECT id FROM chat_conversations WHERE tenant_id=? AND landlord_id=? LIMIT 1");
$stmt->bind_param("ii", $tenant_id, $landlord_id);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    echo json_encode(["success"=>true,"conversation_id"=>$row['id']]);
    exit;
}

// Create new conversation
$stmt = $conn->prepare("INSERT INTO chat_conversations (tenant_id, landlord_id, created_at) VALUES (?, ?, NOW())");
$stmt->bind_param("ii", $tenant_id, $landlord_id);
if ($stmt->execute()) {
    echo json_encode(["success"=>true,"conversation_id"=>$conn->insert_id]);
} else {
    echo json_encode(["success"=>false,"message"=>"Failed to create conversation"]);
}
?>
