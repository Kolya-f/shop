<?php
// Спільні функції: БД, дерево категорій, кольори, шаблон сторінки
if (session_status() === PHP_SESSION_NONE) session_start();

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    $file = $dir . '/shop.sqlite';
    $isNew = !file_exists($file);
    $pdo = new PDO('sqlite:' . $file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    // SQLite робить LIKE без урахування регістру тільки для латиниці, тому додаємо свою lcase() для кирилиці
    $pdo->sqliteCreateFunction('lcase', 'lower_uk', 1);
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS categories (
            id        INTEGER PRIMARY KEY AUTOINCREMENT,
            name      TEXT NOT NULL,
            parent_id INTEGER NULL REFERENCES categories(id) ON DELETE RESTRICT
        );
        CREATE TABLE IF NOT EXISTS products (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            name        TEXT NOT NULL,
            description TEXT NOT NULL DEFAULT "",
            price       REAL NOT NULL DEFAULT 0,
            quantity    INTEGER NOT NULL DEFAULT 0,
            color       TEXT NOT NULL DEFAULT "",
            category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT
        );
    ');
    if ($isNew) seed($pdo);
    return $pdo;
}

// ---------- Початкові дані: дерево до 5 рівнів ----------

function seed(PDO $pdo): void {
    $tree = [
        'Товари для дому' => [
            'Кухня' => [
                'Посуд' => ['Каструлі й сотейники' => [], 'Сковорідки' => [], 'Тарілки й миски' => [], 'Столові прибори' => []],
                'Кухонна техніка' => [
                    'Дрібна техніка' => ['Блендери' => [], 'Мультиварки' => [], 'Тостери й бутербродниці' => []],
                    'Велика техніка' => ['Холодильники' => [], 'Плити та духовки' => []],
                ],
                'Зберігання на кухні' => ['Контейнери' => [], 'Банки для сипучих' => []],
            ],
            'Спальня' => [
                'Ліжка та матраци' => [
                    'Ліжка' => [],
                    'Матраци' => ['Ортопедичні' => [], 'Пружинні' => []],
                ],
                'Текстиль' => ['Постільна білизна' => [], 'Ковдри та подушки' => [], 'Пледи' => []],
                'Шафи та комоди' => [],
            ],
            'Ванна' => ['Аксесуари для ванни' => [], 'Рушники' => [], 'Меблі для ванної' => []],
            'Вітальня' => [
                'Меблі для вітальні' => ['Дивани' => [], 'Журнальні столики' => []],
                'Освітлення' => ['Люстри' => [], 'Торшери' => [], 'Настільні лампи' => []],
                'Декор' => ['Вази' => [], 'Свічки' => [], 'Картини' => []],
            ],
        ],
        'Електроніка' => [
            'Смартфони' => ['Android' => [], 'iOS' => []],
            'Ноутбуки' => ['Ігрові' => [], 'Для роботи' => []],
            'Аксесуари' => ['Навушники' => [], 'Зарядні пристрої' => []],
        ],
        'Сад і город' => [
            'Інструменти' => ['Ручні інструменти' => [], 'Електроінструменти' => []],
            'Меблі для саду' => [],
            'Рослини і насіння' => [],
        ],
        'Дитячий світ' => [
            'Іграшки' => ['Конструктори' => [], 'М\'які іграшки' => []],
            'Дитяча кімната' => ['Ліжечка' => [], 'Системи зберігання' => []],
        ],
    ];

    $ids = [];
    $insert = $pdo->prepare('INSERT INTO categories (name, parent_id) VALUES (?, ?)');
    $walk = function (array $nodes, ?int $parent) use (&$walk, &$ids, $insert, $pdo) {
        foreach ($nodes as $name => $children) {
            $insert->execute([$name, $parent]);
            $ids[$name] = (int)$pdo->lastInsertId();
            $walk($children, $ids[$name]);
        }
    };
    $walk($tree, null);

    $products = [
        ['Каструлі й сотейники', 'Каструля 3 л', 'Нержавіюча сталь, скляна кришка', 649, 25, 'Сріблястий'],
        ['Каструлі й сотейники', 'Сотейник 2 л', 'Антипригарне покриття', 520, 14, 'Чорний'],
        ['Сковорідки', 'Сковорідка-гриль 28 см', 'Литий алюміній, підходить для індукції', 990, 18, 'Чорний'],
        ['Тарілки й миски', 'Набір тарілок (6 шт.)', 'Кераміка, можна мити в посудомийці', 899, 12, 'Білий'],
        ['Тарілки й миски', 'Піала 600 мл', 'Порцеляна', 149, 60, 'Синій'],
        ['Столові прибори', 'Набір приборів 24 пр.', 'Нержавіюча сталь 18/10', 1290, 9, 'Сріблястий'],
        ['Блендери', 'Блендер 600 Вт', 'Два режими, скляна чаша', 1799, 8, 'Чорний'],
        ['Мультиварки', 'Мультиварка 5 л', '45 програм приготування', 3299, 5, 'Білий'],
        ['Тостери й бутербродниці', 'Тостер на 2 скиби', 'Розморожування і підігрів', 1150, 0, 'Червоний'],
        ['Холодильники', 'Холодильник двокамерний', 'No Frost, висота 185 см', 21990, 3, 'Сріблястий'],
        ['Плити та духовки', 'Індукційна варильна поверхня', '4 конфорки', 13490, 4, 'Чорний'],
        ['Контейнери', 'Набір контейнерів (5 шт.)', 'Скло з герметичними кришками', 799, 22, 'Прозорий'],
        ['Банки для сипучих', 'Банка скляна 1,2 л', 'Бамбукова кришка', 189, 50, 'Прозорий'],
        ['Ліжка', 'Ліжко двоспальне 160×200', 'Масив дуба, підйомний механізм', 15990, 2, 'Дубовий'],
        ['Ортопедичні', 'Матрац ортопедичний', '160×200 см, піна з пам\'яттю', 8990, 4, 'Білий'],
        ['Пружинні', 'Матрац пружинний', 'Незалежні пружини, 90×200 см', 6490, 7, 'Сірий'],
        ['Постільна білизна', 'Комплект білизни сатин', 'Двоспальний', 1450, 20, 'Сірий'],
        ['Ковдри та подушки', 'Ковдра зимова', 'Силіконове волокно, 200×220', 1690, 11, 'Білий'],
        ['Пледи', 'Плед флісовий', '130×170 см', 420, 30, 'Зелений'],
        ['Шафи та комоди', 'Комод на 4 шухляди', 'ДСП, 80×45×110 см', 4290, 6, 'Бежевий'],
        ['Рушники', 'Рушник махровий 70×140', '100% бавовна', 350, 45, 'Блакитний'],
        ['Аксесуари для ванни', 'Килимок для ванної', 'Протиковзкий, 50×80 см', 320, 40, 'Бежевий'],
        ['Меблі для ванної', 'Тумба під раковину', 'Вологостійка, 60 см', 3890, 3, 'Білий'],
        ['Дивани', 'Диван кутовий', 'Розкладний, велюр', 27990, 2, 'Зелений'],
        ['Журнальні столики', 'Журнальний столик', 'Дуб і метал', 3190, 5, 'Коричневий'],
        ['Люстри', 'Люстра на 5 ламп', 'Метал і скло', 2490, 4, 'Золотий'],
        ['Торшери', 'Торшер на триногі', 'Висота 150 см', 1590, 9, 'Чорний'],
        ['Настільні лампи', 'Настільна лампа LED', 'Регулювання яскравості', 690, 25, 'Білий'],
        ['Вази', 'Ваза скляна 30 см', 'Ручна робота', 540, 13, 'Прозорий'],
        ['Свічки', 'Набір свічок (3 шт.)', 'Соєвий віск, аромат ванілі', 260, 40, 'Жовтий'],
        ['Картини', 'Постер у рамі 50×70', 'Мінімалізм', 480, 15, 'Чорний'],
        ['Android', 'Смартфон Galaxy A15', '128 ГБ, екран 6.5"', 7499, 15, 'Синій'],
        ['iOS', 'Смартфон на iOS, 128 ГБ', 'Екран OLED 6.1"', 29990, 3, 'Чорний'],
        ['Ігрові', 'Ігровий ноутбук 16"', 'Відеокарта RTX, 32 ГБ ОЗП', 54990, 2, 'Чорний'],
        ['Для роботи', 'Ноутбук 15.6" Ryzen 5', '16 ГБ ОЗП, SSD 512 ГБ', 24999, 6, 'Сірий'],
        ['Навушники', 'Бездротові навушники', 'Шумопоглинання, 30 годин роботи', 2290, 19, 'Білий'],
        ['Зарядні пристрої', 'Зарядка 65 Вт GaN', 'Порт USB-C', 890, 35, 'Чорний'],
        ['Ручні інструменти', 'Набір викруток 24 пр.', 'Хром-ванадієва сталь', 480, 28, 'Червоний'],
        ['Електроінструменти', 'Шуруповерт 18 В', 'Два акумулятори в комплекті', 3490, 7, 'Помаранчевий'],
        ['Меблі для саду', 'Садовий стіл і 4 стільці', 'Штучний ротанг', 9990, 3, 'Коричневий'],
        ['Рослини і насіння', 'Набір насіння трав', '10 видів', 160, 80, 'Зелений'],
        ['Конструктори', 'Конструктор 500 деталей', 'Для дітей від 6 років', 1190, 16, 'Жовтий'],
        ['М\'які іграшки', 'Ведмедик 40 см', 'Плюш', 390, 24, 'Коричневий'],
        ['Ліжечка', 'Ліжечко-трансформер', 'Береза, 120×60 см', 6990, 4, 'Білий'],
        ['Системи зберігання', 'Стелаж для іграшок', 'Шість відділень', 1890, 6, 'Блакитний'],
    ];
    $ins = $pdo->prepare('INSERT INTO products (category_id, name, description, price, quantity, color) VALUES (?,?,?,?,?,?)');
    foreach ($products as [$cat, $name, $desc, $price, $qty, $color]) {
        $ins->execute([$ids[$cat], $name, $desc, $price, $qty, $color]);
    }
}

