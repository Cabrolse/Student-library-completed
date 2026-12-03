<?php
require_once __DIR__ . '/includes/app.php';
require_login();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect('my_reservations.php');
}
if (!csrf_valid()) {
    set_flash('Your form has expired. Please try cancelling the reservation again.', 'error');
    redirect('my_reservations.php');
}

$isbn = input($_POST, 'isbn');
$email = $_SESSION['email'];
if ($isbn === '' || strlen($isbn) > 255) {
    set_flash('Choose a reservation to cancel.', 'error');
    redirect('my_reservations.php');
}

$conn = null;
$transactionOpen = false;
try {
    $conn = db();
    $conn->begin_transaction();
    $transactionOpen = true;

    // Use the same lock order as reserving: book first, then its reservations.
    $stmt = $conn->prepare('SELECT isbn FROM books WHERE isbn = ? FOR UPDATE');
    $stmt->bind_param('s', $isbn);
    $stmt->execute();
    $bookExists = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (!$bookExists) {
        $conn->rollback();
        $transactionOpen = false;
        set_flash('That reservation is no longer available.', 'info');
        redirect('my_reservations.php');
    }

    // A user can close only their own active reservation.
    $stmt = $conn->prepare('UPDATE reservations SET returnedDate = NOW() WHERE isbn = ? AND userEmail = ? AND returnedDate IS NULL');
    $stmt->bind_param('ss', $isbn, $email);
    $stmt->execute();
    $cancelled = $stmt->affected_rows > 0;
    $stmt->close();

    if (!$cancelled) {
        $conn->rollback();
        $transactionOpen = false;
        set_flash('This reservation has already been cancelled or does not belong to your account.', 'info');
        redirect('my_reservations.php');
    }

    // Preserve unavailable status if old data contains another open reservation.
    $stmt = $conn->prepare('SELECT isbn FROM reservations WHERE isbn = ? AND returnedDate IS NULL LIMIT 1 FOR UPDATE');
    $stmt->bind_param('s', $isbn);
    $stmt->execute();
    $availability = $stmt->get_result()->num_rows > 0 ? 'N' : 'Y';
    $stmt->close();

    $stmt = $conn->prepare('UPDATE books SET available = ? WHERE isbn = ?');
    $stmt->bind_param('ss', $availability, $isbn);
    $stmt->execute();
    $stmt->close();
    $conn->commit();
    $transactionOpen = false;
    set_flash('Reservation cancelled. Your reading list is up to date.');
} catch (Throwable $error) {
    if ($transactionOpen && $conn instanceof mysqli) {
        try {
            $conn->rollback();
        } catch (Throwable $rollbackError) {
            error_log('Student Library cancellation rollback: ' . $rollbackError->getMessage());
        }
    }
    error_log('Student Library cancellation: ' . $error->getMessage());
    set_flash('We could not cancel this reservation right now. Please try again.', 'error');
}

redirect('my_reservations.php');
