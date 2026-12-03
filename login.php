<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';

if (isset($_SESSION['username'])) {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(input_text($_POST['username'] ?? ''));
    $password = input_text($_POST['password'] ?? '');
    $_SESSION['login_username'] = $username;

    if (!valid_csrf_token()) {
        $_SESSION['login_error'] = 'The form expired. Please try again.';
        redirect('login.php');
    }

    if ($username === '' || $password === '') {
        $_SESSION['login_error'] = 'Enter your username and password.';
        redirect('login.php');
    }

    try {
        require __DIR__ . '/includes/database.php';

        $statement = $db->prepare('SELECT username, password FROM users WHERE username = ?');
        $statement->execute([$username]);
        $user = $statement->get_result()->fetch_assoc();
    } catch (mysqli_sql_exception $exception) {
        error_log($exception->getMessage());
        $_SESSION['login_error'] = 'Sign-in is temporarily unavailable. Please try again.';
        redirect('login.php');
    }

    if (!$user || !password_verify($password, $user['password'])) {
        $_SESSION['login_error'] = 'The username or password is incorrect.';
        redirect('login.php');
    }

    session_regenerate_id(true);
    $_SESSION = ['username' => $user['username']];
    redirect('index.php');
}

$username = $_SESSION['login_username'] ?? '';
$error = $_SESSION['login_error'] ?? '';
$registered = $_SESSION['registered'] ?? false;
unset($_SESSION['login_username'], $_SESSION['login_error'], $_SESSION['registered']);

$pageTitle = 'Sign in';
require __DIR__ . '/includes/header.php';
?>
<section class="card">
    <h1>Sign in</h1>
    <?php if ($registered): ?>
        <p class="notice" role="status">Your account was created. You can sign in now.</p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <p class="error" role="alert"><?= escape($error) ?></p>
    <?php endif; ?>
    <form method="post" class="form">
        <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
        <label for="username">Username</label>
        <input id="username" name="username" autocomplete="username" value="<?= escape($username) ?>" required>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button type="submit">Sign in</button>
    </form>
    <p class="form-link"><a href="register.php">Create an account</a></p>
</section>
<?php require __DIR__ . '/includes/footer.html'; ?>
