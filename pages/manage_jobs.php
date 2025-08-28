<?php
// Перевірка авторизації
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'employer') {
    header("Location: index.php?page=dashboard");
    exit();
}

// Отримання ID роботодавця
$user_id = $_SESSION['user_id'];
$query = "SELECT id FROM employers WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$employer = $result->fetch_assoc();
$employer_id = $employer['id'];
$stmt->close();

// Отримання вакансій роботодавця
$query = "SELECT v.*, p.title 
          FROM vacancies v 
          JOIN positions p ON v.position_id = p.id 
          WHERE v.employer_id = ? 
          ORDER BY v.posted_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $employer_id);
$stmt->execute();
$vacancies = $stmt->get_result();
$stmt->close();

// Обробка зміни статусу вакансії
if (isset($_GET['action']) && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $vacancy_id = (int)sanitize($conn, $_GET['id']);
    $action = sanitize($conn, $_GET['action']);
    
    // Перевірка, що вакансія належить цьому роботодавцю
    $check_query = "SELECT * FROM vacancies WHERE id = ? AND employer_id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("ii", $vacancy_id, $employer_id);
    $stmt->execute();
    $check_result = $stmt->get_result();
    $stmt->close();
    
    if ($check_result->num_rows == 1) {
        $new_status = '';
        
        if ($action == 'activate') {
            $new_status = 'active';
        } elseif ($action == 'deactivate') {
            $new_status = 'inactive';
        } elseif ($action == 'close') {
            $new_status = 'filled';
        }
        
        if (!empty($new_status)) {
            $update_query = "UPDATE vacancies SET status = ? WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("si", $new_status, $vacancy_id);
            if ($stmt->execute()) {
                $_SESSION['message'] = "Статус вакансії успішно оновлено!";
                $_SESSION['message_type'] = 'success';
            } else {
                $_SESSION['message'] = "Помилка при оновленні статусу: " . $conn->error;
                $_SESSION['message_type'] = 'danger';
            }
            $stmt->close();
        }
    }
    
    header("Location: index.php?page=manage_vacancies");
    exit();
}
?>

<div class="manage-vacancies">
    <h2>Управління вакансіями</h2>
    
    <div class="actions">
        <a href="index.php?page=post_job" class="btn">Створити нову вакансію</a>
    </div>
    
    <div class="vacancies-list">
        <?php if ($vacancies->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Назва</th>
                        <th>Статус</th>
                        <th>Дата публікації</th>
                        <th>Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($vacancy = $vacancies->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($vacancy['title']) ?></td>
                            <td>
                                <span class="status-badge <?= strtolower($vacancy['status']) ?>">
                                    <?= $vacancy['status'] == 'active' ? 'Активна' : 
                                       ($vacancy['status'] == 'inactive' ? 'Неактивна' : 'Закрита') ?>
                                </span>
                            </td>
                            <td><?= date('d.m.Y', strtotime($vacancy['posted_at'])) ?></td>
                            <td class="actions">
                                <a href="index.php?page=job_details&id=<?= $vacancy['id'] ?>" class="btn">Перегляд</a>
                                <a href="index.php?page=edit_job&id=<?= $vacancy['id'] ?>" class="btn">Редагувати</a>
                                
                                <?php if ($vacancy['status'] != 'active'): ?>
                                    <a href="index.php?page=manage_vacancies&action=activate&id=<?= $vacancy['id'] ?>" class="btn">Активувати</a>
                                <?php endif; ?>
                                
                                <?php if ($vacancy['status'] != 'inactive'): ?>
                                    <a href="index.php?page=manage_vacancies&action=deactivate&id=<?= $vacancy['id'] ?>" class="btn">Деактивувати</a>
                                <?php endif; ?>
                                
                                <?php if ($vacancy['status'] != 'filled'): ?>
                                    <a href="index.php?page=manage_vacancies&action=close&id=<?= $vacancy['id'] ?>" class="btn">Закрити</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>У вас ще немає вакансій. <a href="index.php?page=post_job">Створіть першу вакансію</a>.</p>
        <?php endif; ?>
    </div>
</div>