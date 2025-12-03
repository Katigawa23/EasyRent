<?php
require 'vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "rentaldb";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Connection failed: " . $conn->connect_error]);
    exit();
}

// Get authorization header
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';

if (!$authHeader) {
    echo json_encode(["success" => false, "message" => "Authorization token required"]);
    exit();
}

// Extract token
$token = null;
if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
    $token = $matches[1];
} else {
    $token = $authHeader;
}

if (!$token) {
    echo json_encode(["success" => false, "message" => "Token not found"]);
    exit();
}

$key = "supersecretkey123"; // Same key as login.php

try {
    $decoded = JWT::decode($token, new Key($key, 'HS256'));
    $user_id = $decoded->id;

    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!$data) {
        echo json_encode(["success" => false, "message" => "No data provided"]);
        exit();
    }

    // List of allowed fields to update
    $allowedFields = ['first_name', 'last_name', 'email', 'contact', 'birthday', 'password'];
    $updates = [];
    $params = [];
    $types = "";

    foreach ($data as $field => $value) {
        if (in_array($field, $allowedFields)) {
            if ($field === 'password') {
                // Hash password if updating
                $value = password_hash($value, PASSWORD_BCRYPT);
            }
            $updates[] = "$field = ?";
            $params[] = $value;
            $types .= "s";
        }
    }

    if (empty($updates)) {
        echo json_encode(["success" => false, "message" => "No valid fields to update"]);
        exit();
    }

    // Add user_id to params
    $params[] = $user_id;
    $types .= "i";

    $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Profile updated successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Update failed: " . $stmt->error]);
    }

    $stmt->close();

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Invalid token: " . $e->getMessage()]);
}

$conn->close();
?>