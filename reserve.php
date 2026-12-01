<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Use the Reserve button in the catalogue.');
}

if (!valid_csrf_token()) {
    http_response_code(403);
    exit('The form expired. Return to the catalogue and try again.');
}

$isbn = trim((string) filter_input(INPUT_POST, 'isbn'));
$filters = array_intersect_key($_GET, array_flip(['title', 'author', 'category', 'page']));
$catalogueUrl = 'index.php?' . http_build_query($filters);

if ($isbn === '' || strlen($isbn) > 20) {
    $_SESSION['reservation_error'] = 'Choose a book from the catalogue.';
    redirect($catalogueUrl);
}

try {
    require __DIR__ . '/includes/database.php';

    $statement = $db->prepare(
        'INSERT INTO reservations (isbn, username, reserved_date) VALUES (?, ?, CURRENT_DATE)'
    );
    $statement->execute([$isbn, $_SESSION['username']]);
    $_SESSION['reservation_notice'] = 'Book reserved.';
} catch (PDOException $exception) {
    $errorNumber = $exception->errorInfo[1] ?? null;

    if ($errorNumber === 1062) {
        $_SESSION['reservation_error'] = 'This book is already reserved.';
    } elseif ($errorNumber === 1452) {
        $_SESSION['reservation_error'] = 'This book could not be reserved. Refresh the catalogue and try again.';
    } else {
        error_log($exception->getMessage());
        $_SESSION['reservation_error'] = 'Reservations are temporarily unavailable. Please try again.';
    }
}

redirect($catalogueUrl);
