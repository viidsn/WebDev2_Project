<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_login();

$username = $_SESSION['username'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf_token()) {
        http_response_code(403);
        exit('The form expired. Return to My reservations and try again.');
    }

    $isbn = trim(input_text($_POST['isbn'] ?? ''));
    $cancelled = false;
    $message = 'This reservation could not be found.';

    if ($isbn !== '' && strlen($isbn) <= 20) {
        try {
            require __DIR__ . '/includes/database.php';

            $statement = $db->prepare('DELETE FROM reservations WHERE isbn = ? AND username = ?');
            $statement->execute([$isbn, $username]);
            $cancelled = $statement->affected_rows === 1;
            if ($cancelled) {
                $message = 'Reservation cancelled.';
            }
        } catch (mysqli_sql_exception $exception) {
            error_log($exception->getMessage());
            $message = 'Could not cancel the reservation. Please try again.';
        }
    }

    $_SESSION['cancellation'] = ['message' => $message, 'success' => $cancelled];
    redirect('reservations.php');
}

$isbn = trim(input_text($_GET['isbn'] ?? ''));
$reservation = null;
$error = '';

if ($isbn !== '' && strlen($isbn) <= 20) {
    try {
        require __DIR__ . '/includes/database.php';

        $statement = $db->prepare(
            'SELECT books.isbn, books.book_title
             FROM reservations
             JOIN books ON books.isbn = reservations.isbn
             WHERE reservations.isbn = ? AND reservations.username = ?'
        );
        $statement->execute([$isbn, $username]);
        $reservation = $statement->get_result()->fetch_assoc();
    } catch (mysqli_sql_exception $exception) {
        error_log($exception->getMessage());
        $error = 'Reservations are temporarily unavailable.';
        http_response_code(503);
    }
}

if ($reservation === null && $error === '') {
    $error = 'This reservation could not be found.';
    http_response_code(404);
}

$pageTitle = 'Cancel reservation';
require __DIR__ . '/includes/header.php';
?>
<section class="card">
    <h1>Cancel reservation</h1>
    <?php if ($error !== ''): ?>
        <p class="error" role="alert"><?= escape($error) ?></p>
        <a href="reservations.php">My reservations</a>
    <?php else: ?>
        <p>Cancel your reservation for <strong><?= escape($reservation['book_title']) ?></strong>?</p>
        <form class="reservation-actions" method="post" action="cancel_reservation.php">
            <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
            <input type="hidden" name="isbn" value="<?= escape($reservation['isbn']) ?>">
            <button type="submit">Confirm cancellation</button>
            <a href="reservations.php">Keep reservation</a>
        </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.html'; ?>
