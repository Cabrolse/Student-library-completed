<?php
require_once __DIR__ . '/includes/ui.php';
require_once __DIR__ . '/includes/catalogue.php';
require_login();

$filters = [
    'search' => input($_GET, 'search'),
    'search_by' => input($_GET, 'search_by', 'all'),
    'category' => input($_GET, 'category'),
    'available' => input($_GET, 'available') === '1' ? '1' : '',
    'sort' => input($_GET, 'sort', 'title'),
    'view' => input($_GET, 'view', 'grid'),
    'page' => max(1, (int) input($_GET, 'page', '1')),
];
if (!in_array($filters['search_by'], ['all', 'title', 'author'], true)) { $filters['search_by'] = 'all'; }
if (!in_array($filters['sort'], ['title', 'author', 'newest'], true)) { $filters['sort'] = 'title'; }
if (!in_array($filters['view'], ['grid', 'list'], true)) { $filters['view'] = 'grid'; }

$loadError = false;
try {
    $data = catalogue_data($filters);
    $filters['page'] = $data['page'];
} catch (Throwable $exception) {
    error_log('Student Library catalogue failed: ' . $exception->getMessage());
    $loadError = true;
    $data = ['stats' => ['reservations' => null]];
}

function catalogue_link($filters, $changes = [])
{
    return 'index.php?' . http_build_query(array_merge($filters, $changes)) . '#catalogue';
}

render_app_start('Discover', 'browse', $data['stats']['reservations']);
if ($loadError) {
    render_error_state();
    render_app_end();
    exit;
}
$stats = $data['stats'];
$hasFilters = $filters['search'] !== '' || $filters['category'] !== '' || $filters['available'] === '1';
$categoryName = '';
foreach ($data['categories'] as $cat) {
    if ((string) $cat['categoryID'] === $filters['category']) { $categoryName = $cat['categoryDepartment']; }
}
$username = $_SESSION['userName'] ?? 'there';
$displayName = explode(' ', trim($username))[0];
?>

<div class="hero-greeting"><p class="greeting-name">Hello, <?= h($displayName) ?><span>. What will you discover today?</span></p><span class="greeting-note"><?= icon('leaf') ?> A good day to get inspired</span></div>
<section class="library-hero" aria-labelledby="hero-title">
    <div class="hero-copy"><span class="eyebrow">YOUR NEXT CHAPTER</span><h1 id="hero-title">Make space for<br><em>good ideas.</em></h1><p>Find your course essentials, follow your curiosity, and make your next read a good one.</p></div>
    <?php render_stack(); ?>
</section>

<div class="stats-strip" aria-label="Library overview">
    <div class="stat"><span class="stat-icon"><?= icon('book') ?></span><div><span class="stat-number"><?= number_format($stats['total']) ?></span><span class="stat-label">Books to discover</span></div></div>
    <div class="stat"><span class="stat-icon"><?= icon('check') ?></span><div><span class="stat-number"><?= number_format($stats['available']) ?></span><span class="stat-label">Available now</span></div></div>
    <a class="stat stat-link" href="my_reservations.php"><span class="stat-icon"><?= icon('bookmark') ?></span><div><span class="stat-number"><?= number_format($stats['reservations']) ?></span><span class="stat-label">Your reservations</span></div></a>
    <div class="stat"><span class="stat-icon"><?= icon('spark') ?></span><div><span class="stat-number"><?= number_format($stats['departments']) ?></span><span class="stat-label">Subjects to explore</span></div></div>
</div>

