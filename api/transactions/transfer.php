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
    !isset($data->from_account_id) ||
    !isset($data->to_account_id) ||
    !isset($data->amount)
) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Sender account, receiver account and amount are required"
    ]);

    exit;
}


$fromAccount = intval($data->from_account_id);
$toAccount = intval($data->to_account_id);
$amount = floatval($data->amount);


// Validate account IDs
if ($fromAccount <= 0 || $toAccount <= 0) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Invalid account ID"
    ]);

    exit;
}


// Sender and receiver cannot be same
if ($fromAccount === $toAccount) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Sender and receiver accounts cannot be the same"
    ]);

    exit;
}


// Validate amount
if ($amount <= 0) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Transfer amount must be greater than zero"
    ]);

    exit;
}


// Start database transaction
$conn->begin_transaction();

try {

    /*
     * Get sender account
     * FOR UPDATE locks the row until COMMIT/ROLLBACK
     */
    $senderSql = "SELECT id, balance, status
                  FROM accounts
                  WHERE id = ?
                  FOR UPDATE";

    $senderStmt = $conn->prepare($senderSql);
    $senderStmt->bind_param("i", $fromAccount);
    $senderStmt->execute();

    $senderResult = $senderStmt->get_result();


    if ($senderResult->num_rows === 0) {

        throw new Exception(
            "Sender account not found",
            404
        );
    }


    $sender = $senderResult->fetch_assoc();


    // Check sender status
    if ($sender["status"] !== "active") {

        throw new Exception(
            "Sender account is not active",
            400
        );
    }


    /*
     * Get receiver account
     */
    $receiverSql = "SELECT id, balance, status
                    FROM accounts
                    WHERE id = ?
                    FOR UPDATE";

    $receiverStmt = $conn->prepare($receiverSql);
    $receiverStmt->bind_param("i", $toAccount);
    $receiverStmt->execute();

    $receiverResult = $receiverStmt->get_result();


    if ($receiverResult->num_rows === 0) {

        throw new Exception(
            "Receiver account not found",
            404
        );
    }


    $receiver = $receiverResult->fetch_assoc();


    // Check receiver status
    if ($receiver["status"] !== "active") {

        throw new Exception(
            "Receiver account is not active",
            400
        );
    }


    $senderBalance = floatval($sender["balance"]);
    $receiverBalance = floatval($receiver["balance"]);


    // Check sufficient balance
    if ($amount > $senderBalance) {

        throw new Exception(
            "Insufficient balance",
            400
        );
    }


    // Calculate new balances
    $newSenderBalance = $senderBalance - $amount;
    $newReceiverBalance = $receiverBalance + $amount;


    // Update sender
    $updateSenderSql = "UPDATE accounts
                        SET balance = ?
                        WHERE id = ?";

    $updateSenderStmt = $conn->prepare($updateSenderSql);

    $updateSenderStmt->bind_param(
        "di",
        $newSenderBalance,
        $fromAccount
    );

    if (!$updateSenderStmt->execute()) {

        throw new Exception(
            "Failed to update sender balance",
            500
        );
    }


    // Update receiver
    $updateReceiverSql = "UPDATE accounts
                          SET balance = ?
                          WHERE id = ?";

    $updateReceiverStmt = $conn->prepare($updateReceiverSql);

    $updateReceiverStmt->bind_param(
        "di",
        $newReceiverBalance,
        $toAccount
    );

    if (!$updateReceiverStmt->execute()) {

        throw new Exception(
            "Failed to update receiver balance",
            500
        );
    }


    // Generate reference
    $reference = "TRF-" . strtoupper(uniqid());


    /*
     * Create withdrawal transaction
     * for sender
     */
    $senderTransactionSql =
        "INSERT INTO transactions
        (
            account_id,
            transaction_type,
            amount,
            reference,
            status
        )
        VALUES (?, 'withdraw', ?, ?, 'completed')";

    $senderTransactionStmt =
        $conn->prepare($senderTransactionSql);

    $senderTransactionStmt->bind_param(
        "ids",
        $fromAccount,
        $amount,
        $reference
    );

    if (!$senderTransactionStmt->execute()) {

        throw new Exception(
            "Failed to create sender transaction",
            500
        );
    }


    /*
     * Create deposit transaction
     * for receiver
     */
    $receiverTransactionSql =
        "INSERT INTO transactions
        (
            account_id,
            transaction_type,
            amount,
            reference,
            status
        )
        VALUES (?, 'deposit', ?, ?, 'completed')";

    $receiverTransactionStmt =
        $conn->prepare($receiverTransactionSql);

    $receiverTransactionStmt->bind_param(
        "ids",
        $toAccount,
        $amount,
        $reference
    );

    if (!$receiverTransactionStmt->execute()) {

        throw new Exception(
            "Failed to create receiver transaction",
            500
        );
    }


    // Everything successful
    $conn->commit();


    http_response_code(201);

    echo json_encode([
        "status" => "success",
        "message" => "Transfer completed successfully",
        "reference" => $reference,
        "amount" => $amount,

        "sender" => [
            "account_id" => $fromAccount,
            "previous_balance" => $senderBalance,
            "new_balance" => $newSenderBalance
        ],

        "receiver" => [
            "account_id" => $toAccount,
            "previous_balance" => $receiverBalance,
            "new_balance" => $newReceiverBalance
        ]
    ]);
} catch (Exception $e) {

    // Undo all database changes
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
