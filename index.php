<?php
require_once 'config.php';

 
// Визначення сторінки для відображення
$page = isset($_GET['page']) ? sanitize($conn, $_GET['page']) : 'home';

// Список захищених сторінок (краще перенести в config.php)
$protected_pages = ['dashboard', 'profile', 'jobs', 'applications', 'interviews', 'admin', 'education', 'work_experience', 'employees'];
if (in_array($page, $protected_pages) && !isset($_SESSION['user_id'])) {
    header("Location: index.php?page=login");
    exit();
}

// Визначення типу користувача
$user_type = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : 'guest';

// Шлях до сторінки
$page_path = "pages/{$page}.php";
if (!file_exists($page_path)) {
    $page_path = "pages/404.php";
    $page = '404';
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Агентство працевлаштування - знайдіть роботу або найміть працівників">
    <meta name="keywords" content="пошук роботи, вакансії, працевлаштування, роботодавці">
    <title>Агентство працевлаштування</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header>
        <div class="container">
            <div id="branding">
                <h1><span class="highlight">Агентство</span> працевлаштування</h1>
            </div>
            <nav>
                <ul>
                    <li class="<?= ($page == 'home') ? 'current' : '' ?>"><a href="index.php?page=home">Головна</a></li>
                    
                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <li class="<?= ($page == 'login') ? 'current' : '' ?>"><a href="index.php?page=login">Увійти</a></li>
                        <li class="<?= ($page == 'register') ? 'current' : '' ?>"><a href="index.php?page=register">Реєстрація</a></li>
                    <?php else: ?>
                        <li class="<?= ($page == 'dashboard') ? 'current' : '' ?>"><a href="index.php?page=dashboard">Кабінет</a></li>
                        <li class="<?= ($page == 'profile') ? 'current' : '' ?>"><a href="index.php?page=profile">Профіль</a></li>
                        <?php if ($user_type == 'candidate'): ?>
                            <li class="<?= ($page == 'jobs') ? 'current' : '' ?>"><a href="index.php?page=jobs">Вакансії</a></li>
                            <li class="<?= ($page == 'applications') ? 'current' : '' ?>"><a href="index.php?page=applications">Мої заявки</a></li>
                            <li class="<?= ($page == 'education') ? 'current' : '' ?>"><a href="index.php?page=education">Освіта</a></li>
                            <li class="<?= ($page == 'work_experience') ? 'current' : '' ?>"><a href="index.php?page=work_experience">Досвід роботи</a></li>
                        <?php elseif ($user_type == 'employer'): ?>
                            <li class="<?= ($page == 'applications') ? 'current' : '' ?>"><a href="index.php?page=applications">Заявки</a></li>
                            <li class="<?= ($page == 'manage_jobs') ? 'current' : '' ?>"><a href="index.php?page=manage_jobs">Управління вакансіями</a></li>
                            <li class="<?= ($page == 'employees') ? 'current' : '' ?>"><a href="index.php?page=employees">Співробітники</a></li>
                        <?php elseif ($user_type == 'admin'): ?>
                            <li class="<?= ($page == 'admin') ? 'current' : '' ?>"><a href="index.php?page=admin">Адмінпанель</a></li>
                        <?php endif; ?>
                        <li><a href="index.php?page=logout">Вийти</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <?php
        // Відображення повідомлень
        if (isset($_SESSION['message'])) {
            echo '<div class="alert alert-' . htmlspecialchars($_SESSION['message_type']) . '">' . htmlspecialchars($_SESSION['message']) . '</div>';
            unset($_SESSION['message']);
            unset($_SESSION['message_type']);
        }
        
        // Підключення сторінки з обробкою помилок
        try {
            include $page_path;
        } catch (Exception $e) {
            echo '<div class="alert alert-error">Помилка завантаження сторінки: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        ?>
    </div>

    <footer>
        <div class="container">
            <p>Агентство працевлаштування © <?= date('Y') ?></p>
        </div>
    </footer>

    <script src="scripts.js"></script>
</body>
</html>