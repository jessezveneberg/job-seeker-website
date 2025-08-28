// Функція для підтвердження дій
function confirmAction(message) {
    return confirm(message);
}

// Обробник для кнопок видалення
document.addEventListener('DOMContentLoaded', function() {
    const deleteButtons = document.querySelectorAll('.delete-btn');
    
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirmAction('Ви впевнені, що хочете видалити цей запис?')) {
                e.preventDefault();
            }
        });
    });

    // Валідація форм, включаючи перевірку дати
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const requiredFields = form.querySelectorAll('[required]');
            const hireDateField = form.querySelector('#hire_date');
            const terminationDateField = form.querySelector('#termination_date');

            // Перевірка обов'язкових полів
            requiredFields.forEach(field => {
                if (field.value.trim() === '') {
                    isValid = false;
                    field.style.borderColor = 'red';
                } else {
                    field.style.borderColor = '';
                }
            });

            // Специфічна валідація для дати
            if (hireDateField && !validateDate(hireDateField.value)) {
                isValid = false;
                hireDateField.style.borderColor = 'red';
                alert('Некоректний формат дати прийняття. Використовуйте РРРР-ММ-ДД (наприклад, 2025-06-08).');
            } else {
                hireDateField.style.borderColor = '';
            }

            if (terminationDateField && terminationDateField.value && !validateDate(terminationDateField.value)) {
                isValid = false;
                terminationDateField.style.borderColor = 'red';
                alert('Некоректний формат дати звільнення. Використовуйте РРРР-ММ-ДД.');
            } else {
                terminationDateField.style.borderColor = '';
            }

            if (!isValid) {
                e.preventDefault();
                return;
            }

            // Специфічна перевірка для cover_letter (якщо є)
            const coverLetter = form.querySelector('#cover_letter');
            if (coverLetter && !coverLetter.value.trim()) {
                e.preventDefault();
                alert('Будь ласка, напишіть супровідний лист');
                return;
            }
        });
    });

    // Функціонал для пошуку
    const searchForms = document.querySelectorAll('.search-form');
    searchForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const inputs = form.querySelectorAll('input, select');
            let isEmpty = true;
            
            inputs.forEach(input => {
                if (input.value.trim() !== '') {
                    isEmpty = false;
                }
            });
            
            if (isEmpty) {
                e.preventDefault();
                alert('Будь ласка, введіть хоча б один критерій пошуку');
            }
        });
    });
});

// Функція валідації дати
function validateDate(dateStr) {
    if (!dateStr) return false;
    const regex = /^\d{4}-\d{2}-\d{2}$/;
    if (!regex.test(dateStr)) return false;
    const date = new Date(dateStr);
    return date instanceof Date && !isNaN(date) && dateStr === date.toISOString().split('T')[0];
}

// Функція для AJAX-запитів
function makeAjaxRequest(url, method, data, callback) {
    const xhr = new XMLHttpRequest();
    xhr.open(method, url, true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                callback(xhr.responseText);
            } else {
                console.error('Помилка AJAX-запиту: ' + xhr.status);
            }
        }
    };
    
    xhr.send(data);
}

// Динамічне завантаження контенту
function loadContent(url, containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    container.innerHTML = '<p>Завантаження...</p>';
    
    makeAjaxRequest(url, 'GET', null, function(response) {
        container.innerHTML = response;
    });
}