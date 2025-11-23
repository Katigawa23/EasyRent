<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$conn = new mysqli("localhost", "root", "", "rentaldb");

if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit();
}

$tenantQuery = $conn->query("
    SELECT u.*
    FROM users u
    JOIN user_roles ur ON u.id = ur.user_id
    WHERE ur.role_id = 1
");

// FETCH APPROVED LANDLORDS
$landlordQuery = $conn->query("
    SELECT u.*, lr.status
    FROM users u
    JOIN landlordreg lr ON u.id = lr.user_id
    WHERE lr.status = 'approved'
");

$tenants = [];
$landlords = [];

while ($row = $tenantQuery->fetch_assoc()) {
    $tenants[] = $row;
}

while ($row = $landlordQuery->fetch_assoc()) {
    $landlords[] = $row;
}

echo json_encode([
    "success" => true,
    "tenants" => $tenants,
    "landlords" => $landlords
]);

$conn->close();
?>
