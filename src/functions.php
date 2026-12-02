<?php

declare(strict_types=1);

/**
 * Безопасный вывод данных (экранирование HTML)
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function loadEmployees(string $filePath): array
{
    $employees = [];
    if (!is_file($filePath)) {
        return $employees;
    }

    $handle = fopen($filePath, 'rb');
    if ($handle === false) {
        return $employees;
    }

    // Обратите внимание на последний параметр: ',' — это символ экранирования (убирает красную ошибку)
    $headers = fgetcsv($handle, 1000, ';', '"', '\\');
    
    while (($row = fgetcsv($handle, 1000, ';', '"', '\\')) !== false) {
        // Проверка, что количество колонок совпадает
        if (count($row) !== count($headers)) {
            continue;
        }
        $employees[] = array_combine($headers, $row);
    }

    fclose($handle);
    return $employees;
}

/**
 * Нормализация данных (удаление пробелов, приведение типов)
 */
function normalizeEmployee(array $row): array
{
    return [
        // Если id нет, берем порядковый номер строки или ставим 1
        'id' => (int) ($row['id'] ?? $row[''] ?? 1), 
        'name' => trim((string) ($row['name'] ?? '')),
        'department' => trim((string) ($row['department'] ?? '')),
        'experience' => (int) ($row['experience'] ?? 0),
        'email' => trim((string) ($row['email'] ?? '')),
    ];
}

/**
 * Валидация данных формы
 */
function validateEmployee(array $data): array
{
    $errors = [];

    // Проверка имени (обязательность и длина)
    if ($data['name'] === '') {
        $errors['name'] = 'Укажите имя сотрудника.';
    } elseif (mb_strlen($data['name']) > 100) {
        $errors['name'] = 'Имя не должно превышать 100 символов.';
    }

    // Проверка email (валидность)
    if ($data['email'] === '') {
        $errors['email'] = 'Укажите email.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Некорректный формат email.';
    }

    // Проверка опыта (диапазон)
    if ($data['experience'] < 0) {
        $errors['experience'] = 'Опыт работы не может быть отрицательным.';
    } elseif ($data['experience'] > 50) {
        $errors['experience'] = 'Слишком большой опыт работы.';
    }

    // Проверка отдела
    if ($data['department'] === '') {
        $errors['department'] = 'Укажите отдел.';
    }

    return $errors;
}