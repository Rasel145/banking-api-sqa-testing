<?php

header("Content-Type: application/json");

include "config/database.php";

echo json_encode([
    "status" => "success",
    "message" => "Banking API is connected to database"
]);

?>