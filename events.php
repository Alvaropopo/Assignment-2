<?php
session_start();

// Only logged-in users may see this page
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

// Database connection (same details as login.php)
try {
    $pdo = new PDO(
        'mysql:host=127.0.0.1;port=3306;dbname=phpassignment;charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $exception) {
    exit('Unable to connect to the database.');
}

// Handle button clicks (sign up, cancel, log out)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $eventId = (int) ($_POST['event_id'] ?? 0);

    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php');
        exit;
    }

    if ($action === 'signup') {
        try {
            $pdo->beginTransaction();

            // Lock the event row so two people cannot take the last place
            $statement = $pdo->prepare(
                'SELECT capacity FROM events WHERE event_id = :event_id FOR UPDATE'
            );
            $statement->execute(['event_id' => $eventId]);
            $capacity = $statement->fetchColumn();

            $statement = $pdo->prepare(
                'SELECT COUNT(*) FROM registrations WHERE event_id = :event_id'
            );
            $statement->execute(['event_id' => $eventId]);
            $booked = (int) $statement->fetchColumn();

            if ($capacity === false) {
                $pdo->rollBack();
                $_SESSION['message'] = 'That event does not exist.';
            } elseif ($booked >= (int) $capacity) {
                $pdo->rollBack();
                $_SESSION['message'] = 'Sorry, that event is full.';
            } else {
                $statement = $pdo->prepare(
                    'INSERT INTO registrations (user_id, event_id)
                     VALUES (:user_id, :event_id)'
                );
                $statement->execute(['user_id' => $userId, 'event_id' => $eventId]);
                $pdo->commit();
                $_SESSION['message'] = 'You are signed up for the event.';
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // 23000 = unique key violation (already signed up)
            $_SESSION['message'] = $exception->getCode() === '23000'
                ? 'You are already signed up for that event.'
                : 'Unable to sign up. Please try again.';
        }
    }

    if ($action === 'cancel') {
        $statement = $pdo->prepare(
            'DELETE FROM registrations
             WHERE user_id = :user_id AND event_id = :event_id'
        );
        $statement->execute(['user_id' => $userId, 'event_id' => $eventId]);
        $_SESSION['message'] = $statement->rowCount() > 0
            ? 'Your booking has been cancelled.'
            : 'No booking was found to cancel.';
    }

    // Redirect so refreshing the page does not resubmit the form
    header('Location: events.php');
    exit;
}

// One-time message from the last action
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

// Available events with places left (events with zero places are excluded)
$statement = $pdo->prepare(
    'SELECT e.event_id, e.title, e.description, e.event_date,
            e.capacity - COUNT(r.registration_id) AS places_left,
            MAX(r.user_id = :user_id) AS already_booked
     FROM events e
     LEFT JOIN registrations r ON r.event_id = e.event_id
     GROUP BY e.event_id, e.title, e.description, e.event_date, e.capacity
     HAVING places_left > 0
     ORDER BY e.event_date'
);
$statement->execute(['user_id' => $userId]);
$availableEvents = $statement->fetchAll(PDO::FETCH_ASSOC);

// Events the logged-in user is signed up for
$statement = $pdo->prepare(
    'SELECT e.event_id, e.title, e.description, e.event_date, r.registered_at
     FROM registrations r
     JOIN events e ON e.event_id = r.event_id
     WHERE r.user_id = :user_id
     ORDER BY e.event_date'
);
$statement->execute(['user_id' => $userId]);
$myEvents = $statement->fetchAll(PDO::FETCH_ASSOC);

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Registration - Events</title>
</head>
<body>
    <h1>Event Registration System</h1>

    <p>Welcome, <?php echo e($_SESSION['full_name']); ?>.</p>

    <form action="events.php" method="post">
        <input type="hidden" name="action" value="logout">
        <button type="submit">Log out</button>
    </form>

    <?php if ($message !== ''): ?>
        <p><strong><?php echo e($message); ?></strong></p>
    <?php endif; ?>

    <h2>Available Events</h2>

    <?php if (count($availableEvents) === 0): ?>
        <p>There are no events with places available.</p>
    <?php else: ?>
        <table border="1" cellpadding="5">
            <tr>
                <th>Event</th>
                <th>Description</th>
                <th>Date</th>
                <th>Places left</th>
                <th>Action</th>
            </tr>
            <?php foreach ($availableEvents as $event): ?>
                <tr>
                    <td><?php echo e($event['title']); ?></td>
                    <td><?php echo e($event['description']); ?></td>
                    <td><?php echo e(date('d M Y H:i', strtotime($event['event_date']))); ?></td>
                    <td><?php echo e($event['places_left']); ?></td>
                    <td>
                        <?php if ($event['already_booked']): ?>
                            Already signed up
                        <?php else: ?>
                            <form action="events.php" method="post">
                                <input type="hidden" name="action" value="signup">
                                <input type="hidden" name="event_id" value="<?php echo e($event['event_id']); ?>">
                                <button type="submit">Sign up</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <h2>My Bookings</h2>

    <?php if (count($myEvents) === 0): ?>
        <p>You are not signed up for any events.</p>
    <?php else: ?>
        <table border="1" cellpadding="5">
            <tr>
                <th>Event</th>
                <th>Description</th>
                <th>Date</th>
                <th>Booked on</th>
                <th>Action</th>
            </tr>
            <?php foreach ($myEvents as $event): ?>
                <tr>
                    <td><?php echo e($event['title']); ?></td>
                    <td><?php echo e($event['description']); ?></td>
                    <td><?php echo e(date('d M Y H:i', strtotime($event['event_date']))); ?></td>
                    <td><?php echo e(date('d M Y H:i', strtotime($event['registered_at']))); ?></td>
                    <td>
                        <form action="events.php" method="post">
                            <input type="hidden" name="action" value="cancel">
                            <input type="hidden" name="event_id" value="<?php echo e($event['event_id']); ?>">
                            <button type="submit">Cancel booking</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>