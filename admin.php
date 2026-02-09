<?php
require_once __DIR__ . '/db.php';

// Здесь и заявки посмотрю, и меню чуть подкручу — всё в одном месте
$menuItems   = [];
$menuError   = null;
$menuMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_price') {
        $id        = (int)($_POST['id'] ?? 0);
        $priceRaw  = trim($_POST['price'] ?? '');

        // Цену даю ввести более-менее как угодно, но всё равно проверяю
        $priceRawNormalized = str_replace(',', '.', $priceRaw);
        if ($id <= 0 || $priceRaw === '' || !is_numeric($priceRawNormalized)) {
            $menuError = 'Нормально укажи цену, а не вот это всё.';
        } else {
            $price = (float)$priceRawNormalized;
            try {
                $stmt = $pdo->prepare("UPDATE menu_items SET price = :price WHERE id = :id");
                $stmt->execute([
                    ':price' => $price,
                    ':id'    => $id,
                ]);
                $menuMessage = 'Цена обновлена.';
            } catch (PDOException $e) {
                $menuError = 'Не получилось обновить цену: ' .
                    htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            }
        }
    } elseif ($action === 'add_item') {
        $name     = trim($_POST['name'] ?? '');
        $priceRaw = trim($_POST['price'] ?? '');
        $category = trim($_POST['category'] ?? '');

        $priceRawNormalized = str_replace(',', '.', $priceRaw);

        if ($name === '' || $priceRaw === '' || $category === '') {
            $menuError = 'Заполни название, цену и категорию — без этого никак.';
        } elseif (!is_numeric($priceRawNormalized)) {
            $menuError = 'Цена должна быть числом, а не строкой жизни.';
        } else {
            $price = (float)$priceRawNormalized;
            try {
                // Сначала убеждаюсь, что категория есть
                $insertCat = $pdo->prepare("
                    INSERT OR IGNORE INTO categories (name)
                    VALUES (:name)
                ");
                $insertCat->execute([':name' => $category]);

                // Беру id категории
                $catIdStmt = $pdo->prepare("
                    SELECT id FROM categories WHERE name = :name LIMIT 1
                ");
                $catIdStmt->execute([':name' => $category]);
                $categoryId = (int)$catIdStmt->fetchColumn();

                $insertItem = $pdo->prepare("
                    INSERT INTO menu_items (name, price, category, category_id)
                    VALUES (:name, :price, :category, :category_id)
                ");

                $insertItem->execute([
                    ':name'        => $name,
                    ':price'       => $price,
                    ':category'    => $category,
                    ':category_id' => $categoryId ?: null,
                ]);

                $menuMessage = 'Новая позиция добавлена.';
            } catch (PDOException $e) {
                $menuError = 'Не получилось добавить позицию: ' .
                    htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            }
        }
    }
}

// Пробую вытащить меню вместе с категориями
try {
    $stmtMenu = $pdo->query("
        SELECT
            m.id,
            m.name,
            m.price,
            COALESCE(c.name, m.category) AS category_name
        FROM menu_items m
        LEFT JOIN categories c ON c.id = m.category_id
        ORDER BY category_name, m.name
    ");
    $menuItems = $stmtMenu->fetchAll();
} catch (PDOException $e) {
    $menuError = 'Не получилось получить меню: ' .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}

// Простейшая "админка": просто смотрю, что люди нажимали в форме
try {
    $stmt = $pdo->query("
        SELECT id, customer_name, phone, date, time, created_at
        FROM reservations
        ORDER BY date DESC, time DESC, created_at DESC
    ");
    $reservations = $stmt->fetchAll();
} catch (PDOException $e) {
    $loadError = 'Ошибка при загрузке заявок: ' .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель — Заявки на бронь | Coffee Place</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Google Fonts (та же, что и на главной) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="style.css">
</head>
<body class="page-simple">
    <div class="container admin-container">
        <header class="admin-header">
            <div>
                <h1 class="section-title">Админка</h1>
                <p class="section-subtitle">Тут можно и бронь посмотреть, и меню поправить.</p>
            </div>
            <a href="index.php" class="btn ghost">← На сайт</a>
        </header>

        <section class="admin-section">
            <h2 class="section-title">Меню</h2>
            <p class="section-subtitle">Редактирую цены и добавляю новые позиции прямо отсюда.</p>

            <?php if (!empty($menuError)): ?>
                <div class="alert alert-error">
                    <?php echo $menuError; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($menuMessage)): ?>
                <div class="alert alert-ok">
                    <?php echo $menuMessage; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($menuItems)): ?>
                <div class="table-wrapper" style="margin-bottom: 16px;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Категория</th>
                                <th>Название</th>
                                <th>Цена (сом)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($menuItems as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['category_name'] ?? 'Без категории', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>
                                        <form method="post" class="inline-form">
                                            <input type="hidden" name="action" value="update_price">
                                            <input type="hidden" name="id" value="<?php echo (int)$item['id']; ?>">
                                            <input
                                                type="text"
                                                name="price"
                                                value="<?php echo htmlspecialchars((string)(float)$item['price'], ENT_QUOTES, 'UTF-8'); ?>"
                                                class="inline-input"
                                            >
                                            <button type="submit" class="btn ghost">Сохранить</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>Меню пока пустое. Можно сразу добавить что-нибудь ниже.</p>
            <?php endif; ?>

            <div class="card admin-card">
                <h3 class="section-title">Добавить позицию</h3>
                <form method="post" class="booking-form">
                    <input type="hidden" name="action" value="add_item">

                    <div class="form-group">
                        <label for="new-name">Название</label>
                        <input type="text" id="new-name" name="name" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="new-price">Цена (сом)</label>
                            <input type="number" step="0.01" min="0" id="new-price" name="price" required>
                        </div>
                        <div class="form-group">
                            <label for="new-category">Категория</label>
                            <input
                                type="text"
                                id="new-category"
                                name="category"
                                placeholder="Например, Эспрессо"
                                required
                            >
                        </div>
                    </div>

                    <button type="submit" class="btn primary">Добавить</button>
                </form>
            </div>
        </section>

        <section class="admin-section">
            <h2 class="section-title">Заявки на бронь</h2>
            <p class="section-subtitle">Кто и когда собирается пить кофе.</p>

            <?php if (!empty($loadError)): ?>
            <div class="alert alert-error">
                <?php echo $loadError; ?>
            </div>
            <?php endif; ?>

            <?php if (empty($reservations)): ?>
                <p>Пока нет ни одной заявки на бронирование.</p>
            <?php else: ?>
                <div class="table-wrapper">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Имя</th>
                                <th>Телефон</th>
                                <th>Дата</th>
                                <th>Время</th>
                                <th>Создано</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservations as $r): ?>
                                <tr>
                                    <td><?php echo (int)$r['id']; ?></td>
                                    <td><?php echo htmlspecialchars($r['customer_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($r['phone'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($r['date'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($r['time'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($r['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</body>
</html>