// ---------- Категорії ----------

/** Усі категорії: id => рядок (в порядку створення) */
function categories(): array {
    static $all = null;
    if ($all === null) {
        $all = [];
        foreach (db()->query('SELECT * FROM categories ORDER BY id') as $r) $all[(int)$r['id']] = $r;
    }
    return $all;
}

/** Вкладене дерево: у кожного вузла children, own (товарів у ній) і count (разом з нащадками) */
function categoryTree(): array {
    $cats = categories();
    $own = db()->query('SELECT category_id, COUNT(*) FROM products GROUP BY category_id')->fetchAll(PDO::FETCH_KEY_PAIR);
    $kids = [];
    foreach ($cats as $id => $c) $kids[(int)($c['parent_id'] ?? 0)][] = $id;

    $build = function (int $id, int $depth) use (&$build, $kids, $cats, $own): array {
        $n = $cats[$id];
        $n['depth'] = $depth;
        $n['own'] = (int)($own[$id] ?? 0);
        $n['count'] = $n['own'];
        $n['children'] = [];
        foreach ($kids[$id] ?? [] as $k) {
            $child = $build($k, $depth + 1);
            $n['children'][] = $child;
            $n['count'] += $child['count'];
        }
        return $n;
    };
    $tree = [];
    foreach ($kids[0] ?? [] as $root) $tree[] = $build($root, 0);
    return $tree;
}

