<?php
require 'vendor/autoload.php';
use Firebase\JWT\JWT;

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

$data = json_decode(file_get_contents("php://input"), true);
$email    = trim($data['email'] ?? '');
$password = trim($data['password'] ?? '');

if (empty($email) || empty($password)) {
    echo json_encode(["success" => false, "message" => "Missing email or password"]);
    exit();
}

$key = "supersecretkey123";

/* ------------------ ADMIN LOGIN ------------------ */
$sqlAdmin = "SELECT id, username, password FROM admin WHERE username = ?";
$stmtAdmin = $conn->prepare($sqlAdmin);
$stmtAdmin->bind_param("s", $email);
$stmtAdmin->execute();
$resultAdmin = $stmtAdmin->get_result();

if ($resultAdmin && $resultAdmin->num_rows === 1) {
    $admin = $resultAdmin->fetch_assoc();
    $isValid = false;

    if (password_verify($password, $admin['password'])) {
        $isValid = true;
    } elseif ($password === $admin['password']) { 
        $isValid = true;
    }

    if ($isValid) {
        $roles = ["admin"];

        $payload = [
            "id" => $admin['id'],
            "username" => $admin['username'],
            "roles" => $roles,
            "exp" => time() + 3600
        ];

        $jwt = JWT::encode($payload, $key, 'HS256');

        echo json_encode([
            "success" => true,
            "message" => "Login successful!",
            "token" => $jwt,
            "user" => [
                "id" => $admin['id'],
                "username" => $admin['username'],
                "roles" => $roles
            ]
        ]);
        exit();
    } else {
        echo json_encode(["success" => false, "message" => "Invalid password"]);
        exit();
    }
}

/* ------------------ USER LOGIN ------------------ */
$sqlUser = "SELECT 
    id,
    first_name,
    middle_name,
    last_name,
    email,
    birthday,
    contact,
    password,
    is_verified
FROM users
WHERE email = ?";

$stmtUser = $conn->prepare($sqlUser);
$stmtUser->bind_param("s", $email);
$stmtUser->execute();
$resultUser = $stmtUser->get_result();

if ($resultUser && $resultUser->num_rows === 1) {
    $user = $resultUser->fetch_assoc();

    // CHECK IF VERIFIED (correct placement)
    if ($user['is_verified'] == 0) {
        echo json_encode([
            "success" => false,
            "message" => "Your account is not verified. Please check your OTP."
        ]);
        exit();
    }

    // PASSWORD CHECK
    if (password_verify($password, $user['password'])) {

        // Fetch roles
        $roleQuery = "
            SELECT r.role_name 
            FROM user_roles ur
            JOIN roles r ON r.id = ur.role_id
            WHERE ur.user_id = ?
        ";
        $stmtRole = $conn->prepare($roleQuery);
        $stmtRole->bind_param("i", $user['id']);
        $stmtRole->execute();
        $roleResult = $stmtRole->get_result();

        $roles = [];
        while ($row = $roleResult->fetch_assoc()) {
            $roles[] = $row['role_name'];
        }

        $payload = [
            "id" => $user['id'],
            "first_name" => $user['first_name'],
            "last_name" => $user['last_name'],
            "email" => $user['email'],
            "roles" => $roles,
            "exp" => time() + 3600
        ];

        $jwt = JWT::encode($payload, $key, 'HS256');

        echo json_encode([
            "success" => true,
            "message" => "Login successful!",
            "token" => $jwt,
            "user" => [
                "id" => $user['id'],
                "first_name" => $user['first_name'],
                "middle_name" => $user['middle_name'] ?? "",
                "last_name" => $user['last_name'],
                "email" => $user['email'],
                "birthday" => $user['birthday'] ?? "",
                "contact" => $user['contact'] ?? "",
                "roles" => $roles
            ]
        ]);
        exit();
    } else {
        echo json_encode(["success" => false, "message" => "Invalid password"]);
        exit();
    }
}

/* ------------------ NO ACCOUNT FOUND ------------------ */
echo json_encode(["success" => false, "message" => "Account not found"]);
exit();

?>
