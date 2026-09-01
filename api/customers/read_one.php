<?php

header("Content-Type: application/json");

include "../../config/database.php";

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Valid customer ID is required"
    ]);

    exit;
}

$id = intval($_GET["id"]);

$sql = "SELECT id, name, email, phone, address, status, created_at
        FROM customers
        WHERE id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {

    http_response_code(404);

    echo json_encode([
        "status" => "error",
        "message" => "Customer not found"
    ]);

    exit;
}

$customer = $result->fetch_assoc();

http_response_code(200);

echo json_encode([
    "status" => "success",
    "data" => $customer
]);

$stmt->close();
$conn->close();

?>