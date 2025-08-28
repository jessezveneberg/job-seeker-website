<?php
// Перевірка авторизації
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?page=login");
    exit();
}

$user_id = $_SESSION['user_id'];

// Отримання поточного пароля користувача
$query = "SELECT password FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Перевірка поточного пароля
    if (!password_verify($current_password, $user['password'])) {
        $error_message = "Поточний пароль введено неправильно.";
    } elseif (empty($new_password) || empty($confirm_password)) {
        $error_message = "Новий пароль та підтвердження не можуть бути порожніми.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "Новий пароль і підтвердження не збігаються.";
    } elseif (strlen($new_password) < 6) {
        $error_message = "Новий пароль має містити щонайменше 6 символів.";
    } else {
        // Хешування нового пароля
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

        // Оновлення пароля
        $query = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $hashed_password, $user_id);

        if ($stmt->execute()) {
            $success_message = "Пароль успішно змінено!";
            // Очищення сесії для безпеки (опціонально)
            session_regenerate_id(true);
        } else {
            $error_message = "Помилка при оновленні пароля: " . $conn->error;
        }
        $stmt->close();
    }
}
?>

<div class="change-password-page">
    <h2>Зміна пароля</h2>
    
    <?php if ($success_message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>
    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>
    
    <form method="post" action="">
        <div class="form-group">
            <label for="current_password">Поточний пароль*</label>
            <input type="password" id="current_password" name="current_password" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label for="new_password">Новий пароль*</label>
            <input type="password" id="new_password" name="new_password" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label for="confirm_password">Підтвердіть новий пароль*</label>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
        </div>
        
        <button type="submit" class="btn">Змінити пароль</button>
        <a href="index.php?page=profile" class="btn">Повернутися</a>
    </form>
</div>