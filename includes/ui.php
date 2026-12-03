<?php
require_once __DIR__ . '/app.php';

/** Small, self-contained icons keep the interface fast and usable offline. */
function icon($name)
{
    $paths = [
        'book' => '<path d="M4 4.5c3-1 5-.5 8 1.5 3-2 5-2.5 8-1.5v15c-3-1-5-.5-8 1.5-3-2-5-2.5-8-1.5z"/><path d="M12 6v15M7 8h2M15 8h2"/>',
        'grid' => '<rect x="3.5" y="3.5" width="6.5" height="6.5" rx="1.5"/><rect x="14" y="3.5" width="6.5" height="6.5" rx="1.5"/><rect x="3.5" y="14" width="6.5" height="6.5" rx="1.5"/><rect x="14" y="14" width="6.5" height="6.5" rx="1.5"/>',
        'bookmark' => '<path d="M6 4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v17l-6-4-6 4z"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
        'logout' => '<path d="M9 4H5v16h4M9 12h12m-4-4 4 4-4 4"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'close' => '<path d="m6 6 12 12M6 18 18 6"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'chevron-left' => '<path d="m14 6-6 6 6 6"/>',
        'chevron-right' => '<path d="m10 6 6 6-6 6"/>',
        'list' => '<path d="M9 5h12M9 12h12M9 19h12M3 5h1M3 12h1M3 19h1"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5 19 19M5 19l1.5-1.5M17.5 6.5 19 5"/>',
        'leaf' => '<path d="M20 4C8 2 2 9 6 15s14 1 14-11ZM6 20l9-10"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7v.5"/>',
        'reset' => '<path d="M3 11a9 9 0 1 1 2 7M3 4v7h7"/>',
        'play' => '<path d="m9 5 11 7-11 7z"/>',
        'spark' => '<path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5z"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? $paths['book']) . '</svg>';
}

function render_head($title, $bodyClass = '')
{
    ?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#294d3f">
    <meta name="description" content="Your student library, thoughtfully organised. Discover books, reserve your next read, and make space for good ideas.">
    <title><?= h($title) ?> | Student Library</title>
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/app.js" defer></script>
</head>
<body class="<?= h($bodyClass) ?>">
<a class="skip-link" href="#main">Skip to content</a>
<?php
}

function render_brand()
{
    ?><a class="brand" href="index.php" aria-label="Student Library home"><span class="brand-mark"><?= icon('book') ?></span><span>student<span class="brand-second">library<span class="brand-dot">.</span></span></span></a><?php
}

function render_flash()
{
    $flash = take_flash();
    if (!$flash) { return; }
    $type = in_array($flash['type'], ['success', 'error', 'info', 'warning'], true) ? $flash['type'] : 'info';
    ?><div class="alert alert-<?= h($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><span class="alert-icon"><?= icon($type === 'success' ? 'check' : 'info') ?></span><span><?= h($flash['message']) ?></span><button class="icon-button alert-close" type="button" data-dismiss-alert aria-label="Dismiss message"><?= icon('close') ?></button></div><?php
}

function render_app_start($title, $active = 'browse', $reservationCount = 0)
{
    render_head($title, 'app-body');
    $username = $_SESSION['userName'] ?? 'Student';
    $initial = function_exists('mb_substr') ? mb_substr($username, 0, 1, 'UTF-8') : substr($username, 0, 1);
    ?>
<div class="app-layout">
    <aside class="sidebar" id="sidebar" aria-label="Main navigation">
        <div class="sidebar-brand"><?php render_brand(); ?><button type="button" class="icon-button mobile-nav-close" data-close-nav aria-label="Close navigation"><?= icon('close') ?></button></div>
        <p class="sidebar-label">YOUR LITTLE LEARNING SPACE</p>
        <nav class="main-nav">
            <a href="index.php" class="nav-link <?= $active === 'browse' ? 'is-active' : '' ?>" <?= $active === 'browse' ? 'aria-current="page"' : '' ?>><?= icon('grid') ?><span>Browse books</span></a>
            <a href="my_reservations.php" class="nav-link <?= $active === 'reservations' ? 'is-active' : '' ?>" <?= $active === 'reservations' ? 'aria-current="page"' : '' ?>><?= icon('bookmark') ?><span>My reservations</span><?php if ($reservationCount !== null): ?><span class="nav-count"><?= (int) $reservationCount ?></span><?php endif; ?></a>
        </nav>
        <div class="sidebar-note"><span class="note-flower" aria-hidden="true"><?= icon('spark') ?></span><h2>A little reading.<br>A little growing.</h2><p>Big ideas often start<br>with just one page.</p><span class="note-line" aria-hidden="true"></span></div>
        <div class="sidebar-bottom"><span class="sidebar-bottom-icon"><?= icon('leaf') ?></span><p>A good place<br>to get inspired.</p></div>
    </aside>
    <button class="nav-scrim" type="button" data-close-nav aria-label="Close navigation" tabindex="-1"></button>
    <div class="app-workspace">
        <header class="topbar"><div class="topbar-left"><button type="button" class="icon-button mobile-nav-toggle" data-toggle-nav aria-controls="sidebar" aria-expanded="false" aria-label="Open navigation"><?= icon('menu') ?></button><span class="breadcrumb">Your library<span class="breadcrumb-divider">/</span><span><?= h($title) ?></span></span></div><div class="topbar-right"><span class="today-label" data-today><?= h(date('D, j M')) ?></span><span class="user-avatar" aria-hidden="true"><?= h(strtoupper($initial)) ?></span><span class="user-name"><?= h($username) ?></span><form action="logout.php" method="post" class="logout-form"><?php csrf_field(); ?><button class="icon-button" title="Log out" aria-label="Log out" type="submit"><?= icon('logout') ?></button></form></div></header>
        <main class="main-content" id="main">
        <?php render_flash(); ?>
<?php
}

function render_app_end()
{
    ?><footer class="app-footer"><span>Student Library</span><span>Make time for what makes you curious.</span></footer></main></div></div></body></html><?php
}

function render_stack($class = '')
{
    ?><div class="book-stack <?= h($class) ?>" aria-hidden="true"><span class="stack-spark spark-one"><?= icon('spark') ?></span><span class="stack-spark spark-two"><?= icon('spark') ?></span><div class="stack-book stack-book-one"><span>stay curious</span><i></i></div><div class="stack-book stack-book-two"><span>GOOD IDEAS INSIDE</span><i></i></div><div class="stack-book stack-book-three"><span>one page at a time</span><i></i></div><div class="stack-book stack-book-four"><span>read. learn. grow.</span><i></i></div><span class="stack-ground"></span></div><?php
}

function render_auth_start($mode = 'login')
{
    render_head($mode === 'signup' ? 'Create your account' : 'Welcome back', 'auth-body');
    ?>
<div class="auth-layout"><aside class="auth-story"><?php render_brand(); ?><div class="auth-story-content"><span class="eyebrow">A GOOD PLACE TO BEGIN</span><h2>Your next<br>chapter<br><em>starts here.</em></h2><p>A book for your next big idea.<br>A little space to make it happen.</p><?php render_stack('auth-stack'); ?></div><p class="auth-story-footer"><?= icon('leaf') ?> A little curiosity goes a long way.</p></aside><main class="auth-main" id="main"><div class="auth-mobile-brand"><?php render_brand(); ?></div><div class="auth-form-container <?= $mode === 'signup' ? 'signup-container' : '' ?>">
<?php
}

function render_auth_end()
{
    ?></div><footer class="auth-footer"><span>© <?= h(date('Y')) ?> Student Library</span><span>Read. Learn. Grow.</span></footer></main></div></body></html><?php
}

function cover_tone($isbn)
{
    return abs((int) crc32((string) $isbn)) % 6;
}

function render_book_cover($book, $small = false)
{
    ?><div class="book-cover tone-<?= cover_tone($book['isbn']) ?> <?= $small ? 'book-cover-small' : '' ?>" aria-hidden="true"><div class="cover-art"><span class="cover-imprint">THE STUDENT LIBRARY</span><span class="cover-title"><?= h($book['bookTitle']) ?></span><span class="cover-shape"></span><span class="cover-author"><?= h($book['author']) ?></span></div></div><?php
}

function display_date($value)
{
    if (!$value) { return 'Not recorded'; }
    $time = strtotime((string) $value);
    return $time ? date('j M Y', $time) : 'Not recorded';
}

function render_timer()
{
    ?><section class="focus-card" aria-labelledby="focus-title" data-focus-timer><div class="rail-heading"><h2 id="focus-title"><?= icon('sun') ?> A moment to focus</h2><span class="tiny-tag">FOR YOU</span></div><p>One book. One small step.</p><div class="focus-duration" role="group" aria-label="Focus duration"><button type="button" data-duration="25" class="is-active" aria-pressed="true">25 min</button><button type="button" data-duration="45" aria-pressed="false">45 min</button></div><div class="timer-digits" role="timer" aria-label="Time remaining" aria-live="off" data-timer-display>25:00</div><p class="timer-status" data-timer-status role="status">A little progress feels good.</p><div class="timer-controls"><button type="button" class="button button-dark" data-timer-toggle>Start focus</button><button type="button" class="icon-button timer-reset" data-timer-reset aria-label="Reset focus timer"><?= icon('reset') ?></button></div><p class="timer-footnote">A gentle nudge to make space for reading.</p></section><?php
}

function render_error_state($message = 'We could not load the library just now.', $retryUrl = 'index.php')
{
    ?><section class="empty-state error-state"><span class="empty-icon"><?= icon('book') ?></span><h2><?= h($message) ?></h2><p>Please try again in a moment. If it continues, contact your library administrator.</p><a class="button button-primary" href="<?= h($retryUrl) ?>">Try again</a></section><?php
}
