<?php

$host = "localhost";
$username = "root";
$password = "";
$database = "almakick";

$conn = new mysqli($host, $username, $password, $database);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($conn->connect_error) {
    die("Errore di connessione al database: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");