function findNode(array $nodes, int $id): ?array {
    foreach ($nodes as $n) {
        if ((int)$n['id'] === $id) return $n;
        if ($f = findNode($n['children'], $id)) return $f;
    }
    return null;
}

/** Плоский список дерева з depth */
function categoryList(): array {
    $out = [];
    $walk = function (array $nodes) use (&$walk, &$out) {
        foreach ($nodes as $n) { $out[] = $n; $walk($n['children']); }
    };
    $walk(categoryTree());
    return $out;
}

/** id категорії і всіх її нащадків */
function descendantIds(int $id): array {
    $cats = categories();
    $out = [$id];
    $queue = [$id];
    while ($queue) {
        $cur = array_shift($queue);
        foreach ($cats as $cid => $c) {
            if ((int)$c['parent_id'] === $cur) { $out[] = $cid; $queue[] = $cid; }
        }
    }
    return $out;
}

/** Ланцюжок від кореня до категорії */
function categoryChain(int $id): array {
    $cats = categories();
    $chain = [];
    while ($id && isset($cats[$id])) {
        array_unshift($chain, $cats[$id]);
        $id = (int)$cats[$id]['parent_id'];
    }
    return $chain;
}

function categoryPath(int $id): string {
    return implode(' → ', array_column(categoryChain($id), 'name'));
}

