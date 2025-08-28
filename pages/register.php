<?php
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($conn, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $email = sanitize($conn, $_POST['email']);
    $full_name = sanitize($conn, $_POST['full_name']);
    $phone = sanitize($conn, $_POST['phone']);
    $user_type = sanitize($conn, $_POST['user_type']);
    
    // Перевірка наявності користувача
    $check_query = "SELECT * FROM users WHERE username = ? OR email = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    $check_result = $stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $_SESSION['message'] = "Користувач з таким ім'ям або email вже існує";
        $_SESSION['message_type'] = 'danger';
    } else {
        // Додавання користувача
        $query = "INSERT INTO users (username, password, email, user_type, full_name, phone, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssssss", $username, $password, $email, $user_type, $full_name, $phone);
        
        if ($stmt->execute()) {
            $user_id = $conn->insert_id;
            
            // Додаткові дані для кандидата або роботодавця
            if ($user_type == 'candidate') {
                $birth_date = !empty($_POST['birth_date']) ? sanitize($conn, $_POST['birth_date']) : null;
                $summary = !empty($_POST['summary']) ? sanitize($conn, $_POST['summary']) : null;
                
                // Додавання кандидата навіть якщо дані відсутні
                $query = "INSERT INTO candidates (user_id, birth_date, summary) 
                          VALUES (?, ?, ?)";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("iss", $user_id, $birth_date, $summary);
                $stmt->execute();
                $stmt->close();

                // Додавання освіти (опціонально)
                if (!empty($_POST['institution_name'])) {
                    $institution_name = sanitize($conn, $_POST['institution_name']);
                    $degree = sanitize($conn, $_POST['degree']);
                    $major = sanitize($conn, $_POST['major']);
                    $start_date = !empty($_POST['start_date']) ? sanitize($conn, $_POST['start_date']) : null;
                    $end_date = !empty($_POST['end_date']) ? sanitize($conn, $_POST['end_date']) : null;
                    $description = !empty($_POST['description']) ? sanitize($conn, $_POST['description']) : null;
                    
                    $query = "INSERT INTO educations (candidate_id, institution_name, degree, major, start_date, end_date, description) 
                              VALUES (?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($query);
                    $stmt->bind_param("issssss", $user_id, $institution_name, $degree, $major, $start_date, $end_date, $description);
                    $stmt->execute();
                    $stmt->close();
                }

                // Додавання досвіду роботи (опціонально)
                if (!empty($_POST['company_name'])) {
                    $company_name = sanitize($conn, $_POST['company_name']);
                    $position = sanitize($conn, $_POST['position']);
                    $start_date = !empty($_POST['work_start_date']) ? sanitize($conn, $_POST['work_start_date']) : null;
                    $end_date = !empty($_POST['work_end_date']) ? sanitize($conn, $_POST['work_end_date']) : null;
                    $responsibilities = !empty($_POST['responsibilities']) ? sanitize($conn, $_POST['responsibilities']) : null;
                    
                    $query = "INSERT INTO work_experiences (candidate_id, company_name, position, start_date, end_date, responsibilities) 
                              VALUES (?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($query);
                    $stmt->bind_param("isssss", $user_id, $company_name, $position, $start_date, $end_date, $responsibilities);
                    $stmt->execute();
                    $stmt->close();
                }
            } elseif ($user_type == 'employer') {
                $company_name = sanitize($conn, $_POST['company_name']);
                $company_description = sanitize($conn, $_POST['company_description']);
                $company_address = sanitize($conn, $_POST['company_address']);
                $company_website = sanitize($conn, $_POST['company_website']);
                
                $query = "INSERT INTO employers (user_id, company_name, company_description, company_address, company_website) 
                          VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("issss", $user_id, $company_name, $company_description, $company_address, $company_website);
                $stmt->execute();
                $stmt->close();
            }
            
            $_SESSION['message'] = "Реєстрація успішна! Тепер ви можете увійти.";
            $_SESSION['message_type'] = 'success';
            header("Location: index.php?page=login");
            exit();
        } else {
            $_SESSION['message'] = "Помилка реєстрації: " . $conn->error;
            $_SESSION['message_type'] = 'danger';
        }
    }
    $stmt->close();
}

