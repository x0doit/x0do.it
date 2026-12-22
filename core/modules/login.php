<?php
/**
 * Author: github x0doit
 */

defined('Just') OR die('Hacking!');

$_TITLE = (tr('Вход и Регистрация |') . ' ') . site_name();

$act = isset($_GET['act']) ? htmlspecialchars($_GET['act'], ENT_QUOTES, 'UTF-8') : '';

// Обработка POST-запросов (авторизация / регистрация)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    if ($act === 'auth') {
        if ($_LOGIN) {
            echo json_encode(['status' => 'error', 'message' => (tr('Вы уже авторизованы!'))]);
            exit;
        }

        $email = textFilter($_POST['email'] ?? '', 150);
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            echo json_encode(['status' => 'error', 'message' => (tr('Заполните все поля!'))]);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => (tr('Некорректный формат E-mail!'))]);
            exit;
        }

        // Поиск пользователя
        $user = $db->super_query("SELECT * FROM `" . DBPREFIX . "_accounts` WHERE email = '{$db->safesql($email)}'");
        if ($user) {
            if (password_verify($password, $user['password'])) {
                if (intval($user['banned'] ?? 0) === 1) {
                    echo json_encode(['status' => 'error', 'message' => (tr('Аккаунт заблокирован администратором.'))]);
                    exit;
                }

                // Успешный вход
                $hid = bin2hex(random_bytes(32));
                
                // Обновляем хэш
                $db->query("UPDATE `" . DBPREFIX . "_accounts` SET hid = '{$hid}', online = '{$_TIME}', ip = '{$_IP}' WHERE user_id = '{$user['user_id']}'");

                session_regenerate_id(true);
                $_SESSION['user_id'] = intval($user['user_id']);
                set_cookie("user_id", intval($user['user_id']), 3600 * 24 * 30);
                set_cookie("hid", $hid, 3600 * 24 * 30);

                echo json_encode(['status' => 'success', 'redirect' => '/' . $user['alias']]);
                exit;
            } else {
                echo json_encode(['status' => 'error', 'message' => (tr('Неверный пароль!'))]);
                exit;
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => (tr('Пользователь с таким E-mail не найден!'))]);
            exit;
        }
    }

    if ($act === 'register') {
        if ($_LOGIN) {
            echo json_encode(['status' => 'error', 'message' => (tr('Вы уже авторизованы!'))]);
            exit;
        }

        $name = textFilter($_POST['name'] ?? '', 50);
        $lastname = textFilter($_POST['lastname'] ?? '', 50);
        $alias = strtolower(textFilter(ltrim($_POST['alias'] ?? '', '@'), 20));
        $email = textFilter($_POST['email'] ?? '', 150);
        $password = $_POST['password'] ?? '';

        // Проверки
        if (empty($name) || empty($lastname) || empty($alias) || empty($email) || empty($password)) {
            echo json_encode(['status' => 'error', 'message' => (tr('Все поля обязательны к заполнению!'))]);
            exit;
        }

        if (strlen($name) < 2) {
            echo json_encode(['status' => 'error', 'message' => (tr('Имя слишком короткое!'))]);
            exit;
        }

        if (strlen($lastname) < 2) {
            echo json_encode(['status' => 'error', 'message' => (tr('Фамилия слишком короткая!'))]);
            exit;
        }

        if (!preg_match('/^[a-z0-9_]{3,20}$/', $alias)) {
            echo json_encode(['status' => 'error', 'message' => (tr('Никнейм должен состоять из латиницы, цифр или знака подчеркивания (3-20 символов).'))]);
            exit;
        }

        if (!site_account_alias_allowed($alias)) {
            echo json_encode(['status' => 'error', 'message' => (tr('Этот никнейм зарезервирован системой!'))]);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => (tr('Некорректный формат E-mail!'))]);
            exit;
        }

        if (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            echo json_encode(['status' => 'error', 'message' => (tr('Пароль должен занимать от 8 до 72 байт.'))]);
            exit;
        }

        // Проверка уникальности email
        $check_email = $db->super_query("SELECT user_id FROM `" . DBPREFIX . "_accounts` WHERE email = '{$db->safesql($email)}'");
        if ($check_email) {
            echo json_encode(['status' => 'error', 'message' => (tr('Данный E-mail уже используется!'))]);
            exit;
        }

        // Проверка уникальности alias
        $check_alias = $db->super_query("SELECT user_id FROM `" . DBPREFIX . "_accounts` WHERE alias = '{$db->safesql($alias)}'");
        if ($check_alias) {
            echo json_encode(['status' => 'error', 'message' => (tr('Данный никнейм уже занят!'))]);
            exit;
        }

        // Хешируем пароль
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $hid = bin2hex(random_bytes(32));

        // Вставка в бд
        $db->query("INSERT INTO `" . DBPREFIX . "_accounts` SET
            email = '{$db->safesql($email)}',
            password = '{$hashed_password}',
            name = '{$db->safesql($name)}',
            lastname = '{$db->safesql($lastname)}',
            alias = '{$db->safesql($alias)}',
            hid = '{$hid}',
            online = '{$_TIME}',
            reg_date = '{$_TIME}',
            `groups` = 1");

        $id = $db->insert_id();

        // Авторизация после регистрации
        session_regenerate_id(true);
        $_SESSION['user_id'] = intval($id);
        set_cookie("user_id", intval($id), 3600 * 24 * 30);
        set_cookie("hid", $hid, 3600 * 24 * 30);

        echo json_encode(['status' => 'success', 'redirect' => '/' . $alias]);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => (tr('Неизвестное действие!'))]);
    exit;
}

// GET-запрос: рендерим форму авторизации / регистрации
if ($_LOGIN) {
    header('Location: /' . $_USER['alias']);
    exit;
}

// Какую вкладку открыть (?tab=register / login)
$tab = isset($_GET['tab']) && $_GET['tab'] === 'register' ? 'register' : 'login';

$tpl->set('auth_form', [
    '{tab}' => $tab
], false, 'content');
?>
