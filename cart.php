<?php
require __DIR__ . '/lib.php';
require_once __DIR__ . '/auth.php';
$_SESSION['token'] ??= bin2hex(random_bytes(16));
$_SESSION['cart'] ??= [];
$error = '';
$done = isset($_GET['done']);

function products_in_cart(): array {
    $items = [];
    $st = db()->prepare('SELECT * FROM products WHERE id = ?');
    foreach ($_SESSION['cart'] as $id => $qty) {
        $st->execute([$id]);
        $p = $st->fetch();
        $qty = $p ? min($qty, (int)$p['quantity']) : 0;
        if ($qty < 1) { unset($_SESSION['cart'][$id]); continue; }
        $_SESSION['cart'][$id] = $qty;
        $items[] = $p + ['qty' => $qty];
    }
    return $items;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) exit('Помилка форми');
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'add') $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
    if ($action === 'remove') unset($_SESSION['cart'][$id]);
    if ($action === 'add' || $action === 'remove') { header('Location: cart.php'); exit; }

    if ($action === 'pay') {
        $items = products_in_cart();
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if (!isset($_SESSION['user'])) $error = 'Спочатку увійдіть';
        elseif (!$items) $error = 'Кошик порожній';
        elseif ($name === '' || $address === '' || !preg_match('/^\+?[0-9 ()-]{10,18}$/', $phone)) $error = 'Перевірте ім’я, телефон і адресу';
        else {
            $db = db();
            $db->exec('CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY AUTOINCREMENT, login TEXT, name TEXT, phone TEXT, address TEXT, items TEXT, total REAL, created TEXT DEFAULT CURRENT_TIMESTAMP)');
            $db->beginTransaction();
            $total = 0;
            $list = [];
            $upd = $db->prepare('UPDATE products SET quantity = quantity - ? WHERE id = ? AND quantity >= ?');
            foreach ($items as $p) {
                $upd->execute([$p['qty'], $p['id'], $p['qty']]);
                if (!$upd->rowCount()) { $error = 'Товару вже немає в наявності'; break; }
                $total += $p['price'] * $p['qty'];
                $list[] = $p['name'] . ' x' . $p['qty'];
            }
            if ($error) $db->rollBack();
            else {
                $db->prepare('INSERT INTO orders (login, name, phone, address, items, total) VALUES (?,?,?,?,?,?)')
                   ->execute([$_SESSION['user'], $name, $phone, $address, implode('; ', $list), $total]);
                $db->commit();
                $_SESSION['cart'] = [];
                header('Location: cart.php?done=1'); exit;
            }
        }
    }
}

$items = products_in_cart();
$sum = 0;
pageStart('Кошик', 'cart.php');
?>
<p><a href="index.php">← До каталогу</a></p>
<h1>Кошик</h1>
<?php if ($done): ?><div class="alert alert-success">Демо-оплата успішна, замовлення оформлено.</div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>

<?php if (!$items): ?>
  <p>Кошик порожній.</p>
<?php else: ?>
  <table class="table">
    <?php foreach ($items as $p): $sum += $p['price'] * $p['qty']; ?>
      <tr>
        <td><?= h($p['name']) ?></td>
        <td><?= $p['qty'] ?> шт.</td>
        <td><?= money((float)($p['price'] * $p['qty'])) ?></td>
        <td>
          <form method="post">
            <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
            <input type="hidden" name="id" value="<?= $p['id'] ?>">
            <button class="btn btn-sm btn-outline-danger" name="action" value="remove">Прибрати</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  <p><b>Разом: <?= money((float)$sum) ?></b></p>

  <?php if (!isset($_SESSION['user'])): ?>
    <a class="btn btn-primary" href="account.php">Увійдіть, щоб оплатити</a>
  <?php else: ?>
    <form method="post" style="max-width:420px">
      <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
      <input class="form-control mb-2" name="name" placeholder="Ім’я" required>
      <input class="form-control mb-2" name="phone" placeholder="+380..." required>
      <input class="form-control mb-2" name="address" placeholder="Адреса доставки" required>
      <input class="form-control mb-2" value="Тестова картка 4242 4242 4242 4242" disabled>
      <button class="btn btn-success" name="action" value="pay">Оплатити (демо)</button>
    </form>
  <?php endif; ?>
<?php endif; ?>
<?php pageEnd();
