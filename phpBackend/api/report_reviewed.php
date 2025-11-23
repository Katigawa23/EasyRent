<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

include_once("db.php");

// Read incoming JSON
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data["id"])) {
    echo json_encode(["success" => false, "message" => "Missing report ID"]);
    exit;
}

$reportId = intval($data["id"]);

// Update 'view' column to seen
$query = "UPDATE reports SET view = 'seen' WHERE report_id = $reportId";

if (mysqli_query($conn, $query)) {
    echo json_encode(["success" => true, "message" => "Report marked as seen"]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to update status"]);
}
?>
