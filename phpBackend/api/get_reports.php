<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Content-Type: application/json");

include "db.php";

// Read GET parameters
$view = isset($_GET["view"]) ? $_GET["view"] : ""; // unseen, seen, or ""
$search = isset($_GET["search"]) ? $_GET["search"] : "";

// Base query
$sql = "SELECT 
            report_id,
            full_name,
            email,
            contact_number,
            subject,
            message,
            status,
            created_at,
            admin_id,
            view
        FROM reports
        WHERE 1";

// Filter by seen/unseen
if ($view === "unseen") {
    $sql .= " AND view = 'unseen'";
} else if ($view === "seen") {
    $sql .= " AND view = 'seen'";
}

// Search filter
if (!empty($search)) {
    $search = $conn->real_escape_string($search);
    $sql .= " AND (
                full_name LIKE '%$search%' OR
                email LIKE '%$search%' OR
                contact_number LIKE '%$search%' OR
                subject LIKE '%$search%' OR
                message LIKE '%$search%'
            )";
}

$sql .= " ORDER BY report_id DESC";

$result = $conn->query($sql);

$reports = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $reports[] = $row;
    }
}

echo json_encode([
    "success" => true,
    "data" => $reports
]);

$conn->close();
?>
