<?php

header("Content-Type: application/json");

include "../../config/database.php";

$data = json_decode(file_get_contents("php://input"));

if ($data === null) {
    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Invalid JSON format"
    ]);

    exit;
}

if (
    empty($data->customer_id) ||
    empty($data->account_number) ||
    empty($data->account_type)
) {
    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Customer ID, account number and account type are required"
    ]);

    exit;
}

$customerId = intval($data->customer_id);
$accountNumber = trim($data->account_number);
$accountType = trim($data->account_type);

$balance = isset($data->balance)
    ? floatval($data->balance)
    : 0.00;


// Validate account type
if (!in_array($accountType, ["savings", "current"])) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Invalid account type"
    ]);

    exit;
}


// Validate balance
if ($balance < 0) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Balance cannot be negative"
    ]);

    exit;
}


// Check customer
$customerSql = "SELECT id FROM customers WHERE id = ?";

$customerStmt = $conn->prepare($customerSql);
$customerStmt->bind_param("i", $customerId);
$customerStmt->execute();

$customerResult = $customerStmt->get_result();

if ($customerResult->num_rows === 0) {

    http_response_code(404);

    echo json_encode([
        "status" => "error",
        "message" => "Customer not found"
    ]);

    exit;
}


// Check duplicate account number
$accountSql = "SELECT id FROM accounts WHERE account_number = ?";

$accountStmt = $conn->prepare($accountSql);
$accountStmt->bind_param("s", $accountNumber);
$accountStmt->execute();

$accountResult = $accountStmt->get_result();

if ($accountResult->num_rows > 0) {

    http_response_code(409);

    echo json_encode([
        "status" => "error",
        "message" => "Account number already exists"
    ]);

    exit;
}


// Create account
$sql = "INSERT INTO accounts
        (customer_id, account_number, account_type, balance)
        VALUES (?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "issd",
    $customerId,
    $accountNumber,
    $accountType,
    $balance
);

if ($stmt->execute()) {

    http_response_code(201);

    echo json_encode([
        "status" => "success",
        "message" => "Account created successfully",
        "account_id" => $stmt->insert_id
    ]);

} else {

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => "Failed to create account"
    ]);
}

$stmt->close();
$accountStmt->close();
$customerStmt->close();
$conn->close();

?>