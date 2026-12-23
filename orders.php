<?php
require __DIR__ . '/lib.php';
require_once __DIR__ . '/auth.php';
require_admin();

$db = db();
$db->exec('CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY AUTOINCREMENT, login TEXT, name TEXT, phone TEXT, address TEXT, items TEXT, total REAL, created TEXT DEFAULT CURRENT_TIMESTAMP)');
$orders = $db->query('SELECT * FROM orders ORDER BY id DESC')->fetchAll();

pageStart('Замовлення', 'orders.php');
?>
<p><a href="index.php">← До каталогу</a></p>
<h1>Замовлення</h1>
<?php if (!$orders): ?><p>Замовлень ще немає.</p><?php endif; ?>
<?php foreach ($orders as $o): ?>
  <div class="card mb-2"><div class="card-body">
    <b>№<?= $o['id'] ?></b>, <?= h($o['created']) ?> (UTC), <?= h($o['login']) ?><br>
    <?= h($o['name']) ?>, <?= h($o['phone']) ?>, <?= h($o['address']) ?><br>
    <?= h($o['items']) ?><br>
    <b><?= money((float)$o['total']) ?></b>
  </div></div>
<?php endforeach; ?>
<?php pageEnd();
