<?php
require_once 'db.php';
requireAdmin();

// Обработка смены статуса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    $request_id = (int)$_POST['request_id'];
    $new_status = $_POST['new_status'] ?? '';
    
    if (in_array($new_status, ['new', 'in_progress', 'completed'])) {
        $stmt = $pdo->prepare("UPDATE requests SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $request_id]);
    }
    header('Location: admin.php' . (isset($_GET['page']) ? '?page=' . $_GET['page'] : ''));
    exit;
}

// Фильтры
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Пагинация
$page = (int)($_GET['page'] ?? 1);
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Формируем запрос
$where = [];
$params = [];

if ($status_filter && in_array($status_filter, ['new', 'in_progress', 'completed'])) {
    $where[] = "r.status = ?";
    $params[] = $status_filter;
}

if ($search) {
    $where[] = "(u.full_name LIKE ? OR r.course_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Получаем общее количество
$count_sql = "SELECT COUNT(*) FROM requests r JOIN users u ON r.user_id = u.id $where_sql";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total = $stmt->fetchColumn();
$total_pages = ceil($total / $per_page);

// Получаем заявки
$sql = "SELECT r.*, u.login, u.full_name, u.phone, u.email 
        FROM requests r 
        JOIN users u ON r.user_id = u.id 
        $where_sql 
        ORDER BY r.created_at DESC 
        LIMIT $per_page OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Корочки.есть - Панель администратора</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container container-wide">
        <h1>⚡ Панель администратора</h1>
        
        <div class="nav">
            <a href="index.php" class="btn">🏠 На главную</a>
            <a href="logout.php" class="btn logout">🚪 Выход</a>
        </div>
        
        <!-- Фильтры -->
        <div class="filters">
            <form method="GET" style="display: contents;">
                <select name="status" onchange="this.form.submit()">
                    <option value="">Все статусы</option>
                    <option value="new" <?= $status_filter === 'new' ? 'selected' : '' ?>>Новые</option>
                    <option value="in_progress" <?= $status_filter === 'in_progress' ? 'selected' : '' ?>>Идет обучение</option>
                    <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Обучение завершено</option>
                </select>
                <input type="text" name="search" placeholder="Поиск по ФИО или курсу..." 
                       value="<?= htmlspecialchars($search) ?>">
                <button type="submit" style="width: auto; padding: 10px 20px;">🔍</button>
                <?php if ($status_filter || $search): ?>
                    <a href="admin.php" class="btn" style="width: auto; padding: 10px 20px; background: #666;">Сброс</a>
                <?php endif; ?>
            </form>
        </div>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Пользователь</th>
                        <th>Курс</th>
                        <th>Дата начала</th>
                        <th>Оплата</th>
                        <th>Статус</th>
                        <th>Отзыв</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $req): ?>
                    <tr>
                        <td><?= $req['id'] ?></td>
                        <td>
                            <?= htmlspecialchars($req['full_name']) ?><br>
                            <small style="color: #666;"><?= htmlspecialchars($req['login']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($req['course_name']) ?></td>
                        <td><?= date('d.m.Y', strtotime($req['start_date'])) ?></td>
                        <td><?= $req['payment_method'] === 'cash' ? 'Наличные' : 'Перевод' ?></td>
                        <td>
                            <span class="status status-<?= $req['status'] ?>">
                                <?= $req['status'] === 'new' ? 'Новая' : 
                                   ($req['status'] === 'in_progress' ? 'Идет обучение' : 'Завершено') ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($req['review']): ?>
                                <button onclick="alert('<?= addslashes(htmlspecialchars($req['review'])) ?>')" 
                                        class="btn" style="width:auto;padding:6px 12px;font-size:12px;">
                                    👁 Просмотр
                                </button>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                <select name="new_status" onchange="this.form.submit()" 
                                        style="width: auto; padding: 6px; font-size: 12px;">
                                    <option value="new" <?= $req['status'] === 'new' ? 'selected' : '' ?>>Новая</option>
                                    <option value="in_progress" <?= $req['status'] === 'in_progress' ? 'selected' : '' ?>>Идет обучение</option>
                                    <option value="completed" <?= $req['status'] === 'completed' ? 'selected' : '' ?>>Завершено</option>
                                </select>
                                <input type="hidden" name="change_status" value="1">
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Пагинация -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php 
                $url = '?page=' . $i;
                if ($status_filter) $url .= '&status=' . $status_filter;
                if ($search) $url .= '&search=' . urlencode($search);
                ?>
                <a href="<?= $url ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
        
        <p style="text-align: center; color: #666; margin-top: 20px;">
            Всего заявок: <?= $total ?>
        </p>
    </div>
</body>
</html>