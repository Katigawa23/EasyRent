<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

include_once("db.php");

$data = json_decode(file_get_contents("php://input"), true);
$user_id = $data["user_id"] ?? null;

if (!$user_id) {
    echo json_encode(["success" => false, "message" => "Missing user ID"]);
    exit;
}

$query = $conn->prepare("
    SELECT r.role_name 
    FROM user_roles ur
    JOIN roles r ON r.id = ur.role_id
    WHERE ur.user_id = ?
");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();

$roles = [];
while ($row = $result->fetch_assoc()) {
    $roles[] = $row["role_name"];
}

echo json_encode([
    "success" => true,
    "roles" => $roles
]);
?>
