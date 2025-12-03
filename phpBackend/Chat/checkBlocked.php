<?php
header("Content-Type: application/json");
include("../api/db.php");

$blocker_id = intval($_GET['blocker_id'] ?? 0);
$blocked_id = intval($_GET['blocked_id'] ?? 0);

$res = $conn->query("SELECT * FROM user_blocks WHERE blocker_id=$blocker_id AND blocked_id=$blocked_id");
echo json_encode(["blocked" => $res->num_rows > 0 ? 1 : 0]);
?>
