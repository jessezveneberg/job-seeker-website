<?php
// Ініціалізація сесії
session_start();

// Підключення конфігурації
require_once 'config.php';

// Перевірка підключення до бази даних
if (!$conn) {
    die("Помилка підключення до бази даних: " . mysqli_connect_error());
}

// Увімкнення відображення помилок для діагностики (тимчасово)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Обробка логіну
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($conn, $_POST['username']);
    $password = $_POST['password'];

    // Використання підготовленого запиту для захисту від SQL-ін'єкцій
    $query = "SELECT id, username, password, user_type, full_name FROM users WHERE username = ?";
    $stmt = $conn->prepare($query);
    if ($stmt === false) {
        die("Помилка підготовки запиту: " . $conn->error . " (Запит: $query)");
    }
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();

        // Діагностика: виведення даних користувача
        error_log("Знайдено користувача: username={$user['username']}, user_type={$user['user_type']}, password_hash={$user['password']}");

        if (password_verify($password, $user['password'])) {
            // Ініціалізація сесії
            session_regenerate_id(true); // Захист від фіксації сесії
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_type'] = $user['user_type'];
            $_SESSION['full_name'] = $user['full_name'];

            // Діагностика: перевірка сесії
            error_log("Сесія ініціалізована: user_id={$_SESSION['user_id']}, user_type={$_SESSION['user_type']}");

            // Перенаправлення на відповідну сторінку
            $redirect_page = 'home'; // Дефолт
            switch ($user['user_type']) {
                case 'admin':
                    $redirect_page = 'admin';
                    break;
                case 'candidate':
                case 'employer':
                    $redirect_page = 'dashboard';
                    break;
            }
            $_SESSION['message'] = "Вітаємо, " . htmlspecialchars($user['full_name']) . "! Ви успішно увійшли.";
            $_SESSION['message_type'] = 'success';
            header("Location: index.php?page=" . $redirect_page);
            exit();
        } else {
            $_SESSION['message'] = "Невірний пароль для користувача: $username. Очікуваний хеш: {$user['password']}";
            $_SESSION['message_type'] = 'danger';
            error_log("Невірний пароль для username: $username. Введений: $password, Хеш у базі: {$user['password']}");
        }
    } else {
        $_SESSION['message'] = "Користувача з ім'ям '$username' не знайдено";
        $_SESSION['message_type'] = 'danger';
        error_log("Користувач не знайдений: username=$username");
    }
    $stmt->close();
}
?>

<div class="login-form">
    <h2>Вхід в систему</h2>
    
    <form method="post" action="">
        <div class="form-group">
            <label for="username">Ім'я користувача*</label>
            <input type="text" id="username" name="username" class="form-control" required aria-required="true">
        </div>
        
        <div class="form-group">
            <label for="password">Пароль*</label>
            <input type="password" id="password" name="password" class="form-control" required aria-required="true">
        </div>
        
        <button type="submit" class="btn">Увійти</button>
    </form>
    
    <p>Ще не зареєстровані? <a href="index.php?page=register">Створити акаунт</a></p>
    <p>Забули пароль? <a href="index.php?page=change_password">Відновити пароль</a></p>
    
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['message_type']) ?>">
            <?= htmlspecialchars($_SESSION['message']) ?>
        </div>
        <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
    <?php endif; ?>
</div>