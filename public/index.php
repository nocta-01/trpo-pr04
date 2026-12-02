<?php

declare(strict_types=1);

// Включаем ошибки только для локальной разработки (п. 15)
ini_set('display_errors', '1');
error_reporting(E_ALL);

// Подключение функций (п. 12)
require_once __DIR__ . '/../src/functions.php';

// Переменные и дата (п. 3, 4)
$appVersion = '1.0.0';
$currentDate = date('d.m.Y H:i');
$appTitle = 'Управление сотрудниками';

// Загрузка данных из CSV (п. 5, 6)
$csvPath = __DIR__ . '/../data/employees.csv';
$rawEmployees = loadEmployees($csvPath);
$employees = array_map('normalizeEmployee', $rawEmployees);

// Инициализация переменных формы
$formData = [
    'name' => '',
    'email' => '',
    'department' => '',
    'experience' => '',
];
$errors = [];
$successMessage = '';

// Обработка POST запроса (п. 7, 8, 9, 10)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Нормализация (null coalescing + trim)
    $formData['name'] = trim((string) ($_POST['name'] ?? ''));
    $formData['email'] = trim((string) ($_POST['email'] ?? ''));
    $formData['department'] = trim((string) ($_POST['department'] ?? ''));
    $formData['experience'] = trim((string) ($_POST['experience'] ?? ''));

    // Подготовка данных для валидации
    $candidate = [
        'name' => $formData['name'],
        'email' => $formData['email'],
        'department' => $formData['department'],
        // Если пусто, ставим -1, чтобы сработала ошибка валидации
        'experience' => $formData['experience'] === '' ? -1 : (int) $formData['experience'],
    ];

    $errors = validateEmployee($candidate);

    if (empty($errors)) {
        $successMessage = 'Данные успешно прошли валидацию!';
        // Здесь можно было бы сохранить в БД, но по заданию достаточно вывода
    }
}

// Обработка GET фильтра (п. 13)
$filterDepartment = trim((string) ($_GET['department'] ?? ''));
$filteredEmployees = $employees;

if ($filterDepartment !== '') {
    $filteredEmployees = array_filter($employees, function ($emp) use ($filterDepartment) {
        return $emp['department'] === $filterDepartment;
    });
}

// Сбор уникальных отделов для выпадающего списка
$departments = array_unique(array_column($employees, 'department'));
sort($departments);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($appTitle) ?></title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; line-height: 1.6; margin: 0; padding: 20px; background: #f4f6f8; color: #333; }
        header { background: #1a202c; color: white; padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; display: flex; justify-content: space-between; }
        main { max-width: 900px; margin: 0 auto; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; }
        input[type="text"], input[type="email"], input[type="number"], select { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { background: #3182ce; color: white; border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer; }
        button:hover { background: #2b6cb0; }
        .error-text { color: #e53e3e; font-size: 0.9em; margin-top: 5px; }
        .errors-list { background: #fff5f5; border-left: 4px solid #e53e3e; padding: 10px; margin-bottom: 20px; list-style-type: none; }
        .success { background: #f0fff4; border-left: 4px solid #38a169; padding: 10px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { text-align: left; padding: 10px; border-bottom: 1px solid #e2e8f0; }
        th { background: #edf2f7; }
        .filter-form { display: flex; gap: 10px; align-items: flex-end; }
        .filter-form .form-group { flex-grow: 1; margin-bottom: 0; }
    </style>
</head>
<body>

<header>
    <div>
        <strong><?= e($appTitle) ?></strong> 
        <span style="font-size: 0.8em; opacity: 0.7;">v<?= e($appVersion) ?></span>
    </div>
    <div><?= e($currentDate) ?></div>
</header>

<main>
    <!-- Секция формы -->
    <section class="card" id="form-section">
        <h2>Добавить сотрудника</h2>

        <?php if ($successMessage): ?>
            <div class="success"><?= e($successMessage) ?></div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <ul class="errors-list">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="post" action="#form-section">
            <div class="form-group">
                <label for="name">Имя</label>
                <input type="text" id="name" name="name" value="<?= e($formData['name']) ?>">
                <?php if (isset($errors['name'])): ?>
                    <div class="error-text"><?= e($errors['name']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($formData['email']) ?>">
                <?php if (isset($errors['email'])): ?>
                    <div class="error-text"><?= e($errors['email']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="department">Отдел</label>
                <input type="text" id="department" name="department" value="<?= e($formData['department']) ?>">
                <?php if (isset($errors['department'])): ?>
                    <div class="error-text"><?= e($errors['department']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="experience">Опыт работы (лет)</label>
                <input type="number" id="experience" name="experience" value="<?= e($formData['experience']) ?>">
                <?php if (isset($errors['experience'])): ?>
                    <div class="error-text"><?= e($errors['experience']) ?></div>
                <?php endif; ?>
            </div>

            <button type="submit">Сохранить</button>
        </form>
    </section>

    <!-- Секция таблицы и фильтра -->
    <section class="card" id="schedule">
        <h2>Список сотрудников</h2>

        <form method="get" action="#schedule" class="filter-form">
            <div class="form-group">
                <label for="filter-department">Фильтр по отделу</label>
                <select name="department" id="filter-department">
                    <option value="">Все отделы</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= e($dept) ?>" <?= $dept === $filterDepartment ? 'selected' : '' ?>>
                            <?= e($dept) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit">Применить</button>
            <?php if ($filterDepartment !== ''): ?>
                <a href="?#schedule" style="margin-left: 10px; align-self: center;">Сбросить</a>
            <?php endif; ?>
        </form>

        <?php if (empty($filteredEmployees)): ?>
            <p style="margin-top: 20px; color: #718096;">Сотрудники не найдены.</p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Имя</th>
                    <th>Отдел</th>
                    <th>Опыт</th>
                    <th>Email</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($filteredEmployees as $employee): ?>
                    <tr>
                        <td><?= e((string) $employee['id']) ?></td>
                        <td><?= e($employee['name']) ?></td>
                        <td><?= e($employee['department']) ?></td>
                        <td><?= e((string) $employee['experience']) ?></td>
                        <td><?= e($employee['email']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</main>

</body>
</html>