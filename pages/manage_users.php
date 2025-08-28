<?php
// Перевірка авторизації
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin') {
    header("Location: index.php?page=dashboard");
    exit();
}

$user_id = $_SESSION['user_id'];

// Отримання списку користувачів
$query = "SELECT id, username, full_name, email, user_type, phone, created_at FROM users ORDER BY created_at DESC";
$users = $conn->query($query);

// Обробка видалення
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $query = "DELETE FROM users WHERE id = ? AND id != ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $delete_id, $user_id); // Захист від видалення адміністратора
    $stmt->execute();
    $stmt->close();
    header("Location: index.php?page=manage_users");
    exit();
}

// Обробка редагування/додавання
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$user_data = ['username' => '', 'full_name' => '', 'email' => '', 'user_type' => 'candidate', 'phone' => ''];

if ($edit_id) {
    $query = "SELECT username, full_name, email, user_type, phone FROM users WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $user_data = $stmt->get_result()->fetch_assoc() ?: $user_data;
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($conn, $_POST['username']);
    $full_name = sanitize($conn, $_POST['full_name']);
    $email = sanitize($conn, $_POST['email']);
    $user_type = sanitize($conn, $_POST['user_type']);
    $phone = sanitize($conn, $_POST['phone']);
    $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_BCRYPT) : null;

    if (isset($_POST['edit_id']) && $_POST['edit_id']) {
        $edit_id = (int)$_POST['edit_id'];
        $query = "UPDATE users SET username = ?, full_name = ?, email = ?, user_type = ?, phone = ? WHERE id = ? AND id != ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssssii", $username, $full_name, $email, $user_type, $phone, $edit_id, $user_id);
        if ($password) {
            $query = "UPDATE users SET username = ?, full_name = ?, email = ?, user_type = ?, phone = ?, password = ? WHERE id = ? AND id != ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("sssssii", $username, $full_name, $email, $user_type, $phone, $password, $edit_id, $user_id);
        }
    } else {
        $query = "INSERT INTO users (username, full_name, email, user_type, phone, password, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssssss", $username, $full_name, $email, $user_type, $phone, $password);
    }

    if ($stmt->execute()) {
        $_SESSION['message'] = "Користувач " . ($edit_id ? 'оновлено' : 'додано') . " успішно!";
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = "Помилка: " . $conn->error;
        $_SESSION['message_type'] = 'danger';
    }
    $stmt->close();
    header("Location: index.php?page=manage_users");
    exit();
}
?>

<div class="manage-users-page">
    <h2>Керування користувачами</h2>
    
    <form method="post" action="" class="user-form">
        <input type="hidden" name="edit_id" value="<?= $edit_id ?>">
        
        <div class="form-group">
            <label for="username">Ім'я користувача*</label>
            <input type="text" id="username" name="username" class="form-control" value="<?= htmlspecialchars($user_data['username']) ?>" required>
        </div>
        
        <div class="form-group">
            <label for="full_name">Повне ім'я*</label>
            <input type="text" id="full_name" name="full_name" class="form-control" value="<?= htmlspecialchars($user_data['full_name']) ?>" required>
        </div>
        
        <div class="form-group">
            <label for="email">Email*</label>
            <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($user_data['email']) ?>" required>
        </div>
        
        <div class="form-group">
            <label for="user_type">Тип користувача*</label>
            <select id="user_type" name="user_type" class="form-control" required>
                <option value="candidate" <?= $user_data['user_type'] == 'candidate' ? 'selected' : '' ?>>Кандидат</option>
                <option value="employer" <?= $user_data['user_type'] == 'employer' ? 'selected' : '' ?>>Роботодавець</option>
                <option value="admin" <?= $user_data['user_type'] == 'admin' ? 'selected' : '' ?>>Адміністратор</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="phone">Телефон</label>
            <input type="text" id="phone" name="phone" class="form-control" value="<?= htmlspecialchars($user_data['phone'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label for="password">Пароль (залиште порожнім, якщо не змінюєте)</label>
            <input type="password" id="password" name="password" class="form-control">
        </div>
        
        <button type="submit" class="btn"><?= $edit_id ? 'Оновити' : 'Додати' ?></button>
        <a href="index.php?page=admin" class="btn">Повернутися</a>
    </form>
    
    <h3>Список користувачів</h3>
    <table class="users-table">
        <thead>
            <tr>
                <th>Ім'я</th>
                <th>Email</th>
                <th>Тип</th>
                <th>Телефон</th>
                <th>Дата реєстрації</th>
                <th>Дії</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($user = $users->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($user['full_name'] ?? 'Не вказано') ?></td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                    <td><?= htmlspecialchars($user['user_type']) ?></td>
                    <td><?= htmlspecialchars($user['phone'] ?? 'Не вказано') ?></td>
                    <td><?= date('d.m.Y', strtotime($user['created_at'])) ?></td>
                    <td>
                        <a href="index.php?page=manage_users&edit=<?= $user['id'] ?>" class="btn">Редагувати</a>
                        <a href="index.php?page=manage_users&delete=<?= $user['id'] ?>" class="btn delete-btn" onclick="return confirm('Ви впевнені?');">Видалити</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>