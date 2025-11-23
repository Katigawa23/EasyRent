<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include_once("db.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'] ?? null;
    $first_name = $_POST['first_name'] ?? '';
    $middle_name = $_POST['middle_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $birthday = $_POST['birthday'] ?? '';
    $contact = $_POST['contact'] ?? '';
    $city = $_POST['city'] ?? '';
    $barangay = $_POST['barangay'] ?? '';
    $street = $_POST['street'] ?? '';
    $house_number = $_POST['house_number'] ?? '';
    $floor_unit = $_POST['floor_unit'] ?? '';
    $postal_code = $_POST['postal_code'] ?? '';
    $other = $_POST['other'] ?? '';
    $id_type = $_POST['id_type'] ?? '';
    $id_number = $_POST['id_number'] ?? '';
    $id_expiry = $_POST['id_expiry'] ?? '';

    // === Base directory for uploads ===
    $baseDir = "../uploads/ids/";
    $userFolder = $baseDir . "user_" . $user_id . "/";

    // Create folder if missing
    if (!is_dir($userFolder)) {
        mkdir($userFolder, 0777, true);
    } else {
        // 🧹 Delete old files before new upload
        $oldFiles = glob($userFolder . '*');
        foreach ($oldFiles as $file) {
            if (is_file($file)) unlink($file);
        }
    }

    // === Upload function ===
    function uploadFile($fieldName, $uploadDir, $user_id) {
        if (!empty($_FILES[$fieldName]['name'])) {
            $fileExt = pathinfo($_FILES[$fieldName]['name'], PATHINFO_EXTENSION);
            $fileName = $fieldName . "_" . time() . "." . $fileExt;
            $targetFile = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES[$fieldName]['tmp_name'], $targetFile)) {
                // Return path to store in DB (relative to project root)
                return "uploads/ids/user_" . $user_id . "/" . $fileName;
            }
        }
        return null;
    }

    // === Handle file uploads ===
    $id_front = uploadFile('id_front', $userFolder, $user_id);
    $id_back = uploadFile('id_back', $userFolder, $user_id);

    // === Save to database ===
    $query = "INSERT INTO landlordreg (
        user_id, first_name, middle_name, last_name, birthday, contact,
        city, barangay, street, house_number, floor_unit, postal_code,
        other, id_type, id_number, id_expiry, id_front, id_back
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($query);
    $stmt->bind_param(
        "isssssssssssssssss",
        $user_id, $first_name, $middle_name, $last_name, $birthday, $contact,
        $city, $barangay, $street, $house_number, $floor_unit, $postal_code,
        $other, $id_type, $id_number, $id_expiry, $id_front, $id_back
    );

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Landlord registration submitted successfully."]);
    } else {
        echo json_encode(["success" => false, "error" => $stmt->error]);
    }

    $stmt->close();
    $conn->close();
} else {
    echo json_encode(["success" => false, "message" => "Invalid request method."]);
}
?>
