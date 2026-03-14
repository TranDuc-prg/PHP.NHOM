<?php
require_once 'config/db.php';

$sql = "SELECT id, fullname, phone 
        FROM orders 
        ORDER BY id DESC 
        LIMIT 1";

$res = $conn->query($sql);
$row = $res->fetch_assoc();

echo json_encode([
    "new" => true,
    "id" => (int)$row['id'],
    "name" => $row['fullname'],
    "phone" => $row['phone']
]);