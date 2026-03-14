<?php

if ($_SERVER['SERVER_NAME'] == "localhost") {

    // Local XAMPP
    $host = "localhost";
    $user = "root";
    $pass = "";
    $db   = "shop_db";

} else {

    // InfinityFree
    $host = "sql210.infinityfree.com";
    $user = "if0_41371596";
    $pass = "3hLWOSqkkcWY";
    $db   = "if0_41371596_shop_db";
}

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("❌ Kết nối thất bại: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

?>