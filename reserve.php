<?php
require_once __DIR__ . '/includes/app.php';
require_login();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect('index.php');
}

$returnUrl = catalogue_return_url();
if (!csrf_valid()) {
    set_flash('Your form has expired. Please try reserving the book again.', 'error');
    redirect($returnUrl);
}

$isbn = input($_POST, 'isbn');
$email = $_SESSION['email'];
if ($isbn === '' || strlen($isbn) > 255) {
    set_flash('Choose a book from the catalogue to reserve it.', 'error');
    redirect($returnUrl);
}

$conn = null;
$transactionOpen = false;
try {
    $conn = db();
    $conn->begin_transaction();
    $transactionOpen = true;

    // This conditional update locks the book row. Only one request can claim it.
    $stmt = $conn->prepare("UPDATE books SET available = 'N' WHERE isbn = ? AND available = 'Y'");
    $stmt->bind_param('s', $isbn);
    $stmt->execute();
    $claimed = $stmt->affected_rows === 1;
    $stmt->close();

    if (!$claimed) {
        $conn->rollback();
        $transactionOpen = false;
        set_flash('This book is no longer available. Try another title or check back later.', 'info');
        redirect($returnUrl);
    }

    // Guard against an old availability flag that disagrees with active reservations.
    $stmt = $conn->prepare('SELECT isbn FROM reservations WHERE isbn = ? AND returnedDate IS NULL LIMIT 1 FOR UPDATE');
    $stmt->bind_param('s', $isbn);
    $stmt->execute();
    $alreadyReserved = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if ($alreadyReserved) {
        $conn->rollback();
        $transactionOpen = false;
        set_flash('This book already has an active reservation. Please choose another title.', 'info');
        redirect($returnUrl);
    }

    $stmt = $conn->prepare('INSERT INTO reservations (isbn, userEmail, reservedDate) VALUES (?, ?, NOW())');
    $stmt->bind_param('ss', $isbn, $email);
    $stmt->execute();
    $stmt->close();
    $conn->commit();
    $transactionOpen = false;
    set_flash('Book reserved. You can find it in My reservations.');
} catch (Throwable $error) {
    if ($transactionOpen && $conn instanceof mysqli) {
        try {
            $conn->rollback();
        } catch (Throwable $rollbackError) {
            error_log('Student Library reservation rollback: ' . $rollbackError->getMessage());
        }
    }
    error_log('Student Library reservation: ' . $error->getMessage());
    set_flash('We could not reserve this book right now. Please try again.', 'error');
}

redirect($returnUrl);
