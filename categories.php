<?php
require_once __DIR__ . '/auth.php';
require_admin();

require __DIR__ . '/lib.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $parent = ($_POST['parent_id'] ?? '') !== '' ? (int)$_POST['parent_id'] : null;
        if ($name === '') {
            flash('Вкажіть назву категорії.', 'danger');
        } elseif ($parent !== null && !isset(categories()[$parent])) {
            flash('Батьківської категорії не існує.', 'danger');
        } else {
            db()->prepare('INSERT INTO categories (name, parent_id) VALUES (?, ?)')->execute([$name, $parent]);
            flash('Категорію «' . $name . '» додано');
        }
    } elseif ($action === 'rename') {
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            flash('Назва не може бути порожньою.', 'danger');
        } else {
            db()->prepare('UPDATE categories SET name = ? WHERE id = ?')->execute([$name, (int)$_POST['id']]);
            flash('Категорію перейменовано');
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $kids = db()->prepare('SELECT COUNT(*) FROM categories WHERE parent_id = ?');
        $kids->execute([$id]);
        $prods = db()->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $prods->execute([$id]);
        if ($kids->fetchColumn() > 0) {
            flash('Спершу видаліть підкатегорії.', 'danger');
        } elseif ($prods->fetchColumn() > 0) {
            flash('У категорії є товари. Перенесіть або видаліть їх.', 'danger');
        } else {
            db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
            flash('Категорію видалено');
        }
    }
    redirect('categories.php');
}

function manageTree(array $nodes, bool $root = false): void {
    echo '<ul class="mtree' . ($root ? ' root' : '') . '">';
    foreach ($nodes as $n) {
        echo '<li><div class="mrow">';
        echo '<span class="lvl">рівень ' . ($n['depth'] + 1) . '</span>';
        echo '<form method="post" class="rename">' . csrfField()
           . '<input type="hidden" name="action" value="rename"><input type="hidden" name="id" value="' . $n['id'] . '">'
           . '<input class="rn" name="name" value="' . h($n['name']) . '" aria-label="Назва категорії">'
           . '<button class="btn btn-sm btn-outline-secondary iconbtn" title="Зберегти назву" aria-label="Зберегти назву"><i class="bi bi-check-lg"></i></button></form>';
        echo '<span class="cnt">' . $n['count'] . ' тов.</span>';
        echo '<a class="btn btn-sm btn-outline-primary iconbtn" href="categories.php?parent=' . $n['id'] . '#new" title="Додати підкатегорію" aria-label="Додати підкатегорію"><i class="bi bi-plus-lg"></i></a>';
        echo '<form method="post" data-confirm="Видалити категорію «' . h($n['name']) . '»?">' . csrfField()
           . '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . $n['id'] . '">'
           . '<button class="btn btn-sm btn-outline-danger iconbtn" title="Видалити" aria-label="Видалити"><i class="bi bi-trash"></i></button></form>';
        echo '</div>';
        if ($n['children']) manageTree($n['children']);
        echo '</li>';
    }
    echo '</ul>';
}

$parent = isset($_GET['parent']) ? (int)$_GET['parent'] : null;
$tree = categoryTree();
$levels = 0;
foreach (categoryList() as $c) $levels = max($levels, $c['depth'] + 1);

pageStart('Категорії', 'categories.php');
?>
<div class="row g-4">
  <div class="col-lg-4">
    <form method="post" class="panel" id="new">
      <h1 class="page-title mb-3">Нова категорія</h1>
      <?= csrfField() ?><input type="hidden" name="action" value="add">
      <div class="mb-3">
        <label class="form-label" for="name">Назва</label>
        <input class="form-control" id="name" name="name" required <?= $parent ? 'autofocus' : '' ?>>
      </div>
      <div class="mb-3">
        <label class="form-label" for="parent_id">Вкладена в</label>
        <select class="form-select" id="parent_id" name="parent_id"><?= categoryOptions($parent, true) ?></select>
        <div class="form-text">Оберіть «Коренева», щоб створити головну категорію. Глибина дерева не обмежена.</div>
      </div>
      <button class="btn btn-primary"><i class="bi bi-plus-lg"></i> Додати категорію</button>
    </form>
  </div>

  <div class="col-lg-8">
    <h2 class="page-title mb-1" style="font-size:1.1rem">Дерево категорій</h2>
    <p class="text-muted mb-3"><?= count(categories()) ?> категорій, до <?= $levels ?> рівнів завглибшки. Натисніть <i class="bi bi-plus-lg"></i>, щоб додати підкатегорію.</p>
    <?php manageTree($tree, true); ?>
  </div>
</div>
<?php pageEnd();
