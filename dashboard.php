<?php
require_once 'db.php';
requireAuth();

$user_id = $_SESSION['user_id'];

// Обработка отзыва
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review'])) {
    $request_id = (int)$_POST['request_id'];
    $review = trim($_POST['review_text'] ?? '');
    
    // Проверяем, что заявка принадлежит пользователю и завершена
    $stmt = $pdo->prepare("SELECT * FROM requests WHERE id = ? AND user_id = ? AND status = 'completed'");
    $stmt->execute([$request_id, $user_id]);
    if ($stmt->fetch() && !empty($review)) {
        $stmt = $pdo->prepare("UPDATE requests SET review = ? WHERE id = ?");
        $stmt->execute([$review, $request_id]);
    }
    header('Location: dashboard.php');
    exit;
}

// Получаем заявки пользователя
$stmt = $pdo->prepare("SELECT * FROM requests WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$requests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Корочки.есть - Мои заявки</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container container-wide">
        <h1>👤 <?= htmlspecialchars($_SESSION['full_name']) ?></h1>
        
        <div class="nav">
            <a href="new_request.php" class="btn">📚 Новая заявка</a>
            <a href="logout.php" class="btn logout">🚪 Выход</a>
        </div>
        
        <h2>Мои заявки</h2>
        
        <?php if (empty($requests)): ?>
            <p style="text-align: center; color: #666;">У вас пока нет заявок</p>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Курс</th>
                            <th>Дата начала</th>
                            <th>Оплата</th>
                            <th>Статус</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $req): ?>
                        <tr>
                            <td><?= htmlspecialchars($req['course_name']) ?></td>
                            <td><?= date('d.m.Y', strtotime($req['start_date'])) ?></td>
                            <td><?= $req['payment_method'] === 'cash' ? 'Наличные' : 'Перевод по телефону' ?></td>
                            <td>
                                <span class="status status-<?= $req['status'] ?>">
                                    <?= $req['status'] === 'new' ? 'Новая' : 
                                       ($req['status'] === 'in_progress' ? 'Идет обучение' : 'Обучение завершено') ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($req['status'] === 'completed'): ?>
                                    <?php if (empty($req['review'])): ?>
                                        <button onclick="showReviewForm(<?= $req['id'] ?>)" class="btn" style="width:auto;padding:6px 12px;font-size:12px;">
                                            Оставить отзыв
                                        </button>
                                        <div id="review-form-<?= $req['id'] ?>" style="display:none;" class="review-form">
                                            <form method="POST">
                                                <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                                <textarea name="review_text" rows="3" placeholder="Ваш отзыв..." required></textarea>
                                                <button type="submit" name="review" style="width:auto;padding:8px 16px;font-size:12px;">Отправить</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <div class="review-section">
                                            <strong>Ваш отзыв:</strong><br>
                                            <?= nl2br(htmlspecialchars($req['review'])) ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
    function showReviewForm(id) {
        document.getElementById('review-form-' + id).style.display = 'block';
    }
    </script>
</body>
</html>