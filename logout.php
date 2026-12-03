<?php
require_once __DIR__ . '/includes/app.php';

// A GET request never changes the signed-in state.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect(isset($_SESSION['email']) ? 'index.php' : 'login.php');
}

if (!csrf_valid()) {
    set_flash('Your session has refreshed. Please try logging out again.', 'error');
    redirect(isset($_SESSION['email']) ? 'index.php' : 'login.php');
}

// Remove all account data and invalidate the old session ID.
// Keep a fresh, anonymous session so the next page can display confirmation.
$_SESSION = [];
session_regenerate_id(true);
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
set_flash('You are logged out. See you for your next chapter.');
redirect('login.php');