$user_type = isset($_GET['type']) ? sanitize($conn, $_GET['type']) : 'candidate';
?>

<div class="register-form">
    <h2><?= $user_type == 'candidate' ? 'Реєстрація кандидата' : 'Реєстрація роботодавця' ?></h2>
    
    <form method="post" action="">
        <input type="hidden" name="user_type" value="<?= $user_type ?>">
        
        <div class="form-group">
            <label for="username">Ім'я користувача*</label>
            <input type="text" id="username" name="username" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label for="password">Пароль*</label>
            <input type="password" id="password" name="password" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label for="email">Email*</label>
            <input type="email" id="email" name="email" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label for="full_name">Повне ім'я*</label>
            <input type="text" id="full_name" name="full_name" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label for="phone">Телефон</label>
            <input type="text" id="phone" name="phone" class="form-control">
        </div>
        
        <?php if ($user_type == 'candidate'): ?>
            <div class="form-group">
                <label for="birth_date">Дата народження</label>
                <input type="date" id="birth_date" name="birth_date" class="form-control">
            </div>
            
            <div class="form-group">
                <label for="summary">Короткий опис (summary)</label>
                <textarea id="summary" name="summary" class="form-control" rows="3"></textarea>
            </div>
            
            <h3>Освіта (опціонально)</h3>
            <div class="form-group">
                <label for="institution_name">Назва закладу</label>
                <input type="text" id="institution_name" name="institution_name" class="form-control">
            </div>
            <div class="form-group">
                <label for="degree">Ступінь</label>
                <input type="text" id="degree" name="degree" class="form-control">
            </div>
            <div class="form-group">
                <label for="major">Спеціальність</label>
                <input type="text" id="major" name="major" class="form-control">
            </div>
            <div class="form-group">
                <label for="start_date">Дата початку</label>
                <input type="date" id="start_date" name="start_date" class="form-control">
            </div>
            <div class="form-group">
                <label for="end_date">Дата завершення</label>
                <input type="date" id="end_date" name="end_date" class="form-control">
            </div>
            <div class="form-group">
                <label for="description">Опис</label>
                <textarea id="description" name="description" class="form-control" rows="3"></textarea>
            </div>
            
            <h3>Досвід роботи (опціонально)</h3>
            <div class="form-group">
                <label for="company_name">Назва компанії</label>
                <input type="text" id="company_name" name="company_name" class="form-control">
            </div>
            <div class="form-group">
                <label for="position">Посада</label>
                <input type="text" id="position" name="position" class="form-control">
            </div>
            <div class="form-group">
                <label for="work_start_date">Дата початку</label>
                <input type="date" id="work_start_date" name="work_start_date" class="form-control">
            </div>
            <div class="form-group">
                <label for="work_end_date">Дата завершення</label>
                <input type="date" id="work_end_date" name="work_end_date" class="form-control">
            </div>
            <div class="form-group">
                <label for="responsibilities">Обов'язки</label>
                <textarea id="responsibilities" name="responsibilities" class="form-control" rows="3"></textarea>
            </div>
        <?php else: ?>
            <div class="form-group">
                <label for="company_name">Назва компанії*</label>
                <input type="text" id="company_name" name="company_name" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="company_description">Опис компанії</label>
                <textarea id="company_description" name="company_description" class="form-control" rows="3"></textarea>
            </div>
            
            <div class="form-group">
                <label for="company_address">Адреса компанії</label>
                <input type="text" id="company_address" name="company_address" class="form-control">
            </div>
            
            <div class="form-group">
                <label for="company_website">Вебсайт компанії</label>
                <input type="url" id="company_website" name="company_website" class="form-control">
            </div>
        <?php endif; ?>
        
        <button type="submit" class="btn">Зареєструватися</button>
    </form>
    
    <p>Вже зареєстровані? <a href="index.php?page=login">Увійти</a></p>
</div>