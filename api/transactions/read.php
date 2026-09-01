<?php

header("Content-Type: application/json");

include "../../config/database.php";

$sql = "SELECT
            transactions.id AS transaction_id,
            transactions.transaction_type,
            transactions.amount,
            transactions.reference,
            transactions.status,
            transactions.created_at,

            accounts.id AS account_id,
            accounts.account_number,
            accounts.account_type,

            customers.id AS customer_id,
            customers.name AS customer_name,
            customers.email AS customer_email

        FROM transactions

        INNER JOIN accounts
            ON transactions.account_id = accounts.id

        INNER JOIN customers
            ON accounts.customer_id = customers.id

        ORDER BY transactions.id DESC";

$result = $conn->query($sql);

if (!$result) {

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => "Failed to fetch transactions"
    ]);

    exit;
}

$transactions = [];

while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
}

http_response_code(200);

echo json_encode([
    "status" => "success",
    "count" => count($transactions),
    "data" => $transactions
]);

$conn->close();

?>