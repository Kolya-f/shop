<?php
require_once __DIR__ . '/auth.php';
require_admin();

require __DIR__ . '/lib.php';
checkCsrf();
db()->prepare('DELETE FROM products WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
flash('Товар видалено');
redirect($_SERVER['HTTP_REFERER'] ?? 'index.php');
