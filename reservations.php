<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_login();

$cancellation = $_SESSION['cancellation'] ?? null;
unset($_SESSION['cancellation']);
$reservations = [];
$error = '';

try {
    require __DIR__ . '/includes/database.php';

    $statement = $db->prepare(
        'SELECT books.isbn, books.book_title, books.author, reservations.reserved_date
         FROM reservations
         JOIN books ON books.isbn = reservations.isbn
         WHERE reservations.username = ?
         ORDER BY reservations.reserved_date DESC, books.book_title, books.isbn'
    );
    $statement->execute([$_SESSION['username']]);
    $reservations = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    $error = 'Your reservations are temporarily unavailable.';
    http_response_code(503);
}

$pageTitle = 'My reservations';
require __DIR__ . '/includes/header.php';
?>
<section class="card card-wide">
    <h1>My reservations</h1>

    <?php if ($cancellation !== null): ?>
        <p class="<?= $cancellation['success'] ? 'notice' : 'error' ?>"
           role="<?= $cancellation['success'] ? 'status' : 'alert' ?>">
            <?= escape($cancellation['message']) ?>
        </p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="error" role="alert"><?= escape($error) ?></p>
    <?php elseif ($reservations === []): ?>
        <p>You have no reservations.</p>
        <p><a href="index.php">Browse the catalogue</a></p>
    <?php else: ?>
        <ul class="book-cards" role="list">
            <?php foreach ($reservations as $reservation): ?>
                <li>
                    <strong><?= escape($reservation['book_title']) ?></strong>
                    <p><?= escape($reservation['author']) ?></p>
                    <div class="book-card-details">
                        <time datetime="<?= escape($reservation['reserved_date']) ?>">
                            <?= escape($reservation['reserved_date']) ?>
                        </time>
                        <a href="cancel_reservation.php?isbn=<?= rawurlencode($reservation['isbn']) ?>"
                           aria-label="Cancel reservation for <?= escape($reservation['book_title']) ?>">Cancel reservation</a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.html'; ?>
