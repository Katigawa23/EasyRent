<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST");

$conn = new mysqli("localhost", "root", "", "rentaldb");

$data = json_decode(file_get_contents("php://input"), true);
$email = $data['email'] ?? '';
$otp = $data['otp'] ?? '';

if (!$email || !$otp) {
    echo json_encode(["success" => false, "message" => "Missing data"]);
    exit();
}

$stmt = $conn->prepare("SELECT otp_code, otp_expires FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Email not found"]);
    exit();
}

$row = $result->fetch_assoc();

if ($row['otp_code'] !== $otp) {
    echo json_encode(["success" => false, "message" => "Invalid OTP"]);
    exit();
}

if (strtotime($row['otp_expires']) < time()) {
    echo json_encode(["success" => false, "message" => "OTP expired"]);
    exit();
}

echo json_encode(["success" => true, "message" => "OTP verified"]);
$conn->close();
?>
