<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

include_once("db.php");

$data = json_decode(file_get_contents("php://input"), true);
$user_id = $data["user_id"] ?? null;

if (!$user_id) {
    echo json_encode(["success" => false, "error" => "Missing user ID"]);
    exit;
}

$response = [
    "success" => true,
    "hasSubmitted" => false,
    "status" => null,        // ✅ FIXED HERE
    "isLandlord" => false,
    "welcomeShown" => false
];

// 1️⃣ Check landlord registration
$query = "SELECT landlord_id, status FROM landlordreg WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$landlord_status = null;

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $response["hasSubmitted"] = true;
    $response["status"] = $row["status"];
    $landlord_status = $row["status"];
}

// 2️⃣ Check role
$roleCheck = "
    SELECT ur.role_id
    FROM user_roles ur
    JOIN roles r ON r.id = ur.role_id
    WHERE ur.user_id = ? AND r.role_name = 'landlord'
    LIMIT 1
";

$stmt2 = $conn->prepare($roleCheck);
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$roleRes = $stmt2->get_result();

if ($roleRes->num_rows > 0) {
    $response["isLandlord"] = true;
    $response["hasSubmitted"] = true;
    $response["status"] = "approved";
}

// 3️⃣ Auto-assign landlord role if approved
if ($landlord_status === "approved" && !$response["isLandlord"]) {

    $roleIdQ = $conn->prepare("SELECT id FROM roles WHERE role_name='landlord' LIMIT 1");
    $roleIdQ->execute();
    $roleIdRes = $roleIdQ->get_result();

    $roleRow = $roleIdRes->fetch_assoc();
    $roleId = $roleRow["id"] ?? null;

    if ($roleId) {
        $assignRole = $conn->prepare("
            INSERT IGNORE INTO user_roles (user_id, role_id)
            VALUES (?, ?)
        ");
        $assignRole->bind_param("ii", $user_id, $roleId);
        $assignRole->execute();

        $response["isLandlord"] = true;
        $response["status"] = "approved";
    }
}

// 4️⃣ Get welcomeShown flag
$welcomeQ = $conn->prepare("SELECT landlord_welcome_shown FROM users WHERE id = ? LIMIT 1");
$welcomeQ->bind_param("i", $user_id);
$welcomeQ->execute();
$welcomeRes = $welcomeQ->get_result();

if ($welcomeRes->num_rows > 0) {
    $w = $welcomeRes->fetch_assoc();
    $response["welcomeShown"] = $w["landlord_welcome_shown"] == 1;
}

echo json_encode($response);

$stmt->close();
$stmt2->close();
$conn->close();
?>
