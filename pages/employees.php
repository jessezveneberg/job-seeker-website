<?php
// Перевірка авторизації
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'employer') {
    header("Location: index.php?page=dashboard");
    exit();
}

// Отримання ID роботодавця
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT id FROM employers WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$employer = $stmt->get_result()->fetch_assoc();
$employer_id = $employer['id'];
$stmt->close();

// Отримання списку співробітників
$stmt = $conn->prepare("SELECT e.*, c.id AS candidate_id, u.full_name AS employee_name, p.title AS position_title
                       FROM employees e
                       JOIN candidates c ON e.candidate_id = c.id
                       JOIN users u ON c.user_id = u.id
                       JOIN positions p ON e.position_id = p.id
                       WHERE e.employer_id = ?
                       ORDER BY e.hire_date DESC");
$stmt->bind_param("i", $employer_id);
$stmt->execute();
$employees = $stmt->get_result();
$stmt->close();

// Обробка видалення
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM employees WHERE id = ? AND employer_id = ?");
    $stmt->bind_param("ii", $delete_id, $employer_id);
    $stmt->execute();
    $stmt->close();
    header("Location: index.php?page=employees");
    exit();
}

// Обробка встановлення дати звільнення
if (isset($_GET['terminate']) && is_numeric($_GET['terminate'])) {
    $terminate_id = (int)$_GET['terminate'];
    $termination_date = date('Y-m-d'); // Поточна дата
    $stmt = $conn->prepare("UPDATE employees SET termination_date = ? WHERE id = ? AND employer_id = ?");
    $stmt->bind_param("sii", $termination_date, $terminate_id, $employer_id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "Дата звільнення встановлена!";
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = "Помилка при встановленні дати звільнення: " . $conn->error;
        $_SESSION['message_type'] = 'danger';
    }
    $stmt->close();
    header("Location: index.php?page=employees");
    exit();
}

// Обробка відновлення співробітника
if (isset($_GET['restore']) && is_numeric($_GET['restore'])) {
    $restore_id = (int)$_GET['restore'];
    $stmt = $conn->prepare("UPDATE employees SET termination_date = NULL WHERE id = ? AND employer_id = ?");
    $stmt->bind_param("ii", $restore_id, $employer_id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "Співробітник відновлений!";
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = "Помилка при відновленні: " . $conn->error;
        $_SESSION['message_type'] = 'danger';
    }
    $stmt->close();
    header("Location: index.php?page=employees");
    exit();
}

// Обробка редагування/додавання
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$employee_data = ['candidate_id' => '', 'position_id' => '', 'hire_date' => '', 'termination_date' => '', 'salary' => ''];
$disable_hire_date = true; // Блокувати редагування hire_date завжди

