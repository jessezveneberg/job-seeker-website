<?php
// Перевірка авторизації
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?page=login");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Отримання поточних даних користувача
$query = "SELECT id, username, full_name, phone, email FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($user_type == 'candidate') {
    $query = "SELECT * FROM candidates WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $profile_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} elseif ($user_type == 'employer') {
    $query = "SELECT * FROM employers WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $profile_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Обробка форми оновлення
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = sanitize($conn, $_POST['full_name']);
    $phone = sanitize($conn, $_POST['phone']);
    $email = sanitize($conn, $_POST['email']);
    
    // Оновлення основних даних користувача
    $query = "UPDATE users SET full_name = ?, phone = ?, email = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssi", $full_name, $phone, $email, $user_id);
    
    if ($stmt->execute()) {
        // Оновлення додаткових даних в залежності від типу користувача
        if ($user_type == 'candidate') {
            $birth_date = !empty($_POST['birth_date']) ? sanitize($conn, $_POST['birth_date']) : null;
            $summary = !empty($_POST['summary']) ? sanitize($conn, $_POST['summary']) : null;
            
            $query = "UPDATE candidates SET birth_date = ?, summary = ? WHERE user_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ssi", $birth_date, $summary, $user_id);
            $stmt->execute();
            $stmt->close();
        } elseif ($user_type == 'employer') {
            $company_name = sanitize($conn, $_POST['company_name']);
            $company_description = sanitize($conn, $_POST['company_description']);
            $company_address = sanitize($conn, $_POST['company_address']);
            $company_website = sanitize($conn, $_POST['company_website']);
            
            $query = "UPDATE employers SET company_name = ?, company_description = ?, company_address = ?, company_website = ? WHERE user_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ssssi", $company_name, $company_description, $company_address, $company_website, $user_id);
            $stmt->execute();
            $stmt->close();
        }
        
        $_SESSION['message'] = "Профіль успішно оновлено!";
        $_SESSION['message_type'] = 'success';
        $_SESSION['full_name'] = $full_name;
        $_SESSION['email'] = $email; // Оновлення email у сесії, якщо змінено
        
        header("Location: index.php?page=profile");
        exit();
    } else {
        $_SESSION['message'] = "Помилка при оновленні профілю: " . $conn->error;
        $_SESSION['message_type'] = 'danger';
    }
    $stmt->close();
}
?>

<div class="profile-page">
    <h2>Редагування профілю</h2>
    
    <form method="post" action="">
        <div class="form-group">
            <label for="full_name">Повне ім'я*</label>
            <input type="text" id="full_name" name="full_name" class="form-control" 
                   value="<?= htmlspecialchars($user['full_name']) ?>" required>
        </div>
        
        <div class="form-group">
            <label for="email">Email*</label>
            <input type="email" id="email" name="email" class="form-control" 
                   value="<?= htmlspecialchars($user['email']) ?>" required>
        </div>
        
        <div class="form-group">
            <label for="phone">Телефон</label>
            <input type="text" id="phone" name="phone" class="form-control" 
                   value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
        </div>
        
        <?php if ($user_type == 'candidate'): ?>
            <div class="form-group">
                <label for="birth_date">Дата народження</label>
                <input type="date" id="birth_date" name="birth_date" class="form-control" 
                       value="<?= htmlspecialchars($profile_data['birth_date'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label for="summary">Короткий опис (summary)</label>
                <textarea id="summary" name="summary" class="form-control" rows="3"><?= htmlspecialchars($profile_data['summary'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Освіта</label>
                <p>Для додавання або редагування освіти перейдіть <a href="index.php?page=education">сюди</a>.</p>
            </div>
            
            <div class="form-group">
                <label>Досвід роботи</label>
                <p>Для додавання або редагування досвіду роботи перейдіть <a href="index.php?page=work_experience">сюди</a>.</p>
            </div>
            
        <?php elseif ($user_type == 'employer'): ?>
            <div class="form-group">
                <label for="company_name">Назва компанії*</label>
                <input type="text" id="company_name" name="company_name" class="form-control" 
                       value="<?= htmlspecialchars($profile_data['company_name'] ?? '') ?>" required>
            </div>
            
            <div class="form-group">
                <label for="company_description">Опис компанії</label>
                <textarea id="company_description" name="company_description" class="form-control" rows="5"><?= htmlspecialchars($profile_data['company_description'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="company_address">Адреса компанії</label>
                <input type="text" id="company_address" name="company_address" class="form-control" 
                       value="<?= htmlspecialchars($profile_data['company_address'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label for="company_website">Вебсайт компанії</label>
                <input type="url" id="company_website" name="company_website" class="form-control" 
                       value="<?= htmlspecialchars($profile_data['company_website'] ?? '') ?>">
            </div>
        <?php endif; ?>
        
        <button type="submit" class="btn">Зберегти зміни</button>
        <a href="index.php?page=dashboard" class="btn">Скасувати</a>
    </form>
    
    <div class="change-password">
        <h3>Зміна пароля</h3>
        <form method="post" action="index.php?page=change_password">
            <div class="form-group">
                <label for="current_password">Поточний пароль</label>
                <input type="password" id="current_password" name="current_password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="new_password">Новий пароль</label>
                <input type="password" id="new_password" name="new_password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Підтвердіть новий пароль</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
            </div>
            
            <button type="submit" class="btn">Змінити пароль</button>
        </form>
    </div>
</div>