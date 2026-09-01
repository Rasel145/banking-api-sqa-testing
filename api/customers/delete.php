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

// Check if customer exists
$checkSql = "SELECT id FROM customers WHERE id = ?";

$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param("i", $id);
$checkStmt->execute();

$result = $checkStmt->get_result();

if ($result->num_rows === 0) {

    http_response_code(404);

    echo json_encode([
        "status" => "error",
        "message" => "Customer not found"
    ]);

    exit;
}

// Delete customer
$sql = "DELETE FROM customers WHERE id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);

if ($stmt->execute()) {

    http_response_code(200);

    echo json_encode([
        "status" => "success",
        "message" => "Customer deleted successfully",
        "customer_id" => $id
    ]);

} else {

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => "Failed to delete customer"
    ]);
}

$stmt->close();
$checkStmt->close();
$conn->close();

?>