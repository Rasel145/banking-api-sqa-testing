<?php

header("Content-Type: application/json");

include "../../config/database.php";

// Get JSON request body
$data = json_decode(file_get_contents("php://input"));

// Check JSON format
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

// Check duplicate email
$checkSql = "SELECT id FROM customers WHERE email = ?";

$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param("s", $email);
$checkStmt->execute();

$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows > 0) {

    http_response_code(409);

    echo json_encode([
        "status" => "error",
        "message" => "Email already exists"
    ]);

    exit;
}

// Insert customer
$sql = "INSERT INTO customers
        (name, email, phone, address)
        VALUES (?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "ssss",
    $name,
    $email,
    $phone,
    $address
);

if ($stmt->execute()) {

    http_response_code(201);

    echo json_encode([
        "status" => "success",
        "message" => "Customer created successfully",
        "customer_id" => $stmt->insert_id
    ]);
} else {

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => "Failed to create customer"
    ]);
}

$stmt->close();
$checkStmt->close();
$conn->close();
