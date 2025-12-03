<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

include "db.php"; // your DB connection

$data = json_decode(file_get_contents("php://input"), true);
$property_id = intval($data['property_id'] ?? 0);
$tenant_id   = intval($data['tenant_id'] ?? 0);
$tenant_name = trim($data['tenant_name'] ?? '');
$day         = trim($data['day'] ?? '');
$time        = trim($data['time'] ?? '');
$date        = trim($data['date'] ?? '');

if (!$property_id || !$tenant_id || !$day || !$time || !$date) {
    echo json_encode(["success" => false, "message" => "Missing required fields."]);
    exit();
}

// Check if tenant already has a pending viewing
$checkPending = $conn->prepare("
    SELECT id FROM viewings 
    WHERE tenant_id = ? AND status = 'pending'
    LIMIT 1
");
$checkPending->bind_param("i", $tenant_id);
$checkPending->execute();
$resultPending = $checkPending->get_result();

if ($resultPending->num_rows > 0) {
    echo json_encode([
        "success" => false, 
        "message" => "You already have a pending viewing request. Please wait."
    ]);
    exit();
}

// Insert new viewing
$insert = $conn->prepare("
    INSERT INTO viewings (property_id, tenant_id, tenant_name, day, date, time, status, created_at)
    VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
");
$insert->bind_param("iissss", $property_id, $tenant_id, $tenant_name, $day, $date, $time);

if ($insert->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Viewing scheduled successfully.",
        "data" => [
            "viewing_id" => $conn->insert_id,
            "property_id" => $property_id,
            "tenant_id" => $tenant_id,
            "tenant_name" => $tenant_name,
            "day" => $day,
            "date" => $date,
            "time" => $time,
            "status" => "pending"
        ]
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to schedule viewing."]);
}

$conn->close();
?>
