<?php
require 'vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$key = "supersecretkey123";

$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (!$authHeader) {
    echo json_encode(["success" => false, "message" => "No token provided"]);
    exit();
}

list(, $jwt) = explode(" ", $authHeader);

try {
    $decoded = JWT::decode($jwt, new Key($key, 'HS256'));
    $name = $decoded->first_name ?? $decoded->username ?? $decoded->fullname ?? "User";

    echo json_encode([
        "success" => true,
        "message" => "Welcome back, $name",
        "user" => $decoded
    ]);

} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid or expired token: " . $e->getMessage()
    ]);
}
?>
