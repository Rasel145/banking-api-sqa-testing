<?php

header("Content-Type: application/json");

include "../../config/database.php";

$sql = "SELECT id, name, email, phone, address, status, created_at
        FROM customers
        ORDER BY id DESC";

$result = $conn->query($sql);

if (!$result) {
    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => "Failed to fetch customers"
    ]);

    exit;
}

$customers = [];

while ($row = $result->fetch_assoc()) {
    $customers[] = $row;
}

http_response_code(200);

echo json_encode([
    "status" => "success",
    "count" => count($customers),
    "data" => $customers
]);

$conn->close();

?>