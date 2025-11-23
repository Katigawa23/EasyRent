<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST");

$conn = new mysqli("localhost", "root", "", "rentaldb");

$data = json_decode(file_get_contents("php://input"), true);
$email = $data['email'] ?? '';
$new_password = $data['new_password'] ?? '';

if (!$email || !$new_password) {
    echo json_encode(["success" => false, "message" => "Missing data"]);
    exit();
}

$hashed = password_hash($new_password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE users SET password = ?, otp_code = NULL, otp_expires = NULL WHERE email = ?");
$stmt->bind_param("ss", $hashed, $email);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Password updated successfully"]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to update password"]);
}

$conn->close();
?>
