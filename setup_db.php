<?php
require_once 'config/db.php';
$sql = file_get_contents(__DIR__ . '/airline_db.sql');
if ($conn->multi_query($sql)) {
    do { if ($res = $conn->store_result()) { $res->free(); } } while ($conn->more_results() && $conn->next_result());
    echo "Imported successfully!";
} else {
    echo "Error: " . $conn->error;
}