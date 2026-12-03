<?php
require_once __DIR__ . '/includes/ui.php';
require_once __DIR__ . '/includes/catalogue.php';
require_login();
$tab = input($_GET, 'tab') === 'history' ? 'history' : 'active';
$loadError = false;
try { $data = reservation_data(); }
catch (Throwable $exception) {
    error_log('Student Library reservations failed: ' . $exception->getMessage());
    $loadError = true;
    $data = ['active_count' => null];
}
render_app_start('My reservations', 'reservations', $data['active_count']);
if ($loadError) { render_error_state('We could not load your reservations just now.', 'my_reservations.php'); render_app_end(); exit; }
$books = $tab === 'history' ? $data['past_books'] : $data['active_books'];
?>
<div class="page-heading"><div><span class="eyebrow">YOUR READING SPACE</span><h1>A shelf of possibilities.</h1><p>Your reserved reads, all in one thoughtful little space.</p></div><a class="button button-outline" href="index.php#catalogue"><?= icon('book') ?> Browse books</a></div>
<div class="dashboard-grid"><section aria-labelledby="reservations-heading">
    <h2 class="sr-only" id="reservations-heading">My reservations</h2>
    <div class="reservation-summary"><?= icon('bookmark') ?><div><strong><?= $data['active_count'] ?> <?= $data['active_count'] === 1 ? 'book is' : 'books are' ?> on your reading shelf</strong><p>Make a little time for your next chapter.</p></div></div>
    <nav class="reservation-tabs" aria-label="Reservation status"><a href="my_reservations.php" class="reservation-tab <?= $tab === 'active' ? 'is-active' : '' ?>" <?= $tab === 'active' ? 'aria-current="page"' : '' ?>>Active reservations<span><?= $data['active_count'] ?></span></a><a href="my_reservations.php?tab=history" class="reservation-tab <?= $tab === 'history' ? 'is-active' : '' ?>" <?= $tab === 'history' ? 'aria-current="page"' : '' ?>>History<span><?= $data['past_count'] ?></span></a></nav>
    <?php if ($tab === 'history' && $data['past_count'] > 20): ?><p class="history-note">Showing your 20 most recent closed reservations.</p><?php endif; ?>
    <?php if (!$books): ?><div class="empty-state"><span class="empty-icon"><?= icon('book') ?></span><h2><?= $tab === 'active' ? 'Your next chapter is waiting.' : 'A fresh start.' ?></h2><p><?= $tab === 'active' ? 'Find a book that sparks your curiosity. Your reserved books will appear right here.' : 'When a reservation is closed, you will find its record here.' ?></p><a class="button button-primary" href="index.php#catalogue">Discover a good read</a></div><?php endif; ?>
    <?php foreach ($books as $book): ?>
    <article class="reservation-card" data-isbn="<?= h($book['isbn']) ?>"><?php render_book_cover($book, true); ?><div class="reservation-info"><span class="book-category"><?= h($book['categoryName'] ?? 'General reading') ?></span><h2><?= h($book['bookTitle']) ?></h2><p class="book-author"><?= h($book['author']) ?></p><div class="reservation-meta"><span><?= icon('clock') ?> Reserved <?= h(display_date($book['reservedDate'])) ?></span><span>ISBN <?= h($book['isbn']) ?></span><?php if ($tab === 'history'): ?><span>Closed <?= h(display_date($book['returnedDate'])) ?></span><?php endif; ?></div></div><div class="reservation-controls">
        <?php if ($tab === 'active'): ?><span class="book-status status-mine"><span class="status-dot" aria-hidden="true"></span>Reserved for you</span><form action="unreserve.php" method="post" data-confirm-cancel="<?= h($book['bookTitle']) ?>"><?php csrf_field(); ?><input type="hidden" name="isbn" value="<?= h($book['isbn']) ?>"><button class="button button-cancel" type="submit" aria-label="Cancel reservation for <?= h($book['bookTitle']) ?>">Cancel reservation</button></form><?php else: ?><span class="book-status status-reserved">Reservation closed</span><?php endif; ?>
    </div></article>
    <?php endforeach; ?>
</section><aside class="reading-rail" aria-label="Reading tools"><?php render_timer(); ?><section class="reservation-tip"><?= icon('leaf') ?><h2>Make room<br>for someone else.</h2><p>Changed your reading plans? Cancel a reservation to make the book available to another curious mind.</p></section></aside></div>
<dialog class="confirm-dialog" id="cancel-dialog" aria-labelledby="cancel-title"><h2 id="cancel-title">Let this book go?</h2><p id="cancel-description">Cancel your reservation and make this book available to another reader.</p><div class="dialog-actions"><button class="button button-outline" type="button" data-cancel-close>Keep my book</button><button class="button button-primary" type="button" data-cancel-confirm>Cancel reservation</button></div></dialog>
<?php render_app_end(); ?>
