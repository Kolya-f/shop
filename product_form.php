<?php
require_once __DIR__ . '/auth.php';
require_admin();

require __DIR__ . '/lib.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$product = ['name' => '', 'description' => '', 'price' => '', 'quantity' => 0, 'color' => '',
            'category_id' => (int)($_GET['cat'] ?? 0)];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) { flash('Товар не знайдено', 'danger'); redirect('index.php'); }
    $product = $found;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $product = [
        'name'        => trim($_POST['name'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'price'       => str_replace(',', '.', trim($_POST['price'] ?? '')),
        'quantity'    => (int)($_POST['quantity'] ?? 0),
        'color'       => trim($_POST['color'] ?? ''),
        'category_id' => (int)($_POST['category_id'] ?? 0),
    ];
    if ($product['name'] === '') $errors[] = 'Вкажіть назву товару.';
    if (!is_numeric($product['price']) || $product['price'] < 0) $errors[] = 'Ціна має бути числом від 0.';
    if ($product['quantity'] < 0) $errors[] = 'Кількість не може бути від\'ємною.';
    if (!isset(categories()[$product['category_id']])) $errors[] = 'Оберіть категорію.';

    if (!$errors) {
        $vals = [$product['name'], $product['description'], (float)$product['price'],
                 $product['quantity'], $product['color'], $product['category_id']];
        if ($id) {
            db()->prepare('UPDATE products SET name=?, description=?, price=?, quantity=?, color=?, category_id=? WHERE id=?')
                ->execute([...$vals, $id]);
            flash('Зміни збережено');
        } else {
            db()->prepare('INSERT INTO products (name, description, price, quantity, color, category_id) VALUES (?,?,?,?,?,?)')
                ->execute($vals);
            flash('Товар додано');
        }
        redirect('index.php?cat=' . $product['category_id']);
    }
}

$icons = [];
foreach (categories() as $cid => $_) $icons[$cid] = categoryIcon($cid);

pageStart($id ? 'Редагування товару' : 'Новий товар', $id ? '' : 'product_form.php');
?>
<div class="row g-4 justify-content-center">
  <div class="col-lg-7">
    <h1 class="page-title mb-3"><?= $id ? 'Редагування товару' : 'Новий товар' ?></h1>
    <?php foreach ($errors as $e): ?><div class="alert alert-danger py-2"><?= h($e) ?></div><?php endforeach; ?>
    <form method="post" class="panel" id="pform">
      <?= csrfField() ?>
      <input type="hidden" name="id" value="<?= $id ?>">
      <div class="mb-3">
        <label class="form-label" for="name">Назва</label>
        <input class="form-control" id="name" name="name" value="<?= h($product['name']) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label" for="category_id">Категорія</label>
        <select class="form-select" id="category_id" name="category_id" required>
          <option value="">— Оберіть —</option>
          <?= categoryOptions((int)$product['category_id'] ?: null) ?>
        </select>
        <div class="form-text">Немає потрібної? <a href="categories.php">Створіть категорію.</a></div>
      </div>
      <div class="row">
        <div class="col-md-4 mb-3">
          <label class="form-label" for="price">Ціна, ₴</label>
          <input class="form-control" id="price" name="price" inputmode="decimal" value="<?= h($product['price']) ?>" required>
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label" for="quantity">Кількість</label>
          <input class="form-control" id="quantity" name="quantity" type="number" min="0" value="<?= (int)$product['quantity'] ?>">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label" for="color">Колір</label>
          <input class="form-control" id="color" name="color" value="<?= h($product['color']) ?>" placeholder="Наприклад, Синій">
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="description">Опис</label>
        <textarea class="form-control" id="description" name="description" rows="3"><?= h($product['description']) ?></textarea>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= $id ? 'Зберегти зміни' : 'Додати товар' ?></button>
        <a class="btn btn-outline-secondary" href="index.php">Скасувати</a>
      </div>
    </form>
  </div>

  <div class="col-lg-4 d-none d-lg-block">
    <h2 class="side-title px-0">Так товар виглядатиме в каталозі</h2>
    <article class="pcard">
      <div class="thumb" id="pvThumb"><i class="bi" id="pvIcon"></i></div>
      <div class="pbody">
        <span class="pcat" id="pvCat">Категорія</span>
        <h3 class="pname" id="pvName">Назва товару</h3>
        <p class="pdesc" id="pvDesc"></p>
        <div class="pfoot"><span class="price" id="pvPrice">0 ₴</span></div>
      </div>
    </article>
  </div>
</div>
<script>
(function () {
  var colors = <?= json_encode(COLOR_MAP, JSON_UNESCAPED_UNICODE) ?>;
  var icons = <?= json_encode($icons) ?>;
  var $ = function (id) { return document.getElementById(id); };
  function hexFor(name) {
    name = name.toLowerCase();
    for (var k in colors) if (name.indexOf(k) !== -1) return colors[k];
    return '#c9d3d1';
  }
  function light(hex) {
    var n = parseInt(hex.slice(1), 16);
    return (0.299 * (n >> 16) + 0.587 * ((n >> 8) & 255) + 0.114 * (n & 255)) > 150;
  }
  function update() {
    var hex = hexFor($('color').value), sel = $('category_id');
    $('pvThumb').style.background = hex;
    $('pvThumb').style.color = light(hex) ? '#14232b' : '#fff';
    $('pvIcon').className = 'bi ' + (icons[sel.value] || 'bi-box-seam');
    $('pvCat').textContent = sel.value ? sel.options[sel.selectedIndex].text.replace(/[\u00a0↳]/g, '').trim() : 'Категорія';
    $('pvName').textContent = $('name').value || 'Назва товару';
    $('pvDesc').textContent = $('description').value;
    var p = parseFloat($('price').value.replace(',', '.'));
    $('pvPrice').textContent = (isNaN(p) ? 0 : Math.round(p)).toLocaleString('uk-UA') + ' ₴';
  }
  ['name', 'description', 'price', 'color', 'category_id'].forEach(function (i) {
    $(i).addEventListener('input', update);
    $(i).addEventListener('change', update);
  });
  update();
})();
</script>
<?php pageEnd();
