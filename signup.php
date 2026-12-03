<?php
require_once __DIR__ . '/includes/ui.php';

if (isset($_SESSION['email'])) {
    redirect('index.php');
}

$values = array_fill_keys([
    'firstname', 'secondname', 'userName', 'email',
    'addressline1', 'addressline2', 'city', 'mobile',
], '');
$errors = [];
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    foreach ($values as $name => $value) {
        $values[$name] = input($_POST, $name);
    }

    $password = isset($_POST['password']) && is_string($_POST['password'])
        ? $_POST['password'] : '';
    $repassword = isset($_POST['repassword']) && is_string($_POST['repassword'])
        ? $_POST['repassword'] : '';

    if (!csrf_valid()) {
        $error = 'Your session has refreshed. Please check your details and submit again.';
    } else {
        $required = [
            'firstname' => 'Enter your first name.',
            'secondname' => 'Enter your last name.',
            'userName' => 'Choose a username.',
            'email' => 'Enter your email address.',
            'addressline1' => 'Enter your address.',
            'city' => 'Enter your city or town.',
            'mobile' => 'Enter your mobile number.',
        ];

        foreach ($required as $name => $message) {
            if ($values[$name] === '') {
                $errors[$name] = $message;
            }
        }

        if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Use a valid email address, such as you@example.com.';
        }

        if ($values['mobile'] !== '' && !preg_match('/^[0-9]{10}$/D', $values['mobile'])) {
            $errors['mobile'] = 'Use exactly 10 digits, without spaces.';
        }

        // Keep the original coursework password rule; the interface explains it up front.
        if (strlen($password) !== 6) {
            $errors['password'] = 'Your password must be exactly 6 characters.';
        }

        if ($repassword === '') {
            $errors['repassword'] = 'Enter your password again.';
        } elseif ($password !== $repassword) {
            $errors['repassword'] = 'Your passwords do not match.';
        }

        if (!$errors) {
            try {
                $conn = db();

                $check = $conn->prepare('SELECT Email, userName FROM users WHERE Email = ? OR userName = ?');
                $check->bind_param('ss', $values['email'], $values['userName']);
                $check->execute();
                $existingUsers = $check->get_result()->fetch_all(MYSQLI_ASSOC);
                $check->close();

                foreach ($existingUsers as $existingUser) {
                    if (strcasecmp($existingUser['Email'], $values['email']) === 0) {
                        $errors['email'] = 'An account already uses this email. You can log in instead.';
                    }
                    if (strcasecmp($existingUser['userName'], $values['userName']) === 0) {
                        $errors['userName'] = 'That username is already taken. Try another one.';
                    }
                }

                // A database collation can match equivalent spellings beyond case differences.
                if ($existingUsers && !$errors) {
                    $error = 'That email or username is already in use. Please choose another or log in.';
                }

                if (!$errors && $error === '') {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare('INSERT INTO users (firstName, lastName, userName, Email, addressline1, addressline2, City, Mobile, Password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->bind_param(
                        'sssssssss',
                        $values['firstname'],
                        $values['secondname'],
                        $values['userName'],
                        $values['email'],
                        $values['addressline1'],
                        $values['addressline2'],
                        $values['city'],
                        $values['mobile'],
                        $hashedPassword
                    );
                    $stmt->execute();
                    $stmt->close();

                    set_flash('Your account is ready. Log in to start exploring.');
                    redirect('login.php');
                }
            } catch (Throwable $exception) {
                error_log('Student Library signup failed: ' . $exception->getMessage());
                $error = (int) $exception->getCode() === 1062
                    ? 'That email or username was just taken. Please choose another or log in.'
                    : 'We could not create your account right now. Please try again shortly.';
            }
        }
    }
}

// Every field error is linked to its input for screen-reader users.
$attributes = static function ($name, $hint = '') use ($errors) {
    $descriptions = [];
    if ($hint !== '') {
        $descriptions[] = $hint;
    }
    if (isset($errors[$name])) {
        $descriptions[] = $name . '-error';
    }
    return (isset($errors[$name]) ? ' aria-invalid="true"' : '')
        . ($descriptions ? ' aria-describedby="' . h(implode(' ', $descriptions)) . '"' : '');
};
$showError = static function ($name) use ($errors) {
    if (isset($errors[$name])) {
        echo '<p class="field-error" id="' . h($name) . '-error">' . h($errors[$name]) . '</p>';
    }
};

render_auth_start('signup');
?>

<p class="eyebrow">YOUR NEXT CHAPTER</p>
<h1 class="auth-heading">A space to grow.</h1>
<p class="form-subtitle">Create your library account. Find good books. Make good progress.</p>

