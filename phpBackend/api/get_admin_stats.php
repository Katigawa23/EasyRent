<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
include_once("db.php");

$response = [
  "totalUsers" => 0,
  "totalTenants" => 0,
  "totalLandlords" => 0,
  "totalPendingLandlords" => 0,
  "totalPosts" => 0,
  "totalReports" => 0,
];

// Total users
$response["totalUsers"] = mysqli_fetch_row(mysqli_query(
    $conn, "SELECT COUNT(*) FROM users"
))[0];

// Tenants
$response["totalTenants"] = mysqli_fetch_row(mysqli_query(
    $conn, "SELECT COUNT(*) FROM user_roles WHERE role_id = 1"
))[0];

// Landlords (approved)
$response["totalLandlords"] = mysqli_fetch_row(mysqli_query(
    $conn, "SELECT COUNT(*) FROM user_roles WHERE role_id = 2"
))[0];

// Pending landlord applications
$response["totalPendingLandlords"] = mysqli_fetch_row(mysqli_query(
    $conn, "SELECT COUNT(*) FROM landlordreg WHERE status = 'pending'"
))[0];

// Posts
$response["totalPosts"] = mysqli_fetch_row(mysqli_query(
    $conn, "SELECT COUNT(*) FROM listings"
))[0];

// Reports count
$response["totalReports"] = mysqli_fetch_row(mysqli_query(
    $conn, "SELECT COUNT(*) FROM reports"
))[0];


echo json_encode($response);
?>
