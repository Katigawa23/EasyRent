<?php
// get_user.php - Updated to handle expired tokens gracefully
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, OPTIONS");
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

// Check if token exists
if (!$authHeader) {
    echo json_encode([
        "success" => false, 
        "message" => "No token provided",
        "code" => "NO_TOKEN"
    ]);
    exit();
}

// Extract token from header
$token = null;
if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
    $token = $matches[1];
} else {
    $token = $authHeader;
}

if (!$token) {
    echo json_encode([
        "success" => false, 
        "message" => "Token not found",
        "code" => "INVALID_TOKEN_FORMAT"
    ]);
    exit();
}

$key = "supersecretkey123";

function decodeJWT($token, $key) {
    try {
        $parts = explode('.', $token);
        if (count($parts) != 3) {
            throw new Exception('Invalid token format');
        }
        
        $header = base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[0]));
        $payload = base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1]));
        $signature = base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[2]));
        
        $expected_signature = hash_hmac('sha256', $parts[0] . '.' . $parts[1], $key, true);
        
        if (!hash_equals($signature, $expected_signature)) {
            throw new Exception('Invalid signature');
        }
        
        $decoded = json_decode($payload, true);
        
        return $decoded;
    } catch (Exception $e) {
        throw new Exception($e->getMessage());
    }
}

try {
    $decoded = decodeJWT($token, $key);
    
    // Check expiration
    if (isset($decoded['exp']) && $decoded['exp'] < time()) {
        // Token is expired but we still return the user data if possible
        // We'll use the user_id from the expired token
        $user_id = $decoded['id'] ?? null;
        
        if ($user_id) {
            // Get user data from database (without checking token validity)
            $sqlUser = "SELECT 
                id,
                first_name,
                middle_name,
                last_name,
                email,
                birthday,
                contact,
                is_verified
            FROM users
            WHERE id = ?";
            
            $stmtUser = $conn->prepare($sqlUser);
            $stmtUser->bind_param("i", $user_id);
            $stmtUser->execute();
            $resultUser = $stmtUser->get_result();

            if ($resultUser->num_rows === 1) {
                $user = $resultUser->fetch_assoc();
                
                // Get user roles
                $roleQuery = "
                    SELECT r.role_name 
                    FROM user_roles ur
                    JOIN roles r ON r.id = ur.role_id
                    WHERE ur.user_id = ?
                ";
                $stmtRole = $conn->prepare($roleQuery);
                $stmtRole->bind_param("i", $user_id);
                $stmtRole->execute();
                $roleResult = $stmtRole->get_result();

                $roles = [];
                while ($row = $roleResult->fetch_assoc()) {
                    $roles[] = $row['role_name'];
                }
                
                echo json_encode([
                    "success" => true,
                    "user" => [
                        "id" => $user['id'],
                        "first_name" => $user['first_name'],
                        "middle_name" => $user['middle_name'] ?? "",
                        "last_name" => $user['last_name'],
                        "email" => $user['email'],
                        "birthday" => $user['birthday'] ?? "",
                        "contact" => $user['contact'] ?? "",
                        "roles" => $roles,
                        "is_verified" => $user['is_verified']
                    ],
                    "token_expired" => true, // Flag to indicate expired token
                    "message" => "Token expired but showing cached data"
                ]);
            } else {
                echo json_encode([
                    "success" => false, 
                    "message" => "User not found",
                    "code" => "USER_NOT_FOUND"
                ]);
            }
            
            $stmtUser->close();
            if (isset($stmtRole)) $stmtRole->close();
        } else {
            echo json_encode([
                "success" => false, 
                "message" => "Invalid token data",
                "code" => "INVALID_TOKEN_DATA"
            ]);
        }
    } else {
        // Token is valid, proceed as normal
        if (isset($decoded['username'])) {
            // Admin token
            $admin_id = $decoded['id'];
            
            $sqlAdmin = "SELECT id, username FROM admin WHERE id = ?";
            $stmtAdmin = $conn->prepare($sqlAdmin);
            $stmtAdmin->bind_param("i", $admin_id);
            $stmtAdmin->execute();
            $resultAdmin = $stmtAdmin->get_result();

            if ($resultAdmin->num_rows === 1) {
                $admin = $resultAdmin->fetch_assoc();
                $roles = ["admin"];
                
                echo json_encode([
                    "success" => true,
                    "user" => [
                        "id" => $admin['id'],
                        "username" => $admin['username'],
                        "roles" => $roles,
                        "is_admin" => true
                    ],
                    "token_expired" => false
                ]);
            } else {
                echo json_encode([
                    "success" => false, 
                    "message" => "Admin not found",
                    "code" => "ADMIN_NOT_FOUND"
                ]);
            }
            
            $stmtAdmin->close();
        } else {
            // User token
            $user_id = $decoded['id'];
            
            // Get user data
            $sqlUser = "SELECT 
                id,
                first_name,
                middle_name,
                last_name,
                email,
                birthday,
                contact,
                is_verified
            FROM users
            WHERE id = ?";
            
            $stmtUser = $conn->prepare($sqlUser);
            $stmtUser->bind_param("i", $user_id);
            $stmtUser->execute();
            $resultUser = $stmtUser->get_result();

            if ($resultUser->num_rows === 1) {
                $user = $resultUser->fetch_assoc();
                
                // Get user roles
                $roleQuery = "
                    SELECT r.role_name 
                    FROM user_roles ur
                    JOIN roles r ON r.id = ur.role_id
                    WHERE ur.user_id = ?
                ";
                $stmtRole = $conn->prepare($roleQuery);
                $stmtRole->bind_param("i", $user_id);
                $stmtRole->execute();
                $roleResult = $stmtRole->get_result();

                $roles = [];
                while ($row = $roleResult->fetch_assoc()) {
                    $roles[] = $row['role_name'];
                }
                
                echo json_encode([
                    "success" => true,
                    "user" => [
                        "id" => $user['id'],
                        "first_name" => $user['first_name'],
                        "middle_name" => $user['middle_name'] ?? "",
                        "last_name" => $user['last_name'],
                        "email" => $user['email'],
                        "birthday" => $user['birthday'] ?? "",
                        "contact" => $user['contact'] ?? "",
                        "roles" => $roles,
                        "is_verified" => $user['is_verified']
                    ],
                    "token_expired" => false
                ]);
                
                $stmtRole->close();
            } else {
                echo json_encode([
                    "success" => false, 
                    "message" => "User not found",
                    "code" => "USER_NOT_FOUND"
                ]);
            }
            
            $stmtUser->close();
        }
    }
    
} catch (Exception $e) {
    echo json_encode([
        "success" => false, 
        "message" => "Invalid token: " . $e->getMessage(),
        "code" => "TOKEN_ERROR"
    ]);
}

$conn->close();
?>