function categoryOptions(?int $selected = null, bool $withRoot = false): string {
    $html = $withRoot ? '<option value="">— Коренева категорія —</option>' : '';
    foreach (categoryList() as $c) {
        $sel = ($selected !== null && (int)$c['id'] === $selected) ? ' selected' : '';
        $pad = $c['depth'] ? str_repeat('&nbsp;&nbsp;&nbsp;', $c['depth'] - 1) . '↳ ' : '';
        $html .= '<option value="' . $c['id'] . '"' . $sel . '>' . $pad . h($c['name']) . '</option>';
    }
    return $html;
}

const ROOT_ICONS = [
    'Товари для дому' => 'bi-house-heart', 'Електроніка' => 'bi-cpu',
    'Сад і город' => 'bi-flower2', 'Дитячий світ' => 'bi-balloon',
];

function categoryIcon(int $id): string {
    $chain = categoryChain($id);
    return ROOT_ICONS[$chain[0]['name'] ?? ''] ?? 'bi-box-seam';
}

// ---------- Кольори товарів ----------

const COLOR_MAP = [
    'біл' => '#f1f0ea', 'чорн' => '#232a2e', 'сір' => '#9aa3a8', 'сріб' => '#c4c9cc',
    'син' => '#2f5fa8', 'блакит' => '#7fb7d9', 'червон' => '#c4392f', 'зелен' => '#3f8f5b',
    'жовт' => '#ebc13c', 'беж' => '#d9c5a3', 'коричн' => '#7a5230', 'рожев' => '#e58fb0',
    'фіолет' => '#7a4fa3', 'помаранч' => '#e8873d', 'золот' => '#c9a227', 'дуб' => '#b88a5a',
    'прозор' => '#d7e9ee',
];

/** Нижній регістр з підтримкою кирилиці (працює і без розширення mbstring) */
function lower_uk(?string $s): string {
    $s = (string)$s;
    if (function_exists('mb_strtolower')) return mb_strtolower($s, 'UTF-8');
    static $map = null;
    if ($map === null) {
        $up = preg_split('//u', 'АБВГҐДЕЄЖЗИІЇЙКЛМНОПРСТУФХЦЧШЩЬЮЯ', -1, PREG_SPLIT_NO_EMPTY);
        $lo = preg_split('//u', 'абвгґдеєжзиіїйклмнопрстуфхцчшщьюя', -1, PREG_SPLIT_NO_EMPTY);
        $map = array_combine($up, $lo);
    }
    return strtolower(strtr($s, $map));
}

function colorHex(string $name): string {
    $n = lower_uk($name);
    foreach (COLOR_MAP as $key => $hex) if (str_contains($n, $key)) return $hex;
    return '#c9d3d1';
}

