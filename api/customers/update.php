<?php

header("Content-Type: application/json");

include "../../config/database.php";

// Check customer ID
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Valid customer ID is required"
    ]);

    exit;
}

$id = intval($_GET["id"]);

// Get request body
$data = json_decode(file_get_contents("php://input"));

if ($data === null) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Invalid JSON format"
    ]);

    exit;
}

// Validate required fields
if (
    empty($data->name) ||
    empty($data->email) ||
    empty($data->phone)
) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Name, email and phone are required"
    ]);

    exit;
}

$name = trim($data->name);
$email = trim($data->email);
$phone = trim($data->phone);
$address = isset($data->address) ? trim($data->address) : "";

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Invalid email address"
    ]);

    exit;
}

// Check customer exists
$checkSql = "SELECT id FROM customers WHERE id = ?";

$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param("i", $id);
$checkStmt->execute();

$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows === 0) {

    http_response_code(404);

    echo json_encode([
        "status" => "error",
        "message" => "Customer not found"
    ]);

    exit;
}

// Check duplicate email
$emailSql = "SELECT id FROM customers WHERE email = ? AND id != ?";

$emailStmt = $conn->prepare($emailSql);
$emailStmt->bind_param("si", $email, $id);
$emailStmt->execute();

$emailResult = $emailStmt->get_result();

if ($emailResult->num_rows > 0) {

    http_response_code(409);

    echo json_encode([
        "status" => "error",
        "message" => "Email already exists"
    ]);

    exit;
}

// Update customer
$sql = "UPDATE customers
        SET name = ?, email = ?, phone = ?, address = ?
        WHERE id = ?";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "ssssi",
    $name,
    $email,
    $phone,
    $address,
    $id
);

if ($stmt->execute()) {

    http_response_code(200);

    echo json_encode([
        "status" => "success",
        "message" => "Customer updated successfully",
        "customer_id" => $id
    ]);

} else {

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => "Failed to update customer"
    ]);
}

$stmt->close();
$emailStmt->close();
$checkStmt->close();
$conn->close();

?>