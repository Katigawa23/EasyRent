<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

include_once("db.php");

// Handle OPTIONS (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

// =======================================
// FETCH ALL LANDLORD REGISTRATIONS
// =======================================
if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $query = "SELECT lr.*, u.first_name, u.middle_name, u.last_name, u.email, u.contact 
              FROM landlordreg lr
              JOIN users u ON lr.user_id = u.id
              ORDER BY lr.landlord_id DESC";

    $result = $conn->query($query);

    $landlords = [];

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $landlords[] = $row;
        }
    }

    echo json_encode([
        "success" => true,
        "data" => $landlords
    ]);
    exit();
}

// =======================================
// APPROVE OR REJECT LANDLORD APPLICATION
// =======================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $input = json_decode(file_get_contents("php://input"), true);

    $landlord_id = $input['landlord_id'] ?? null;
    $status = $input['status'] ?? null;

    if (!$landlord_id || !$status) {
        echo json_encode(["success" => false, "message" => "Missing required fields."]);
        exit();
    }

    // First: Get the user_id from landlordreg
    $findUser = $conn->prepare("SELECT user_id FROM landlordreg WHERE landlord_id = ?");
    $findUser->bind_param("i", $landlord_id);
    $findUser->execute();
    $userResult = $findUser->get_result();

    if ($userResult->num_rows === 0) {
        echo json_encode(["success" => false, "message" => "Landlord record not found."]);
        exit();
    }

    $user_id = $userResult->fetch_assoc()["user_id"];
    $findUser->close();

    // Update the landlord status
    $stmt = $conn->prepare("
        UPDATE landlordreg 
        SET status = ?, date_updated = CURRENT_TIMESTAMP 
        WHERE landlord_id = ?
    ");
    $stmt->bind_param("si", $status, $landlord_id);

    if (!$stmt->execute()) {
        echo json_encode(["success" => false, "error" => $stmt->error]);
        exit();
    }

    // ===========================================
    // IF APPROVED → INSERT ROLE_ID = 2 (LANDLORD)
    // ===========================================
    if ($status === "approved") {
        $checkRole = $conn->prepare("
            SELECT 1 FROM user_roles WHERE user_id = ? AND role_id = 2 LIMIT 1
        ");
        $checkRole->bind_param("i", $user_id);
        $checkRole->execute();
        $roleResult = $checkRole->get_result();

        if ($roleResult->num_rows === 0) {
            $insertRole = $conn->prepare("
                INSERT INTO user_roles (user_id, role_id) VALUES (?, 2)
            ");
            $insertRole->bind_param("i", $user_id);
            $insertRole->execute();
            $insertRole->close();
        }

        $checkRole->close();
    }

    if ($status === "rejected") {

    $removeRole = $conn->prepare("
        DELETE FROM user_roles WHERE user_id = ? AND role_id = 2
    ");
    $removeRole->bind_param("i", $user_id);
    $removeRole->execute();
    $removeRole->close();
}

    echo json_encode(["success" => true, "message" => "Landlord status updated successfully."]);
    exit();
}


// Invalid method
echo json_encode(["success" => false, "message" => "Invalid request method."]);
exit();
?>