if ($edit_id) {
    $stmt = $conn->prepare("SELECT e.* FROM employees e WHERE e.id = ? AND e.employer_id = ?");
    $stmt->bind_param("ii", $edit_id, $employer_id);
    $stmt->execute();
    $employee_data = $stmt->get_result()->fetch_assoc() ?: $employee_data;
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $candidate_id = (int)$_POST['candidate_id'];
    $position_id = (int)$_POST['position_id'];
    $hire_date = $employee_data['hire_date'] ?? date('Y-m-d'); // Використовувати існуючу дату або поточну для нового запису
    $termination_date = $employee_data['termination_date'] ?: null; // Зміна лише через кнопку
    $salary = sanitize($conn, $_POST['salary']);

    if (empty($hire_date)) {
        $_SESSION['message'] = "Дата прийняття є обов'язковою.";
        $_SESSION['message_type'] = 'danger';
    } else {
        if ($edit_id) {
            $stmt = $conn->prepare("UPDATE employees SET candidate_id = ?, position_id = ?, salary = ? WHERE id = ? AND employer_id = ?");
            $stmt->bind_param("iiisi", $candidate_id, $position_id, $salary, $edit_id, $employer_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO employees (employer_id, candidate_id, position_id, hire_date, termination_date, salary) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iiiiss", $employer_id, $candidate_id, $position_id, $hire_date, $termination_date, $salary);
        }

        if ($stmt->execute()) {
            $_SESSION['message'] = "Співробітник " . ($edit_id ? 'оновлено' : 'додано') . " успішно!";
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = "Помилка: " . $conn->error;
            $_SESSION['message_type'] = 'danger';
        }
        $stmt->close();
    }

    if (isset($_SESSION['message'])) {
        header("Location: index.php?page=employees");
        exit();
    }
}

// Отримання списку кандидатів і позицій
$candidates = $conn->query("SELECT c.id, u.full_name FROM candidates c JOIN users u ON c.user_id = u.id");
$positions = $conn->query("SELECT id, title FROM positions");
?>

<div class="manage-employees-page">
    <h2>Управління співробітниками</h2>
    
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?= $_SESSION['message_type'] ?>"><?= htmlspecialchars($_SESSION['message']) ?></div>
        <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
    <?php endif; ?>
    
    <form method="post" action="" class="employee-form">
        <input type="hidden" name="edit_id" value="<?= $edit_id ?>">
        
        <div class="form-group">
            <label for="candidate_id">Співробітник (Кандидат)*</label>
            <select id="candidate_id" name="candidate_id" class="form-control" required>
                <?php while ($cand = $candidates->fetch_assoc()): ?>
                    <option value="<?= $cand['id'] ?>" <?= $employee_data['candidate_id'] == $cand['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cand['full_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="position_id">Посада*</label>
            <select id="position_id" name="position_id" class="form-control" required>
                <?php while ($pos = $positions->fetch_assoc()): ?>
                    <option value="<?= $pos['id'] ?>" <?= $employee_data['position_id'] == $pos['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($pos['title']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="hire_date">Дата прийняття*</label>
            <input type="date" id="hire_date" name="hire_date" class="form-control" 
                   value="<?= htmlspecialchars($employee_data['hire_date'] ?? date('Y-m-d')) ?>" 
                   disabled>
        </div>
        
        <div class="form-group">
            <label>Дата звільнення</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($employee_data['termination_date'] ?? 'Не вказано') ?>" disabled>
        
        </div>
        
        <div class="form-group">
            <label for="salary">Зарплата*</label>
            <input type="text" id="salary" name="salary" class="form-control" 
                   value="<?= htmlspecialchars($employee_data['salary'] ?? '') ?>" required>
        </div>
        
        <button type="submit" class="btn"><?= $edit_id ? 'Оновити' : 'Додати' ?></button>
        <a href="index.php?page=manage_vacancies" class="btn">Повернутися</a>
    </form>
    
    <h3>Список співробітників</h3>
    <table class="employees-table">
        <thead>
            <tr>
                <th>Ім'я</th>
                <th>Посада</th>
                <th>Дата прийняття</th>
                <th>Дата звільнення</th>
                <th>Зарплата</th>
                <th>Дії</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($employee = $employees->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($employee['employee_name']) ?></td>
                    <td><?= htmlspecialchars($employee['position_title']) ?></td>
                    <td><?= date('d/m/Y', strtotime($employee['hire_date'])) ?></td>
                    <td><?= $employee['termination_date'] ? date('d/m/Y', strtotime($employee['termination_date'])) : 'Не вказано' ?></td>
                    <td><?= htmlspecialchars($employee['salary'] ?? 'Не вказано') ?></td>
                    <td>
                        <a href="index.php?page=employees&edit=<?= $employee['id'] ?>" class="btn">Редагувати</a>
                        <a href="index.php?page=employees&delete=<?= $employee['id'] ?>" class="btn delete-btn" onclick="return confirm('Ви впевнені?');">Видалити</a>
                        <?php if (!$employee['termination_date']): ?>
                            <a href="index.php?page=employees&terminate=<?= $employee['id'] ?>" class="btn" onclick="return confirm('Ви впевнені, що хочете звільнити?');">Звільнити</a>
                        <?php else: ?>
                            <a href="index.php?page=employees&restore=<?= $employee['id'] ?>" class="btn" onclick="return confirm('Ви впевнені, що хочете відновити?');">Відновити</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>