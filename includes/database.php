<?php

declare(strict_types=1);

$host = getenv('BOOK_DB_HOST') ?: 'localhost';
$databaseName = getenv('BOOK_DB_NAME') ?: 'book_reservation';
$databaseUser = getenv('BOOK_DB_USER') ?: 'root';
$databasePassword = (string) getenv('BOOK_DB_PASSWORD');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli($host, $databaseUser, $databasePassword, $databaseName);
$db->set_charset('utf8mb4');
