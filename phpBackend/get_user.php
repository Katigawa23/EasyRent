<?php
require 'vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: GET, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$key = "supersecretkey123";

// Get JWT from Authorization header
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

    $conn = new mysqli("localhost", "root", "", "rentaldb");
    if ($conn->connect_error) {
        echo json_encode(["success" => false, "message" => "DB connection failed"]);
        exit();
    }

    // Only select existing columns
    $stmt = $conn->prepare("
        SELECT id, first_name, middle_name, last_name, email, birthday, contact
        FROM users
        WHERE id = ?
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();
        echo json_encode(["success" => true, "user" => $user]);
    } else {
        echo json_encode(["success" => false, "message" => "User not found"]);
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Invalid token: " . $e->getMessage()]);
}
?>
