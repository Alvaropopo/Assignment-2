<?php
session_start();

$error = '';

if (isset($_SESSION['user_id'])) {
    header('Location: events.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both a username and password.';
    } else {
        try {
            $pdo = new PDO(
    'mysql:host=127.0.0.1;port=3306;dbname=phpassignment;charset=utf8mb4',
    'root',
    '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
                

            $statement = $pdo->prepare(
                'SELECT user_id, username, password_hash, full_name
                 FROM users
                 WHERE username = :username'
            );
            $statement->execute(['username' => $username]);
            $user = $statement->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];

                header('Location: events.php');
                exit;
            }

            $error = 'Invalid username or password.';
        } catch (PDOException $exception) {
            // TEMPORARY: shows the real cause. Change back to the generic message later.
            $error = 'DEBUG: ' . $exception->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Registration - Login</title>
</head>
<body>
    <h1>Event Registration System</h1>

    <?php if ($error !== ''): ?>
        <p><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <h2>Login</h2>
    <form action="login.php" method="post">
        <p>
            <label for="username">Username:</label><br>
            <input type="text" id="username" name="username"
                   value="<?php echo htmlspecialchars($username ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                   required>
        </p>

        <p>
            <label for="password">Password:</label><br>
            <input type="password" id="password" name="password" required>
        </p>

        <p>
            <button type="submit">Log in</button>
        </p>
    </form>
</body>
</html>