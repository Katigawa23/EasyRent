<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../vendor/autoload.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "rentaldb");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "DB Connection failed: " . $conn->connect_error]);
    exit();
}

// Get JSON data
$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    echo json_encode(["success" => false, "message" => "No input data"]);
    exit();
}

$first = $data['first_name'] ?? '';
$middle = $data['middle_name'] ?? '';
$last = $data['last_name'] ?? '';
$bday = $data['birthday'] ?? '';
$email = $data['email'] ?? '';
$contact = $data['contact'] ?? '';
$password_raw = $data['password'] ?? '';

if (!$first || !$last || !$email || !$password_raw) {
    echo json_encode(["success" => false, "message" => "Missing required fields"]);
    exit();
}

// Hash password + generate OTP
$password = password_hash($password_raw, PASSWORD_BCRYPT);
$otp = rand(100000, 999999);
$expires = date("Y-m-d H:i:s", time() + 600);


// Insert into users WITHOUT role column (we use pivot table)
$sql = "INSERT INTO users (first_name, middle_name, last_name, birthday, email, contact, password, otp_code, otp_expires, is_verified)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sssssssss", $first, $middle, $last, $bday, $email, $contact, $password, $otp, $expires);

if ($stmt->execute()) {
    $newUserId = $conn->insert_id;

    // Find role_id for tenant
    $roleLookup = $conn->prepare("SELECT id FROM roles WHERE role_name = ?");
    $roleName = 'tenant';
    $roleLookup->bind_param("s", $roleName);
    $roleLookup->execute();
    $roleResult = $roleLookup->get_result();

    if ($roleResult && $roleResult->num_rows === 1) {
        $roleRow = $roleResult->fetch_assoc();
        $tenantRoleId = (int)$roleRow['id'];

        // Insert into user_roles pivot
        $insertPivot = $conn->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
        $insertPivot->bind_param("ii", $newUserId, $tenantRoleId);
        $insertPivot->execute();
        $insertPivot->close();
    } else {
        // If roles table doesn't have tenant, create fallback (insert role then pivot)
        $conn->query("INSERT INTO roles (role_name) VALUES ('tenant')");
        $tenantRoleId = $conn->insert_id;
        $insertPivot = $conn->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
        $insertPivot->bind_param("ii", $newUserId, $tenantRoleId);
        $insertPivot->execute();
        $insertPivot->close();
    }

    // Send OTP email
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'kerbymorte28@gmail.com'; 
        $mail->Password = 'zuur hbko gsgp ayht';   
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('yourgmail@gmail.com', 'EasyRent');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Your OTP Code';
        $mail->Body = "
            <h2>Hello $first!</h2>
            <p>Your verification code is:</p>
            <h1>$otp</h1>
            <p>Expires in 10 minutes.</p>
        ";

        $mail->send();

        echo json_encode([
            "success" => true,
            "message" => "Account created! OTP sent to your email.",
            "otp_required" => true,
            "user_id" => $newUserId
        ]);
    } catch (Exception $e) {
        echo json_encode([
            "success" => false,
            "message" => "Account created but email failed: " . $mail->ErrorInfo,
            "user_id" => $newUserId
        ]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Insert failed: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
