<?php

defined('Just') OR exit;

final class LaunchFieldError extends RuntimeException {
    public function __construct(public readonly string $field, string $message) {
        parent::__construct($message);
    }
}

function launch_db_input(array $input): array {
    $host = launch_clean($input['db_host'] ?? '', 120);
    [$address, $port] = site_db_host_parts($host);
    if ($host === '' || $port < 1 || $port > 65535 ||
        (!preg_match('/^[A-Za-z0-9._-]+$/D', $address) && !filter_var($address, FILTER_VALIDATE_IP))) {
        throw new LaunchFieldError('db_host', (tr('Укажите имя хоста или IP-адрес MySQL и, если нужен, порт.')));
    }
    $name = trim((string)($input['db_name'] ?? ''));
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $name)) {
        throw new LaunchFieldError('db_name', (tr('Используйте до 64 латинских букв, цифр и знаков подчёркивания.')));
    }
    $user = launch_clean($input['db_user'] ?? '', 120);
    if ($user === '') {
        throw new LaunchFieldError('db_user', (tr('Укажите пользователя MySQL.')));
    }
    $prefix = trim((string)($input['db_prefix'] ?? ''));
    if (!preg_match('/^[A-Za-z0-9_]{1,50}$/D', $prefix)) {
        throw new LaunchFieldError('db_prefix', (tr('Используйте до 50 латинских букв, цифр и знаков подчёркивания.')));
    }
    return [$host, $name, $user, (string)($input['db_pass'] ?? ''), $prefix];
}

function launch_open_mysql(string $host, string $user, string $password): mysqli {
    if (!extension_loaded('mysqli')) {
        throw new RuntimeException((tr('На сервере не включено расширение PHP mysqli.')));
    }
    try {
        return launch_connect_mysql($host, $user, $password);
    } catch (RuntimeException $error) {
        if (in_array($error->getCode(), [1045, 1698], true)) {
            throw new LaunchFieldError('db_pass', (tr('MySQL отклонил вход. Проверьте пользователя и пароль.')));
        }
        throw new LaunchFieldError('db_host', (tr('Не удалось подключиться к MySQL. Проверьте адрес, порт и доступность сервера.')));
    }
}

function launch_select_database(mysqli $connection, string $name): bool {
    if (@mysqli_select_db($connection, $name)) {
        return true;
    }
    if (mysqli_errno($connection) === 1049) {
        return false;
    }
    throw new LaunchFieldError('db_name', (tr('Не удалось открыть базу. Проверьте название и права пользователя MySQL.')));
}

function launch_check_namespace(LaunchInstallerDb $db, string $prefix): void {
    $namespace = $db->safesql(strtolower($prefix) . '_');
    $length = strlen($prefix) + 1;
    try {
        $existing = $db->super_query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND LEFT(LOWER(TABLE_NAME), {$length}) = '{$namespace}' LIMIT 1");
    } catch (RuntimeException $error) {
        throw new LaunchFieldError('db_name', (tr('Не удалось проверить таблицы. Проверьте права пользователя MySQL.')));
    }
    if ($existing) {
        throw new LaunchFieldError('db_prefix', (tr('Этот префикс уже используется. Выберите другой префикс или пустую базу.')));
    }
}

function launch_check_connection(array $input): array {
    [$host, $name, $user, $password, $prefix] = launch_db_input($input);
    $connection = launch_open_mysql($host, $user, $password);
    try {
        $exists = launch_select_database($connection, $name);
        if ($exists) {
            launch_check_namespace(new LaunchInstallerDb($connection), $prefix);
        }
    } finally {
        mysqli_close($connection);
    }
    return [
        'status' => 'success',
        'message' => $exists
            ? (tr('Подключение работает, префикс свободен. Записи в базу не было.'))
            : (tr('Подключение работает. Базы пока нет: при запуске потребуются права на её создание.')),
    ];
}

function launch_form_token(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $token = $_SESSION['launch_form_token'] ??= bin2hex(random_bytes(32));
    session_write_close();
    return $token;
}
