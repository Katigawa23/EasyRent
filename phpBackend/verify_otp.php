<?php
require 'vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "rentaldb";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);
$email = $data['email'] ?? '';
$otp = $data['otp'] ?? '';

if (!$email || !$otp) {
    echo json_encode(["success" => false, "message" => "Missing email or OTP"]);
    exit();
}

$sql = "SELECT id, first_name, last_name, otp_code, otp_expires FROM users WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Email not found"]);
    exit();
}

$row = $result->fetch_assoc();

//Verify OTP 
if ($row['otp_code'] === $otp && strtotime($row['otp_expires']) > time()) {
    
    $update = $conn->prepare("UPDATE users SET is_verified = 1, otp_code = NULL, otp_expires = NULL WHERE email = ?");
    $update->bind_param("s", $email);
    $update->execute();

    //Generate JWT Token for auto-login
    $key = "supersecretkey123"; 
    $payload = [
        "id" => $row['id'],
        "email" => $email,
        "first_name" => $row['first_name'],
        "last_name" => $row['last_name'],
        "exp" => time() + (60 * 60) 
    ];

    $jwt = JWT::encode($payload, $key, 'HS256');

    echo json_encode([
        "success" => true,
        "message" => "OTP verified successfully!",
        "token" => $jwt,
        "user" => [
            "id" => $row['id'],
            "first_name" => $row['first_name'],
            "last_name" => $row['last_name'],
            "email" => $email
        ]
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Invalid or expired OTP"]);
}

$stmt->close();
$conn->close();
?>
