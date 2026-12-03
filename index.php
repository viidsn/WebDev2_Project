<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_login();

$books = [];
$categories = [];
$error = '';
$booksPerPage = 4;
$reservationNotice = $_SESSION['reservation_notice'] ?? '';
$reservationError = $_SESSION['reservation_error'] ?? '';
unset($_SESSION['reservation_notice'], $_SESSION['reservation_error']);

$title = trim(input_text($_GET['title'] ?? ''));
$author = trim(input_text($_GET['author'] ?? ''));
$category = trim(input_text($_GET['category'] ?? ''));
$filters = [];
foreach (['title' => $title, 'author' => $author, 'category' => $category] as $name => $value) {
    if ($value !== '') {
        $filters[$name] = $value;
    }
}

try {
    require __DIR__ . '/includes/database.php';

    $categories = $db->query(
        'SELECT category_id, category_description FROM categories ORDER BY category_description'
    )->fetch_all(MYSQLI_ASSOC);

    // The outer percent signs allow partial matches. Treat typed wildcard characters as text.
    $likeEscapes = ['!' => '!!', '%' => '!%', '_' => '!_'];
    $titlePattern = '%' . strtr($title, $likeEscapes) . '%';
    $authorPattern = '%' . strtr($author, $likeEscapes) . '%';

    $from = " FROM books
              JOIN categories ON categories.category_id = books.category_id
              WHERE books.book_title LIKE ? ESCAPE '!'
                AND books.author LIKE ? ESCAPE '!'
                AND (? = '' OR books.category_id = ?)";
    $countStatement = $db->prepare('SELECT COUNT(*) AS book_count' . $from);
    $countStatement->execute([$titlePattern, $authorPattern, $category, $category]);
    $count = $countStatement->get_result()->fetch_assoc();
    $bookCount = (int) $count['book_count'];
    $pageCount = max(1, (int) ceil($bookCount / $booksPerPage));
    $requestedPage = (int) filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
    $page = min($pageCount, max(1, $requestedPage));
    $offset = ($page - 1) * $booksPerPage;

    $statement = $db->prepare(
        'SELECT books.isbn, books.book_title, books.author, categories.category_description, books.reserved'
        . $from . ' ORDER BY books.book_title, books.isbn LIMIT ? OFFSET ?'
    );
    $statement->bind_param('ssssii', $titlePattern, $authorPattern, $category, $category, $booksPerPage, $offset);
    $statement->execute();
    $books = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $reserveUrl = 'reserve.php?' . http_build_query($filters + ['page' => $page]);
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    $error = 'The book list is temporarily unavailable.';
    http_response_code(503);
}

$pageTitle = 'Books';
require __DIR__ . '/includes/header.php';
?>
<section class="card card-wide" aria-label="Books">
    <form class="book-search" method="get" action="index.php" aria-label="Search books">
        <div class="field">
            <label for="title">Title</label>
            <input id="title" name="title" type="search" value="<?= escape($title) ?>">
        </div>
        <div class="field">
            <label for="author">Author</label>
            <input id="author" name="author" type="search" value="<?= escape($author) ?>">
        </div>
        <div class="field">
            <label for="category">Category</label>
            <div class="category-select">
                <select id="category" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $option): ?>
                        <option value="<?= escape($option['category_id']) ?>" <?= $category === $option['category_id'] ? 'selected' : '' ?>>
                            <?= escape($option['category_description']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="book-search-actions">
            <button type="submit">Search</button>
            <?php if ($filters !== []): ?>
                <a href="index.php">Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($reservationNotice !== ''): ?>
        <p class="notice" role="status"><?= escape($reservationNotice) ?></p>
    <?php endif; ?>
    <?php if ($reservationError !== ''): ?>
        <p class="error" role="alert"><?= escape($reservationError) ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="error" role="alert"><?= escape($error) ?></p>
    <?php elseif ($books === []): ?>
        <p><?= $filters === [] ? 'No books in the catalogue.' : 'No books match your search.' ?></p>
    <?php else: ?>
        <ul class="book-cards" role="list">
            <?php foreach ($books as $book): ?>
                <li>
                    <strong><?= escape($book['book_title']) ?></strong>
                    <p><?= escape($book['author']) ?></p>
                    <div class="book-card-details">
                        <span><?= escape($book['category_description']) ?></span>
                        <?php if ($book['reserved'] === 'Y'): ?>
                            <span class="book-status">Reserved</span>
                        <?php else: ?>
                            <form method="post" action="<?= escape($reserveUrl) ?>">
                                <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
                                <input type="hidden" name="isbn" value="<?= escape($book['isbn']) ?>">
                                <button type="submit" aria-label="Reserve <?= escape($book['book_title']) ?>">Reserve</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($pageCount > 1): ?>
            <nav class="book-pages" aria-label="Book list pages">
                <?php if ($page > 1): ?>
                    <a href="?<?= escape(http_build_query($filters + ['page' => $page - 1])) ?>">Previous</a>
                <?php endif; ?>
                <span>Page <?= $page ?> of <?= $pageCount ?></span>
                <?php if ($page < $pageCount): ?>
                    <a href="?<?= escape(http_build_query($filters + ['page' => $page + 1])) ?>">Next</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.html'; ?>