<?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><?= h($error) ?></div>
<?php elseif ($errors): ?>
    <div class="alert alert-error" role="alert">A few details need another look. Check the highlighted fields below.</div>
<?php endif; ?>

<form action="signup.php" method="post" class="auth-form" name="signup">
    <?php csrf_field(); ?>

    <div class="form-section">
        <h2 class="form-section-title">Your details</h2>
        <p class="form-section-copy">All fields are required unless marked optional.</p>
        <div class="form-grid">
            <div class="field">
                <label class="field-label" for="firstname">First name</label>
                <input class="input" id="firstname" name="firstname" type="text" autocomplete="given-name"
                       value="<?= h($values['firstname']) ?>" required<?= $attributes('firstname') ?>>
                <?php $showError('firstname'); ?>
            </div>
            <div class="field">
                <label class="field-label" for="secondname">Last name</label>
                <input class="input" id="secondname" name="secondname" type="text" autocomplete="family-name"
                       value="<?= h($values['secondname']) ?>" required<?= $attributes('secondname') ?>>
                <?php $showError('secondname'); ?>
            </div>
            <div class="field">
                <label class="field-label" for="userName">Username</label>
                <input class="input" id="userName" name="userName" type="text" autocomplete="username"
                       autocapitalize="none" spellcheck="false" value="<?= h($values['userName']) ?>"
                       required<?= $attributes('userName') ?>>
                <?php $showError('userName'); ?>
            </div>
            <div class="field">
                <label class="field-label" for="email">Email address</label>
                <input class="input" id="email" name="email" type="email" autocomplete="email"
                       autocapitalize="none" spellcheck="false" value="<?= h($values['email']) ?>"
                       required<?= $attributes('email') ?>>
                <?php $showError('email'); ?>
            </div>
        </div>
    </div>

    <div class="form-section">
        <h2 class="form-section-title">Contact details</h2>
        <div class="form-grid">
            <div class="field field-full">
                <label class="field-label" for="addressline1">Address line 1</label>
                <input class="input" id="addressline1" name="addressline1" type="text" autocomplete="address-line1"
                       value="<?= h($values['addressline1']) ?>" required<?= $attributes('addressline1') ?>>
                <?php $showError('addressline1'); ?>
            </div>
            <div class="field field-full">
                <label class="field-label" for="addressline2">Address line 2 <span class="optional">(optional)</span></label>
                <input class="input" id="addressline2" name="addressline2" type="text" autocomplete="address-line2"
                       value="<?= h($values['addressline2']) ?>">
            </div>
            <div class="field">
                <label class="field-label" for="city">City or town</label>
                <input class="input" id="city" name="city" type="text" autocomplete="address-level2"
                       value="<?= h($values['city']) ?>" required<?= $attributes('city') ?>>
                <?php $showError('city'); ?>
            </div>
            <div class="field">
                <label class="field-label" for="mobile">Mobile number</label>
                <input class="input" id="mobile" name="mobile" type="tel" autocomplete="tel-national"
                       inputmode="numeric" pattern="[0-9]{10}" minlength="10" maxlength="10"
                       value="<?= h($values['mobile']) ?>" required<?= $attributes('mobile', 'mobile-hint') ?>>
                <p class="field-hint" id="mobile-hint">10 digits, without spaces.</p>
                <?php $showError('mobile'); ?>
            </div>
        </div>
    </div>

    <div class="form-section">
        <h2 class="form-section-title">Your password</h2>
        <div class="form-grid">
            <div class="field">
                <label class="field-label" for="password">Password</label>
                <div class="password-wrap">
                    <input class="input" id="password" name="password" type="password" autocomplete="new-password"
                           minlength="6" maxlength="6" required<?= $attributes('password', 'password-hint') ?>>
                    <button class="password-toggle" type="button" data-toggle-password="password"
                            aria-label="Show password" aria-pressed="false">Show</button>
                </div>
                <p class="field-hint" id="password-hint">Use exactly 6 characters.</p>
                <?php $showError('password'); ?>
            </div>
            <div class="field">
                <label class="field-label" for="repassword">Confirm password</label>
                <div class="password-wrap">
                    <input class="input" id="repassword" name="repassword" type="password" autocomplete="new-password"
                           minlength="6" maxlength="6" required<?= $attributes('repassword') ?>>
                    <button class="password-toggle" type="button" data-toggle-password="repassword"
                            aria-label="Show confirm password" aria-pressed="false">Show</button>
                </div>
                <?php $showError('repassword'); ?>
            </div>
        </div>
    </div>

    <button class="button button-primary button-block" name="signup" type="submit">Create account</button>
</form>

<p class="auth-switch">Already part of the library? <a href="login.php">Log in</a></p>

<?php render_auth_end(); ?>
