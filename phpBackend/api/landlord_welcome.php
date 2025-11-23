<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST");

include_once "db.php";

$data = json_decode(file_get_contents("php://input"), true);
$user_id = $data["user_id"] ?? 0;

if (!$user_id) {
    echo json_encode(["success" => false]);
    exit();
}

$conn->query("UPDATE users SET landlord_welcome_shown = 1 WHERE id = $user_id");

echo json_encode(["success" => true]);
?>