function isLight(string $hex): bool {
    [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
    return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 150;
}

function productThumb(array $p, string $extra = ''): string {
    $hex = colorHex($p['color']);
    $fg = isLight($hex) ? '#14232b' : '#ffffff';
    return '<div class="thumb ' . $extra . '" style="background:' . $hex . ';color:' . $fg . '">'
         . '<i class="bi ' . categoryIcon((int)$p['category_id']) . '"></i></div>';
}

function stockBadge(int $qty): string {
    if ($qty <= 0) return '<span class="stock out">Немає в наявності</span>';
    if ($qty <= 5) return '<span class="stock low">Залишилось ' . $qty . '</span>';
    return '<span class="stock ok">В наявності</span>';
}

// ---------- Допоміжне ----------

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function flash(string $msg, string $type = 'success'): void { $_SESSION['flash'] = [$msg, $type]; }
function redirect(string $url): never { header('Location: ' . $url); exit; }
function money(float $v): string { return number_format($v, 0, ',', ' ') . ' ₴'; }

function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrfField(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function checkCsrf(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Невірний запит');
    }
}

// ---------- Бокове дерево (каталог) ----------

function sidebarTree(array $nodes, ?int $current, array $open): void {
    foreach ($nodes as $n) {
        $cls = $current === (int)$n['id'] ? ' current' : '';
        $link = '<a href="index.php?cat=' . $n['id'] . '">' . h($n['name']) . '</a><span class="cnt">' . $n['count'] . '</span>';
        if ($n['children']) {
            echo '<details class="tn"' . (in_array((int)$n['id'], $open, true) ? ' open' : '') . '>';
            echo '<summary class="' . trim($cls) . '"><i class="bi bi-chevron-right chev"></i>' . $link . '</summary>';
            echo '<div class="tn-kids">';
            sidebarTree($n['children'], $current, $open);
            echo '</div></details>';
        } else {
            echo '<div class="tn-leaf' . $cls . '">' . $link . '</div>';
        }
    }
}

// ---------- Шаблон сторінки ----------

function pageStart(string $title, string $active = ''): void {
    $nav = ['index.php' => ['Каталог', 'bi-grid'], 'product_form.php' => ['Додати товар', 'bi-plus-circle'], 'categories.php' => ['Категорії', 'bi-diagram-3']];
    ?><!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> — Домівка</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Unbounded:wght@500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="style.css" rel="stylesheet">
</head>
<body>
<header class="topbar">
  <div class="container d-flex align-items-center justify-content-between py-2">
    <a class="brand" href="index.php"><span class="brand-mark"><i class="bi bi-house-door-fill"></i></span>Домівка</a>
    <nav class="d-flex gap-1">
      <?php foreach ($nav as $href => [$label, $icon]): ?>
        <a class="navlink<?= $active === $href ? ' active' : '' ?>" href="<?= $href ?>"><i class="bi <?= $icon ?>"></i><span class="d-none d-sm-inline"><?= $label ?></span></a>
      <?php endforeach; ?>
    </nav>
  </div>
</header>
<main class="container py-4">
<?php if (!empty($_SESSION['flash'])): [$m, $t] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
  <div class="alert alert-<?= h($t) ?> alert-dismissible fade show" role="alert"><?= h($m) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Закрити"></button></div>
<?php endif;
}

function pageEnd(): void { ?>
</main>
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-body pb-2"><p class="m-0" id="confirmText"></p></div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Скасувати</button>
        <button type="button" class="btn btn-danger" id="confirmOk">Видалити</button>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
  var modal = new bootstrap.Modal(document.getElementById('confirmModal')), pending = null;
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.dataset && f.dataset.confirm) {
      e.preventDefault();
      pending = f;
      document.getElementById('confirmText').textContent = f.dataset.confirm;
      modal.show();
    }
  });
  document.getElementById('confirmOk').addEventListener('click', function () { if (pending) pending.submit(); });
})();
</script>
</body>
</html>
<?php }
