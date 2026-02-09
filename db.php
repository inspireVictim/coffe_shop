<?php
// db.php — один раз настраиваю SQLite и дальше не думаю про БД

// Просто кладём файл базы рядом со скриптами, чтобы ничего не искать
$dbFile = __DIR__ . '/coffee_shop.db';
$dsn = 'sqlite:' . $dbFile;

try {
    $pdo = new PDO($dsn);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Хочу по умолчанию ассоциативные массивы, чтобы не вспоминать индексы колонок
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Включаю внешние ключи, раз уж завёл отдельную таблицу с категориями
    $pdo->exec("PRAGMA foreign_keys = ON");
} catch (PDOException $e) {
    die('Ошибка подключения к базе данных: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

// Таблица с категориями меню — отдельная сущность, чтобы было что показать в схеме
$pdo->exec("
    CREATE TABLE IF NOT EXISTS categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL UNIQUE,
        sort_order INTEGER NOT NULL DEFAULT 0
    )
");

// Таблица с меню — один раз создал и забыл
$pdo->exec("
    CREATE TABLE IF NOT EXISTS menu_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        price REAL NOT NULL,
        category TEXT,
        category_id INTEGER,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    )
");

// Таблица с бронями столиков
$pdo->exec("
    CREATE TABLE IF NOT EXISTS reservations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        customer_name TEXT NOT NULL,
        phone TEXT NOT NULL,
        date TEXT NOT NULL,   -- формат YYYY-MM-DD
        time TEXT NOT NULL,   -- формат HH:MM
        created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
    )
");

// Если старый вариант таблицы без category_id — добавляю колонку, чтобы связать с categories
try {
    $hasCategoryId = false;
    $infoStmt = $pdo->query("PRAGMA table_info(menu_items)");
    foreach ($infoStmt as $col) {
        if (!empty($col['name']) && $col['name'] === 'category_id') {
            $hasCategoryId = true;
            break;
        }
    }
    if (!$hasCategoryId) {
        $pdo->exec("ALTER TABLE menu_items ADD COLUMN category_id INTEGER NULL");
    }
} catch (PDOException $e) {
    // Если что-то пойдёт не так — просто останемся без связи по category_id
}

// Если меню пустое — закидываю сюда пару позиций, чтобы на странице было что показать
try {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM menu_items")->fetchColumn();

    if ($count === 0) {
        $items = [
            // Эспрессо-напитки
            ['name' => 'Эспрессо',           'price' => 150, 'category' => 'Эспрессо'],
            ['name' => 'Американо',          'price' => 170, 'category' => 'Эспрессо'],
            ['name' => 'Доппио',             'price' => 190, 'category' => 'Эспрессо'],

            // Молочные напитки
            ['name' => 'Капучино',           'price' => 220, 'category' => 'Кофе с молоком'],
            ['name' => 'Латте',              'price' => 230, 'category' => 'Кофе с молоком'],
            ['name' => 'Флэт уайт',          'price' => 250, 'category' => 'Кофе с молоком'],

            // Альтернатива, чтобы не только эспрессо
            ['name' => 'V60 фильтр-кофе',    'price' => 260, 'category' => 'Фильтр-кофе'],
            ['name' => 'Аэропресс',          'price' => 270, 'category' => 'Фильтр-кофе'],

            // Десерты, куда же без них
            ['name' => 'Чизкейк Нью-Йорк',   'price' => 280, 'category' => 'Десерты'],
            ['name' => 'Морковный торт',     'price' => 260, 'category' => 'Десерты'],
            ['name' => 'Круассан с миндалём','price' => 180, 'category' => 'Десерты'],
        ];

        // Раскладываю категории отдельно, чтобы потом можно было показать нормальные связи
        $categoriesOrder = [];
        $order = 1;
        foreach ($items as $item) {
            if (!isset($categoriesOrder[$item['category']])) {
                $categoriesOrder[$item['category']] = $order++;
            }
        }

        $insertCategory = $pdo->prepare("
            INSERT OR IGNORE INTO categories (name, sort_order)
            VALUES (:name, :sort_order)
        ");

        foreach ($categoriesOrder as $name => $sortOrder) {
            $insertCategory->execute([
                ':name'       => $name,
                ':sort_order' => $sortOrder,
            ]);
        }

        $stmt = $pdo->prepare("
            INSERT INTO menu_items (name, price, category, category_id)
            VALUES (
                :name,
                :price,
                :category,
                (SELECT id FROM categories WHERE name = :category LIMIT 1)
            )
        ");

        foreach ($items as $item) {
            $stmt->execute([
                ':name'     => $item['name'],
                ':price'    => $item['price'],
                ':category' => $item['category'],
            ]);
        }
    }
} catch (PDOException $e) {
    // Если что-то сломается при автозаполнении меню — просто живём без предзаполненных позиций
}

// Для старых записей без category_id пробую аккуратно проставить связь по названию категории
try {
    $pdo->beginTransaction();

    $distinctCategories = $pdo->query("
        SELECT DISTINCT category
        FROM menu_items
        WHERE category IS NOT NULL AND TRIM(category) <> ''
    ");

    $insertCat = $pdo->prepare("
        INSERT OR IGNORE INTO categories (name)
        VALUES (:name)
    ");

    foreach ($distinctCategories as $row) {
        $insertCat->execute([':name' => $row['category']]);
    }

    $pdo->exec("
        UPDATE menu_items
        SET category_id = (
            SELECT id FROM categories WHERE categories.name = menu_items.category
        )
        WHERE category_id IS NULL
          AND category IS NOT NULL
          AND TRIM(category) <> ''
    ");

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    // Если миграция категорий не взлетела — просто не завязываюсь на category_id
}

