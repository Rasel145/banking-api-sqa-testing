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


// Required fields
if (
    empty($data->account_id) ||
    empty($data->transaction_type) ||
    !isset($data->amount)
) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Account ID, transaction type and amount are required"
    ]);

    exit;
}


$accountId = intval($data->account_id);
$type = trim($data->transaction_type);
$amount = floatval($data->amount);


// Validate transaction type
if (!in_array($type, ["deposit", "withdraw"])) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Invalid transaction type"
    ]);

    exit;
}


// Validate amount
if ($amount <= 0) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Amount must be greater than zero"
    ]);

    exit;
}


// Start database transaction
$conn->begin_transaction();

try {

    // Get account
    $sql = "SELECT id, balance, status
            FROM accounts
            WHERE id = ?
            FOR UPDATE";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param("i", $accountId);

    $stmt->execute();

    $result = $stmt->get_result();


    // Account not found
    if ($result->num_rows === 0) {

        throw new Exception(
            "Account not found",
            404
        );
    }


    $account = $result->fetch_assoc();

    $currentBalance = floatval($account["balance"]);


    // Check account status
    if ($account["status"] !== "active") {

        throw new Exception(
            "Account is not active",
            400
        );
    }


    // Deposit
    if ($type === "deposit") {

        $newBalance = $currentBalance + $amount;
    }


    // Withdraw
    if ($type === "withdraw") {

        if ($amount > $currentBalance) {

            throw new Exception(
                "Insufficient balance",
                400
            );
        }

        $newBalance = $currentBalance - $amount;
    }


    // Update account balance
    $updateSql = "UPDATE accounts
                  SET balance = ?
                  WHERE id = ?";

    $updateStmt = $conn->prepare($updateSql);

    $updateStmt->bind_param(
        "di",
        $newBalance,
        $accountId
    );


    if (!$updateStmt->execute()) {

        throw new Exception(
            "Failed to update account balance",
            500
        );
    }


    // Generate unique reference
    $reference = "TXN-" . strtoupper(
        uniqid()
    );


    // Insert transaction
    $insertSql = "INSERT INTO transactions
                  (
                      account_id,
                      transaction_type,
                      amount,
                      reference,
                      status
                  )
                  VALUES (?, ?, ?, ?, 'completed')";

    $insertStmt = $conn->prepare($insertSql);

    $insertStmt->bind_param(
        "isds",
        $accountId,
        $type,
        $amount,
        $reference
    );


    if (!$insertStmt->execute()) {

        throw new Exception(
            "Failed to create transaction",
            500
        );
    }


    // Commit
    $conn->commit();


    http_response_code(201);

    echo json_encode([
        "status" => "success",
        "message" => "Transaction completed successfully",
        "transaction_id" => $insertStmt->insert_id,
        "reference" => $reference,
        "transaction_type" => $type,
        "amount" => $amount,
        "previous_balance" => $currentBalance,
        "new_balance" => $newBalance
    ]);
} catch (Exception $e) {

    $conn->rollback();

    $code = $e->getCode();

    if ($code < 400 || $code > 599) {
        $code = 500;
    }

    http_response_code($code);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}


$conn->close();
