<?php
require_once 'auth.php';
$_SESSION['token'] ??= bin2hex(random_bytes(16));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) exit('Помилка форми');

    $action = $_POST['action'] ?? '';
    $login = trim($_POST['login'] ?? '');
    $pass = $_POST['password'] ?? '';
    $users = load_users();

    if ($action === 'logout') {
        session_destroy();
        header('Location: index.php'); exit;
    }
    if ($action === 'register') {
        if ($login === '' || strlen($pass) < 6) $error = 'Введіть логін і пароль від 6 символів';
        elseif (isset($users[$login])) $error = 'Такий логін вже є';
        else {
            $users[$login] = [
                'hash' => password_hash($pass, PASSWORD_DEFAULT),
                'role' => $users ? 'user' : 'admin',
            ];
            save_users($users);
        }
    }
    if (!$error) {
        if (isset($users[$login]) && password_verify($pass, $users[$login]['hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = $login;
            $_SESSION['role'] = $users[$login]['role'];
            header('Location: index.php'); exit;
        }
        $error = 'Невірний логін або пароль';
    }
}
?>
<!doctype html>
<meta charset="utf-8">
<link rel="stylesheet" href="style.css">
<p><a href="index.php">На головну</a></p>
<p><?= htmlspecialchars($error) ?></p>
<form method="post">
    <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
<?php if (isset($_SESSION['user'])): ?>
    <p>Ви: <?= htmlspecialchars($_SESSION['user']) ?></p>
    <button name="action" value="logout">Вийти</button>
<?php else: ?>
    <input name="login" placeholder="Логін">
    <input name="password" type="password" placeholder="Пароль">
    <button name="action" value="login">Увійти</button>
    <button name="action" value="register">Зареєструватися</button>
<?php endif; ?>
</form>
