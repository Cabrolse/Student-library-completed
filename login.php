<?php
require_once __DIR__ . '/includes/ui.php';

if (isset($_SESSION['email'])) {
    redirect('index.php');
}

$email = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $email = input($_POST, 'Email');
    // Passwords are deliberately not trimmed: spaces can be part of a password.
    $password = isset($_POST['Password']) && is_string($_POST['Password'])
        ? $_POST['Password'] : '';

    if (!csrf_valid()) {
        $error = 'Your session has refreshed. Please try logging in again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email address and your password.';
    } else {
        try {
            $conn = db();
            $stmt = $conn->prepare('SELECT Email AS email, Password AS password, userName FROM users WHERE Email = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['email'] = $user['email'];
                $_SESSION['userName'] = $user['userName'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                set_flash('Welcome back! Your next good read is waiting.');
                redirect('index.php');
            }

            $error = 'That email and password do not match. Please try again.';
        } catch (Throwable $exception) {
            error_log('Student Library login failed: ' . $exception->getMessage());
            $error = 'We could not connect to your library right now. Please try again shortly.';
        }
    }
}

render_auth_start('login');
?>

<p class="eyebrow">A GOOD PLACE TO BEGIN</p>
<h1 class="auth-heading">Welcome back.</h1>
<p class="form-subtitle">Log in to find your next read and make a little progress.</p>

<?php render_flash(); ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert" id="login-error"><?= h($error) ?></div>
<?php endif; ?>

<form action="login.php" method="post" class="auth-form">
    <?php csrf_field(); ?>

    <div class="field">
        <label class="field-label" for="Email">Email address</label>
        <input class="input" type="email" id="Email" name="Email"
               value="<?= h($email) ?>" placeholder="you@example.com"
               autocomplete="email" autocapitalize="none" spellcheck="false" required
               <?= $error !== '' ? 'aria-describedby="login-error"' : '' ?>>
    </div>

    <div class="field">
        <label class="field-label" for="Password">Password</label>
        <div class="password-wrap">
            <input class="input" type="password" id="Password" name="Password"
                   placeholder="Enter your password" autocomplete="current-password" required>
            <button type="button" class="password-toggle" data-toggle-password="Password"
                    aria-label="Show password" aria-pressed="false">Show</button>
        </div>
    </div>

    <button class="button button-primary button-block" name="submit" type="submit">Log in</button>
</form>

<p class="auth-switch">New here? <a href="signup.php">Create an account</a></p>

<?php render_auth_end(); ?>
