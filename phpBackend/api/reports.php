<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Content-Type: application/json");

include "db.php";

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["success" => false, "message" => "No input data"]);
    exit();
}

$full_name      = $data["full_name"] ?? '';
$email          = $data["email"] ?? '';
$contact_number = $data["contact_number"] ?? '';
$subject        = $data["subject"] ?? '';
$message        = $data["message"] ?? '';

if ($full_name === "" || $email === "" || $subject === "" || $message === "") {
    echo json_encode(["success" => false, "message" => "Missing required fields"]);
    exit();
}

$stmt = $conn->prepare("
    INSERT INTO reports (full_name, email, contact_number, subject, message)
    VALUES (?, ?, ?, ?, ?)
");

$stmt->bind_param("sssss", $full_name, $email, $contact_number, $subject, $message);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Message sent successfully"]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to send message"]);
}

$stmt->close();
$conn->close();
?>
