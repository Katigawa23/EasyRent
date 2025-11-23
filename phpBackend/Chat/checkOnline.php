<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

include("../api/db.php");

$id = intval($_GET['user_id']);

$sql = "SELECT 
    IF(TIMESTAMPDIFF(SECOND, last_activity, NOW()) < 10, 1, 0) AS online
FROM users WHERE id = $id";

$res = $conn->query($sql)->fetch_assoc();

echo json_encode([
    "online" => intval($res['online'])
]);
?>
