<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST");

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../vendor/autoload.php';

$conn = new mysqli("localhost", "root", "", "rentaldb");

$data = json_decode(file_get_contents("php://input"), true);
$email = $data['email'] ?? '';

if (!$email) {
    echo json_encode(["success" => false, "message" => "Email is required"]);
    exit();
}

// Check if email exists
$find = $conn->prepare("SELECT id FROM users WHERE email = ?");
$find->bind_param("s", $email);
$find->execute();
$result = $find->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Email not found"]);
    exit();
}

// Generate OTP
$otp = rand(100000, 999999);
$expires = date("Y-m-d H:i:s", time() + 600);

// Store OTP in users table
$update = $conn->prepare("UPDATE users SET otp_code = ?, otp_expires = ? WHERE email = ?");
$update->bind_param("sss", $otp, $expires, $email);
$update->execute();

// Send Email
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = "smtp.gmail.com";
    $mail->SMTPAuth = true;
    $mail->Username = "kerbymorte28@gmail.com";
    $mail->Password = "zuur hbko gsgp ayht";  // your app password
    $mail->SMTPSecure = "tls";
    $mail->Port = 587;

    $mail->setFrom("kerbymorte28@gmail.com", "Easy Rent");
    $mail->addAddress($email);

    $mail->isHTML(true);
    $mail->Subject = "Password Reset OTP";
    $mail->Body = "
        <h2>Password Reset</h2>
        <p>Your OTP code is:</p>
        <h1>$otp</h1>
        <p>This code expires in 10 minutes.</p>
    ";

    $mail->send();

    echo json_encode(["success" => true, "message" => "OTP sent to email"]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Email failed: " . $mail->ErrorInfo]);
}

$conn->close();
?>
