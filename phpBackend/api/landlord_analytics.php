<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

include 'db.php';

$user_id = $_GET['user_id'] ?? null;

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'User ID missing']);
    exit;
}

// Count landlord listings
$listingsQuery = $conn->prepare("SELECT COUNT(*) AS totalListings FROM listings WHERE user_id = ?");
$listingsQuery->bind_param("i", $user_id);
$listingsQuery->execute();
$totalListings = $listingsQuery->get_result()->fetch_assoc()['totalListings'];

// Count tenants if the `renting` table exists
$totalTenants = 0; // TEMPORARY — until you tell me correct table


echo json_encode([
    'success' => true,
    'totalListings' => $totalListings,
    'totalTenants' => $totalTenants
]);
