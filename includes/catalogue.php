<?php
require_once __DIR__ . '/app.php';

// Every value supplied by a visitor is bound as a parameter. SQL fragments below
// come only from the fixed lists in this file.
function library_rows(string $sql, string $types = '', array $parameters = []): array
{
    $stmt = db()->prepare($sql);
    try {
        if ($types !== '') {
            $stmt->bind_param($types, ...$parameters);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } finally {
        $stmt->close();
    }
}

function library_count(string $sql, string $types = '', array $parameters = []): int
{
    $rows = library_rows($sql, $types, $parameters);
    return (int) ($rows[0]['total'] ?? 0);
}

function catalogue_data(array $filters): array
{
    $email = (string) ($_SESSION['email'] ?? '');
    $search = input($filters, 'search');
    $searchBy = input($filters, 'search_by', 'all');
    $category = input($filters, 'category');
    $available = input($filters, 'available');
    $sort = input($filters, 'sort', 'title');

    $availabilitySql = "b.available = 'Y' AND NOT EXISTS (
        SELECT 1 FROM reservations ra WHERE ra.isbn = b.isbn AND ra.returnedDate IS NULL
    )";

    $where = [];
    $types = '';
    $parameters = [];
    if ($search !== '') {
        $needle = '%' . $search . '%';
        if ($searchBy === 'title' || $searchBy === 'author') {
            $column = $searchBy === 'author' ? 'b.author' : 'b.bookTitle';
            $where[] = $column . ' LIKE ?';
            $types .= 's';
            $parameters[] = $needle;
        } else {
            $where[] = '(b.bookTitle LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)';
            $types .= 'sss';
            array_push($parameters, $needle, $needle, $needle);
        }
    }
    if ($category !== '') {
        $where[] = 'b.categoryID = ?';
        $types .= 's';
        $parameters[] = $category;
    }
    if ($available === '1') {
        $where[] = '(' . $availabilitySql . ')';
    }
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $categories = library_rows('SELECT categoryID, categoryDepartment FROM category ORDER BY categoryDepartment');
    foreach ($categories as &$department) {
        $department['categoryID'] = (string) $department['categoryID'];
    }
    unset($department);

    $total = library_count('SELECT COUNT(*) AS total FROM books b' . $whereSql, $types, $parameters);
    $perPage = 5;
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($totalPages, max(1, (int) input($filters, 'page', '1')));
    $offset = ($page - 1) * $perPage;

    $sortOptions = [
        'title' => 'b.bookTitle ASC, b.isbn ASC',
        'author' => 'b.author ASC, b.bookTitle ASC, b.isbn ASC',
        'newest' => 'CAST(b.year AS UNSIGNED) DESC, b.bookTitle ASC, b.isbn ASC',
    ];
    $orderBy = $sortOptions[$sort] ?? $sortOptions['title'];

    $books = library_rows(
        'SELECT b.isbn, b.bookTitle, b.author, b.edition, b.year, b.available,
            c.categoryDepartment AS categoryName,
            EXISTS (SELECT 1 FROM reservations rr WHERE rr.isbn = b.isbn AND rr.returnedDate IS NULL) AS isReserved,
            EXISTS (SELECT 1 FROM reservations rm WHERE rm.isbn = b.isbn AND rm.userEmail = ? AND rm.returnedDate IS NULL) AS isMine
         FROM books b
         LEFT JOIN category c ON c.categoryID = b.categoryID'
        . $whereSql . ' ORDER BY ' . $orderBy . ' LIMIT ? OFFSET ?',
        's' . $types . 'ii',
        array_merge([$email], $parameters, [$perPage, $offset])
    );
    foreach ($books as &$book) {
        $book['isReserved'] = (bool) $book['isReserved'];
        $book['isMine'] = (bool) $book['isMine'];
    }
    unset($book);

    $allCount = library_count('SELECT COUNT(*) AS total FROM books');
    $availableCount = library_count('SELECT COUNT(*) AS total FROM books b WHERE ' . $availabilitySql);
    $myCount = library_count(
        'SELECT COUNT(*) AS total FROM reservations WHERE userEmail = ? AND returnedDate IS NULL',
        's',
        [$email]
    );
    $myBooks = library_rows(
        'SELECT b.isbn, b.bookTitle, b.author, r.reservedDate
         FROM reservations r
         JOIN books b ON b.isbn = r.isbn
         WHERE r.userEmail = ? AND r.returnedDate IS NULL
         ORDER BY r.reservedDate DESC, b.bookTitle ASC LIMIT 2',
        's',
        [$email]
    );

    return [
        'books' => $books,
        'categories' => $categories,
        'total' => $total,
        'page' => $page,
        'total_pages' => $totalPages,
        'per_page' => $perPage,
        'stats' => [
            'total' => $allCount,
            'available' => $availableCount,
            'reservations' => $myCount,
            'departments' => count($categories),
        ],
        'my_books' => $myBooks,
    ];
}

function reservation_data(): array
{
    $email = (string) ($_SESSION['email'] ?? '');
    $bookFields = 'b.isbn, b.bookTitle, b.author, b.edition, b.year, b.available,
        c.categoryDepartment AS categoryName, r.reservedDate';

    $activeBooks = library_rows(
        'SELECT ' . $bookFields . '
         FROM reservations r
         JOIN books b ON b.isbn = r.isbn
         LEFT JOIN category c ON c.categoryID = b.categoryID
         WHERE r.userEmail = ? AND r.returnedDate IS NULL
         ORDER BY r.reservedDate DESC, b.bookTitle ASC',
        's',
        [$email]
    );
    $pastBooks = library_rows(
        'SELECT ' . $bookFields . ', r.returnedDate
         FROM reservations r
         JOIN books b ON b.isbn = r.isbn
         LEFT JOIN category c ON c.categoryID = b.categoryID
         WHERE r.userEmail = ? AND r.returnedDate IS NOT NULL
         ORDER BY r.returnedDate DESC, b.bookTitle ASC LIMIT 20',
        's',
        [$email]
    );
    $pastCount = library_count(
        'SELECT COUNT(*) AS total FROM reservations WHERE userEmail = ? AND returnedDate IS NOT NULL',
        's',
        [$email]
    );

    return [
        'active_books' => $activeBooks,
        'past_books' => $pastBooks,
        'active_count' => count($activeBooks),
        'past_count' => $pastCount,
    ];
}
