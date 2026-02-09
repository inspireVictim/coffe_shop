<?php
require_once __DIR__ . '/db.php';

// Получаем меню и группируем по категориям (беру название из связанной таблицы, если есть)
$menuByCategory = [];

try {
    $stmt = $pdo->query("
        SELECT
            m.id,
            m.name,
            m.price,
            COALESCE(c.name, m.category) AS category_name
        FROM menu_items m
        LEFT JOIN categories c ON c.id = m.category_id
        ORDER BY c.sort_order, category_name, m.name
    ");
    while ($row = $stmt->fetch()) {
        $categoryKey = $row['category_name'] ?? 'Без категории';
        $menuByCategory[$categoryKey][] = $row;
    }
} catch (PDOException $e) {
    $error = 'Ошибка при загрузке меню: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Coffee Place — уютная кофейня в центре города</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="hero">
        <div class="hero-overlay"></div>
        <div class="hero-content container">
            <div class="hero-text">
                <h1>Coffee Place</h1>
                <p class="hero-subtitle">
                    Уютная авторская кофейня с отборными зёрнами, десертами ручной работы
                    и атмосферой, в которую хочется возвращаться.
                </p>
                <div class="hero-buttons">
                    <a href="#menu" class="btn primary">Посмотреть меню</a>
                    <a href="#booking" class="btn ghost">Забронировать столик</a>
                </div>
                <p class="hero-note">Ежедневно с 8:00 до 22:00 • ул. Арзамасская 110А</p>
            </div>
        </div>
    </header>

    <main>
        <section id="menu" class="section">
            <div class="container">
                <h2 class="section-title">Меню</h2>
                <p class="section-subtitle">Кофе, десерты и хорошее настроение каждый день.</p>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-error">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <div class="menu-grid">
                    <?php if (!empty($menuByCategory)): ?>
                        <?php foreach ($menuByCategory as $category => $items): ?>
                            <div class="menu-column">
                                <h3 class="menu-category"><?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?></h3>
                                <ul class="menu-list">
                                    <?php foreach ($items as $item): ?>
                                        <li class="menu-item">
                                            <div class="menu-item-main">
                                                <span class="menu-item-name">
                                                    <?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                                <span class="menu-item-dots"></span>
                                                <span class="menu-item-price">
                                                    <?php echo number_format((float)$item['price'], 0, ',', ' '); ?> сом
                                                </span>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Меню пока пусто. Попробуйте обновить страницу позже.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section id="booking" class="section section-alt">
            <div class="container booking-container">
                <div class="booking-text">
                    <h2 class="section-title">Онлайн-бронирование столика</h2>
                    <p class="section-subtitle">
                        Оставьте заявку — мы перезвоним, чтобы подтвердить бронь и уточнить детали.
                    </p>
                    <ul class="booking-list">
                        <li>• Бронирование на удобную для вас дату и время</li>
                        <li>• Идеально для встреч, свиданий и работы</li>
                        <li>• Возможность заранее заказать десерты и альтернативу</li>
                    </ul>
                </div>

                <div class="booking-form-wrapper">
                    <form class="booking-form" action="book.php" method="post">
                        <div class="form-group">
                            <label for="name">Имя</label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                placeholder="Как к вам обращаться?"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="phone">Телефон</label>
                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                placeholder="+996 (000) 000-000"
                                required
                            >
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="date">Дата</label>
                                <input type="date" id="date" name="date" required>
                            </div>
                            <div class="form-group">
                                <label for="time">Время</label>
                                <input type="time" id="time" name="time" required>
                            </div>
                        </div>

                        <button type="submit" class="btn primary btn-full">Забронировать</button>

                        <p class="form-note">
                            Нажимая кнопку, вы соглашаетесь на обработку персональных данных.
                        </p>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container footer-content">
            <p>© <?php echo date('Y'); ?> Coffee Place. Все права защищены.</p>
            <a href="admin.php" class="footer-admin-link">Админ-панель</a>
        </div>
    </footer>
</body>
</html>

