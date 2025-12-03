<?php
require 'vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$key = "supersecretkey123";

// Get JWT
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
if (!$authHeader) {
    foreach (apache_request_headers() as $name => $value) {
        if (strtolower($name) === 'authorization') $authHeader = $value;
    }
}

if (!$authHeader || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
    echo json_encode(["success" => false, "message" => "User not logged in"]);
    exit();
}

$jwt = $matches[1];

try {
    $decoded = JWT::decode($jwt, new Key($key, 'HS256'));
    $userId = $decoded->id ?? null;

    if (!$userId) {
        echo json_encode(["success" => false, "message" => "Invalid token: no user id"]);
        exit();
    }

    $data = json_decode(file_get_contents("php://input"), true);

    $conn = new mysqli("localhost", "root", "", "rentaldb");
    if ($conn->connect_error) {
        echo json_encode(["success" => false, "message" => "DB connection failed"]);
        exit();
    }

    $stmt = $conn->prepare("
        UPDATE users
        SET first_name=?, middle_name=?, last_name=?, contact=?, birthday=?
        WHERE id=?
    ");
    $stmt->bind_param(
        "sssssi",
        $data['first_name'],
        $data['middle_name'] ?? '',
        $data['last_name'],
        $data['contact'],
        $data['birthday'],
        $userId
    );

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "User updated successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to update user"]);
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Invalid token: " . $e->getMessage()]);
}
?>