<div class="dashboard-grid">
<section class="catalogue-column" id="catalogue" aria-labelledby="catalogue-title">
    <div class="section-heading"><div><h2 id="catalogue-title">Find your next read</h2><p>A little learning, a whole lot of possibility.</p></div><div class="view-toggle" aria-label="Catalogue layout"><a href="<?= h(catalogue_link($filters, ['view' => 'grid'])) ?>" class="<?= $filters['view'] === 'grid' ? 'is-active' : '' ?>" aria-label="Grid view" <?= $filters['view'] === 'grid' ? 'aria-current="true"' : '' ?>><?= icon('grid') ?></a><a href="<?= h(catalogue_link($filters, ['view' => 'list'])) ?>" class="<?= $filters['view'] === 'list' ? 'is-active' : '' ?>" aria-label="List view" <?= $filters['view'] === 'list' ? 'aria-current="true"' : '' ?>><?= icon('list') ?></a></div></div>
    <form action="index.php#catalogue" method="get" class="search-form" role="search">
        <input type="hidden" name="view" value="<?= h($filters['view']) ?>">
        <div class="search-row"><div class="search-box"><?= icon('search') ?><label class="sr-only" for="search">Search the library</label><input class="input" type="search" id="search" name="search" placeholder="Search a title, author or ISBN…" value="<?= h($filters['search']) ?>" autocomplete="off"></div><button class="button button-primary" type="submit">Search</button></div>
        <div class="filter-row">
            <label class="select-field"><span class="sr-only">Search in</span><select name="search_by" aria-label="Search in"><option value="all" <?= $filters['search_by'] === 'all' ? 'selected' : '' ?>>Title, author &amp; ISBN</option><option value="title" <?= $filters['search_by'] === 'title' ? 'selected' : '' ?>>Book title</option><option value="author" <?= $filters['search_by'] === 'author' ? 'selected' : '' ?>>Author</option></select></label>
            <label class="select-field"><span class="sr-only">Subject</span><select name="category" aria-label="Subject"><option value="">All subjects</option><?php foreach ($data['categories'] as $cat): ?><option value="<?= h($cat['categoryID']) ?>" <?= (string) $cat['categoryID'] === $filters['category'] ? 'selected' : '' ?>><?= h($cat['categoryDepartment']) ?></option><?php endforeach; ?></select></label>
            <label class="select-field"><span class="sr-only">Sort books</span><select name="sort" aria-label="Sort books"><option value="title" <?= $filters['sort'] === 'title' ? 'selected' : '' ?>>Title: A–Z</option><option value="author" <?= $filters['sort'] === 'author' ? 'selected' : '' ?>>Author: A–Z</option><option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Publication: newest</option></select></label>
            <label class="availability-check"><input type="checkbox" name="available" value="1" <?= $filters['available'] === '1' ? 'checked' : '' ?>> Available only</label>
        </div>
        <?php if ($hasFilters): ?><div class="filter-active"><?php if ($filters['search'] !== ''): ?><span class="filter-chip">“<?= h($filters['search']) ?>”</span><?php endif; ?><?php if ($filters['category'] !== ''): ?><span class="filter-chip"><?= h($categoryName ?: 'Selected subject') ?></span><?php endif; ?><?php if ($filters['available'] === '1'): ?><span class="filter-chip">Available now</span><?php endif; ?><a class="text-link" href="index.php#catalogue">Clear filters</a></div><?php endif; ?>
    </form>

    <div class="catalogue-results"><span><strong><?= number_format($data['total']) ?></strong> <?= $data['total'] === 1 ? 'book' : 'books' ?> <?= $hasFilters ? 'found' : 'in your library' ?></span><span>Something good is waiting.</span></div>
    <?php if (!$data['books']): ?>
        <div class="empty-state"><span class="empty-icon"><?= icon('search') ?></span><h2>No books found, yet.</h2><p>Try a different title or author, or clear a filter to explore a little more.</p><a class="button button-primary" href="index.php#catalogue">Explore all books</a></div>
    <?php else: ?>
    <div class="books-grid <?= $filters['view'] === 'list' ? 'is-list' : '' ?>">
        <?php foreach ($data['books'] as $book):
            $isMine = $book['isMine'];
            $isAvailable = $book['available'] === 'Y' && !$book['isReserved'];
        ?>
        <article class="book-card" data-isbn="<?= h($book['isbn']) ?>">
            <?php render_book_cover($book); ?>
            <div class="book-body"><span class="book-category"><?= h($book['categoryName'] ?? 'General reading') ?></span><h3 class="book-title" title="<?= h($book['bookTitle']) ?>"><?= h($book['bookTitle']) ?></h3><p class="book-author" title="<?= h($book['author']) ?>"><?= h($book['author']) ?></p>
                <span class="book-status <?= $isMine ? 'status-mine' : (!$isAvailable ? 'status-reserved' : '') ?>"><span class="status-dot" aria-hidden="true"></span><?= $isMine ? 'On your reading shelf' : ($isAvailable ? 'Available to reserve' : ($book['isReserved'] ? 'Currently reserved' : 'Currently unavailable')) ?></span>
                <details class="book-details"><summary>Book details</summary><dl><dt>Title</dt><dd><?= h($book['bookTitle']) ?></dd><dt>ISBN</dt><dd><?= h($book['isbn']) ?></dd><dt>Edition</dt><dd><?= h($book['edition'] ?: 'Not listed') ?></dd><dt>Year</dt><dd><?= h($book['year'] ?: 'Not listed') ?></dd></dl></details>
                <div class="book-action">
                    <?php if ($isMine): ?><a href="my_reservations.php" class="button button-outline"><?= icon('bookmark') ?> Your reservation</a>
                    <?php elseif ($isAvailable): ?><form action="reserve.php" method="post"><?php csrf_field(); ?><input type="hidden" name="isbn" value="<?= h($book['isbn']) ?>"><input type="hidden" name="return_query" value="<?= h(http_build_query($filters)) ?>"><button class="button button-outline" type="submit" aria-label="Reserve <?= h($book['bookTitle']) ?>"><?= icon('bookmark') ?> Reserve book</button></form>
                    <?php else: ?><button class="button button-muted" type="button" disabled>Not available</button><?php endif; ?>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php if ($data['total_pages'] > 1): ?>
    <nav class="pagination" aria-label="Catalogue pages">
        <?php if ($data['page'] > 1): ?><a class="button button-outline" href="<?= h(catalogue_link($filters, ['page' => $data['page'] - 1])) ?>"><?= icon('chevron-left') ?> Previous</a><?php else: ?><span class="button button-muted" aria-disabled="true"><?= icon('chevron-left') ?> Previous</span><?php endif; ?>
        <div class="page-links"><?php for ($p = max(1, $data['page'] - 1); $p <= min($data['total_pages'], $data['page'] + 1); $p++): ?><a class="page-link <?= $p === $data['page'] ? 'is-active' : '' ?>" href="<?= h(catalogue_link($filters, ['page' => $p])) ?>" aria-label="Page <?= $p ?>" <?= $p === $data['page'] ? 'aria-current="page"' : '' ?>><?= $p ?></a><?php endfor; ?></div>
        <?php if ($data['page'] < $data['total_pages']): ?><a class="button button-outline" href="<?= h(catalogue_link($filters, ['page' => $data['page'] + 1])) ?>">Next <?= icon('chevron-right') ?></a><?php else: ?><span class="button button-muted" aria-disabled="true">Next <?= icon('chevron-right') ?></span><?php endif; ?>
    </nav>
    <?php endif; ?>
    <p class="page-summary">Showing <?= ($data['page'] - 1) * $data['per_page'] + 1 ?>–<?= min($data['page'] * $data['per_page'], $data['total']) ?> of <?= number_format($data['total']) ?> books</p>
    <?php endif; ?>
</section>

<aside class="reading-rail" aria-label="Your reading space">
    <section class="rail-card"><div class="rail-heading"><h2><?= icon('bookmark') ?> Your reading shelf</h2><span class="rail-number"><?= $stats['reservations'] ?></span></div><p class="rail-subtitle">Good reads, already set aside.</p>
        <?php if (!$data['my_books']): ?><p class="rail-empty">Your next read belongs here. Reserve a book to start your shelf.</p><?php endif; ?>
        <?php foreach ($data['my_books'] as $book): ?><a class="mini-book" href="my_reservations.php"><?php render_book_cover($book, true); ?><div class="mini-book-info"><h3><?= h($book['bookTitle']) ?></h3><p><?= h($book['author']) ?></p><span class="mini-book-date">Reserved <?= h(display_date($book['reservedDate'])) ?></span></div></a><?php endforeach; ?>
        <a class="rail-bottom-link" href="my_reservations.php">View my reservations</a>
    </section>
    <?php render_timer(); ?>
    <div class="little-note"><span class="note-flower" aria-hidden="true"><?= icon('spark') ?></span><p>Small steps.<br>Brighter chapters.</p><small>A NOTE TO YOURSELF</small></div>
</aside>
</div>
<?php render_app_end(); ?>
