<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "DB connection failed."]);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);

$userId = intval($data['user_id'] ?? 0);
$newRole = strtolower(trim($data['role'] ?? ''));

if (!$userId || !$newRole) {
    echo json_encode(["success" => false, "message" => "Missing user_id or role"]);
    exit();
}

// Allowed roles
$allowed = ['tenant', 'landlord', 'admin'];
if (!in_array($newRole, $allowed)) {
    echo json_encode(["success" => false, "message" => "Invalid role"]);
    exit();
}

// Get role_id
$roleStmt = $conn->prepare("SELECT id FROM roles WHERE role_name = ?");
$roleStmt->bind_param("s", $newRole);
$roleStmt->execute();
$roleResult = $roleStmt->get_result();

if ($roleResult->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Role not found in database"]);
    exit();
}

$roleId = $roleResult->fetch_assoc()['id'];

// Check if user already has this role
$checkStmt = $conn->prepare("SELECT * FROM user_roles WHERE user_id = ? AND role_id = ?");
$checkStmt->bind_param("ii", $userId, $roleId);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows > 0) {
    echo json_encode(["success" => true, "message" => "Role already assigned"]);
    exit();
}

// Insert role into pivot table
$insertStmt = $conn->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
$insertStmt->bind_param("ii", $userId, $roleId);

if ($insertStmt->execute()) {
    echo json_encode(["success" => true, "message" => "Role assigned successfully"]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to assign role"]);
}

?>
