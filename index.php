<?php
require __DIR__ . '/lib.php';
require_once __DIR__ . '/auth.php';

$catId = isset($_GET['cat']) && $_GET['cat'] !== '' ? (int)$_GET['cat'] : null;
$q = trim($_GET['q'] ?? '');
$sort = $_GET['sort'] ?? 'new';

$orders = [
    'new'        => 'p.id DESC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name'       => 'p.name COLLATE NOCASE ASC',
];
$orderBy = $orders[$sort] ?? $orders['new'];

$tree = categoryTree();
$node = $catId ? findNode($tree, $catId) : null;
if ($catId && !$node) { $catId = null; }

$where = [];
$params = [];
if ($catId) {
    $ids = descendantIds($catId);
    $where[] = 'p.category_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
    $params = $ids;
}
if ($q !== '') {
    $where[] = '(lcase(p.name) LIKE ? OR lcase(p.description) LIKE ?)';
    $params[] = '%' . lower_uk($q) . '%';
    $params[] = '%' . lower_uk($q) . '%';
}
$sql = 'SELECT p.* FROM products p' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY ' . $orderBy;
$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$chain = $catId ? categoryChain($catId) : [];
$open = array_map(fn($c) => (int)$c['id'], $chain);
$total = array_sum(array_column($tree, 'count'));

pageStart('Каталог', 'index.php');
?>
<div class="text-end mb-2">
  <?php if (is_admin()): ?><a class="me-3" href="orders.php">Замовлення</a><?php endif; ?>
  <a class="me-3" href="cart.php">Кошик (<?= array_sum($_SESSION['cart'] ?? []) ?>)</a>
  <a href="account.php"><?= isset($_SESSION['user']) ? h($_SESSION['user']) . ' (вийти)' : 'Увійти' ?></a>
</div>
<div class="row g-4">
  <aside class="col-lg-3">
    <button class="btn btn-outline-secondary w-100 d-lg-none mb-2" data-bs-toggle="collapse" data-bs-target="#catPanel">
      <i class="bi bi-diagram-3"></i> Категорії
    </button>
    <div class="collapse d-lg-block" id="catPanel">
      <div class="side">
        <div class="side-title">Категорії</div>
        <div class="side-all<?= $catId ? '' : ' current' ?>">
          <i class="bi bi-grid-3x3-gap chev"></i>
          <a href="index.php">Усі товари</a><span class="cnt"><?= $total ?></span>
        </div>
        <?php sidebarTree($tree, $catId, $open); ?>
      </div>
    </div>
  </aside>

  <section class="col-lg-9">
    <nav class="crumbs" aria-label="Шлях">
      <a href="index.php">Каталог</a>
      <?php foreach ($chain as $c): ?>
        <i class="bi bi-chevron-right"></i>
        <?php if ((int)$c['id'] === $catId): ?><span><?= h($c['name']) ?></span>
        <?php else: ?><a href="index.php?cat=<?= $c['id'] ?>"><?= h($c['name']) ?></a><?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <h1 class="page-title"><?= $node ? h($node['name']) : 'Усі товари' ?>
      <span class="text-muted fs-6 fw-normal ms-1"><?= count($products) ?></span></h1>

    <?php if ($node && $node['children']): ?>
      <div class="chips">
        <?php foreach ($node['children'] as $ch): ?>
          <a class="chip" href="index.php?cat=<?= $ch['id'] ?>"><?= h($ch['name']) ?> <small><?= $ch['count'] ?></small></a>
        <?php endforeach; ?>
      </div>
    <?php else: ?><div class="mb-3"></div><?php endif; ?>

    <form class="toolbar" method="get">
      <?php if ($catId): ?><input type="hidden" name="cat" value="<?= $catId ?>"><?php endif; ?>
      <div class="search">
        <i class="bi bi-search"></i>
        <input class="form-control" type="search" name="q" value="<?= h($q) ?>" placeholder="Пошук за назвою чи описом" aria-label="Пошук">
      </div>
      <select class="form-select w-auto" name="sort" onchange="this.form.submit()" aria-label="Сортування">
        <option value="new"<?= $sort === 'new' ? ' selected' : '' ?>>Спочатку нові</option>
        <option value="price_asc"<?= $sort === 'price_asc' ? ' selected' : '' ?>>Спочатку дешевші</option>
        <option value="price_desc"<?= $sort === 'price_desc' ? ' selected' : '' ?>>Спочатку дорожчі</option>
        <option value="name"<?= $sort === 'name' ? ' selected' : '' ?>>За назвою</option>
      </select>
      <button class="btn btn-outline-secondary">Знайти</button>
      <?php if (is_admin()): ?><a class="btn btn-primary" href="product_form.php<?= $catId ? '?cat=' . $catId : '' ?>"><i class="bi bi-plus-lg"></i> Додати товар</a><?php endif; ?>
    </form>

    <?php if (!$products): ?>
      <div class="empty">
        <i class="bi bi-inbox"></i>
        <?= $q !== '' ? 'Нічого не знайдено за запитом «' . h($q) . '».' : 'У цій категорії ще немає товарів.' ?><br>
        <?php if (is_admin()): ?><a href="product_form.php<?= $catId ? '?cat=' . $catId : '' ?>">Додати товар</a><?php endif; ?>
      </div>
    <?php else: ?>
    <div class="pgrid">
      <?php foreach ($products as $p): $cid = (int)$p['category_id']; $last = categories()[$cid]['name'] ?? ''; ?>
        <article class="pcard">
          <?= productThumb($p) ?>
          <div class="pbody">
            <a class="pcat" href="index.php?cat=<?= $cid ?>" title="<?= h(categoryPath($cid)) ?>"><?= h($last) ?></a>
            <h3 class="pname"><?= h($p['name']) ?></h3>
            <p class="pdesc"><?= h($p['description']) ?></p>
            <div class="pmeta">
              <?php if ($p['color'] !== ''): ?><span><span class="dot" style="background:<?= colorHex($p['color']) ?>"></span> <?= h($p['color']) ?></span><?php endif; ?>
              <?= stockBadge((int)$p['quantity']) ?>
            </div>
            <div class="pfoot">
              <span class="price"><?= money((float)$p['price']) ?></span>
              <?php if ($p['quantity'] > 0): ?>
              <form method="post" action="cart.php">
                <input type="hidden" name="token" value="<?= $_SESSION['token'] ??= bin2hex(random_bytes(16)) ?>">
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <button class="btn btn-sm btn-primary" name="action" value="add">У кошик</button>
              </form>
              <?php endif; ?>
              <?php if (is_admin()): ?><span class="d-flex gap-1">
                <a class="btn btn-sm btn-outline-secondary iconbtn" href="product_form.php?id=<?= $p['id'] ?>" title="Редагувати" aria-label="Редагувати"><i class="bi bi-pencil"></i></a>
                <form method="post" action="product_delete.php" data-confirm="Видалити «<?= h($p['name']) ?>»?">
                  <?= csrfField() ?><input type="hidden" name="id" value="<?= $p['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger iconbtn" title="Видалити" aria-label="Видалити"><i class="bi bi-trash"></i></button>
                </form>
              </span><?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>
</div>
<?php pageEnd();
