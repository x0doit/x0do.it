<?php
/**
 * Launch Studio low-level helpers.
 */

defined('Just') OR die('Hacking!');

if (!function_exists('launch_e')) {
    function launch_e($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('launch_clean')) {
    function launch_clean($value, $limit = 500) {
        $value = trim(strip_tags((string)$value));
        if ($limit > 0 && function_exists('mb_substr')) {
            $value = mb_substr($value, 0, $limit, 'UTF-8');
        } elseif ($limit > 0) {
            $value = substr($value, 0, $limit);
        }

        return $value;
    }
}

if (!function_exists('launch_clean_multiline')) {
    function launch_clean_multiline($value, $limit = 4000) {
        $value = trim(strip_tags((string)$value));
        $value = preg_replace("/\r\n|\r/u", "\n", $value);
        $value = preg_replace("/\n{4,}/u", "\n\n\n", $value);
        if ($limit > 0 && function_exists('mb_substr')) {
            $value = mb_substr($value, 0, $limit, 'UTF-8');
        } elseif ($limit > 0) {
            $value = substr($value, 0, $limit);
        }

        return $value;
    }
}

if (!function_exists('launch_root')) {
    function launch_root() {
        return defined('ROOT_DIR') ? ROOT_DIR : dirname(__DIR__, 2);
    }
}

if (!function_exists('launch_config_path')) {
    function launch_config_path() {
        return launch_root() . '/core/config/db.php';
    }
}

if (!function_exists('launch_lock_path')) {
    function launch_lock_path() {
        return launch_root() . '/core/config/install.lock';
    }
}

if (!function_exists('launch_realtime_config_path')) {
    function launch_realtime_config_path() {
        return launch_root() . '/core/config/realtime.json';
    }
}

if (!function_exists('launch_parse_define')) {
    function launch_parse_define($source, $name) {
        $literal = <<<'REGEX'
(?:'((?:\\.|[^'\\])*)'|"((?:\\.|[^"\\])*)")
REGEX;
        if (preg_match('~define\s*\(\s*["\']' . preg_quote($name, '~') . '["\']\s*,\s*' . $literal . '\s*\)~s', $source, $match, PREG_UNMATCHED_AS_NULL)) {
            return $match[1] === null
                ? strtr($match[2], ['\\"' => '"', '\\\\' => '\\', '\\$' => '$'])
                : strtr($match[1], ["\\'" => "'", '\\\\' => '\\']);
        }

        return '';
    }
}

if (!function_exists('launch_read_db_config')) {
    function launch_read_db_config() {
        $path = launch_config_path();
        if (!is_file($path)) {
            return null;
        }

        $source = (string)file_get_contents($path);
        $config = [
            'host' => launch_parse_define($source, 'DBHOST'),
            'name' => launch_parse_define($source, 'DBNAME'),
            'user' => launch_parse_define($source, 'DBUSER'),
            'pass' => launch_parse_define($source, 'DBPASS'),
            'prefix' => launch_parse_define($source, 'DBPREFIX'),
            'collate' => launch_parse_define($source, 'COLLATE') ?: 'utf8',
        ];

        return $config['host'] !== '' && $config['name'] !== '' && $config['user'] !== '' && $config['prefix'] !== ''
            ? $config
            : null;
    }
}

if (!function_exists('launch_connect_mysql')) {
    function launch_connect_mysql($host, $user, $pass, $database = '') {
        if (function_exists('mysqli_report')) {
            mysqli_report(MYSQLI_REPORT_OFF);
        }

        [$db_host, $db_port] = site_db_host_parts($host);
        if ($db_port < 1 || $db_port > 65535) {
            throw new RuntimeException((tr('Порт MySQL должен быть от 1 до 65535.')));
        }
        $mysqli = mysqli_init();
        mysqli_options($mysqli, MYSQLI_OPT_CONNECT_TIMEOUT, 4);
        mysqli_options($mysqli, MYSQLI_OPT_READ_TIMEOUT, 8);
        if (!@mysqli_real_connect($mysqli, $db_host, $user, $pass, $database, $db_port)) {
            throw new RuntimeException((tr('Не удалось подключиться к MySQL:') . ' ') . mysqli_connect_error(), mysqli_connect_errno());
        }

        mysqli_set_charset($mysqli, 'utf8mb4');
        return $mysqli;
    }
}

if (!function_exists('launch_validate_db_identifier')) {
    function launch_validate_db_identifier($value, $label) {
        $value = trim((string)$value);
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $value)) {
            throw new RuntimeException($label . (tr(': от 1 до 64 символов (латиница, цифры и подчеркивание).')));
        }

        return $value;
    }
}

if (!function_exists('launch_ensure_database')) {
    function launch_ensure_database($mysqli, $database) {
        $database = launch_validate_db_identifier($database, (tr('Имя базы данных')));
        if (!mysqli_query($mysqli, "CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
            throw new RuntimeException((tr('Не удалось создать базу данных:') . ' ') . mysqli_error($mysqli));
        }

        return $database;
    }
}

if (!class_exists('LaunchInstallerDb')) {
    class LaunchInstallerDb {
        public $db_id;
        public $query_id = false;
        public $query_num = 0;

        public function __construct($mysqli) {
            $this->db_id = $mysqli;
        }

        public function query($query, $show_error = true) {
            $this->query_id = mysqli_query($this->db_id, $query);
            $this->query_num++;

            if (!$this->query_id && $show_error) {
                throw new RuntimeException('MySQL error: ' . mysqli_error($this->db_id), mysqli_errno($this->db_id));
            }

            return $this->query_id;
        }

        public function get_row($query_id = '') {
            if ($query_id === '') {
                $query_id = $this->query_id;
            }
            if (!$query_id || is_bool($query_id)) {
                return false;
            }

            return mysqli_fetch_assoc($query_id);
        }

        public function super_query($query, $multi = false, $cache = false) {
            $this->query($query);
            if (!$multi) {
                $row = $this->get_row();
                $this->free();
                return $row;
            }

            $rows = [];
            while ($row = $this->get_row()) {
                $rows[] = $row;
            }
            $this->free();

            return $rows;
        }

        public function safesql($source) {
            return mysqli_real_escape_string($this->db_id, (string)$source);
        }

        public function insert_id() {
            return mysqli_insert_id($this->db_id);
        }

        public function free($query_id = '') {
            if ($query_id === '') {
                $query_id = $this->query_id;
            }
            if ($query_id instanceof mysqli_result) {
                mysqli_free_result($query_id);
            }
        }

        public function close() {
            if ($this->db_id) {
                mysqli_close($this->db_id);
                $this->db_id = false;
            }
        }
    }
}

if (!function_exists('launch_define_db_constants')) {
    function launch_define_db_constants($host, $name, $user, $pass, $prefix, $collate = 'utf8') {
        $constants = [
            'DBHOST' => $host,
            'DBNAME' => $name,
            'DBUSER' => $user,
            'DBPASS' => $pass,
            'DBPREFIX' => $prefix,
            'COLLATE' => $collate,
        ];

        foreach ($constants as $constant => $value) {
            if (!defined($constant)) {
                define($constant, $value);
            }
        }
    }
}

if (!function_exists('launch_is_installed')) {
    function launch_is_installed() {
        return is_file(launch_lock_path()) || is_file(launch_config_path());
    }
}

if (!function_exists('launch_write_install_file')) {
    function launch_write_install_file($path, $content) {
        if (is_file($path)) {
            throw new RuntimeException((tr('Файл настройки уже существует:') . ' ') . basename($path));
        }
        $temporary = tempnam(dirname($path), 'launch-');
        if ($temporary === false) {
            throw new RuntimeException((tr('Не удалось открыть папку настроек для записи.')));
        }
        try {
            if (file_put_contents($temporary, $content) !== strlen($content) || !rename($temporary, $path)) {
                throw new RuntimeException((tr('Не удалось сохранить') . ' ') . basename($path) . '.');
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }
}

if (!function_exists('launch_primary_owner_authenticated')) {
    function launch_primary_owner_authenticated() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $session_id = intval($_SESSION['user_id'] ?? 0);
        $cookie_id = intval($_COOKIE['user_id'] ?? 0);
        $user_id = $session_id > 0 ? $session_id : $cookie_id;
        if ($user_id !== 1) {
            return false;
        }

        $config = launch_read_db_config();
        if (!$config || !preg_match('/^[A-Za-z0-9_]+$/', (string)$config['prefix'])) {
            return false;
        }

        try {
            $mysqli = launch_connect_mysql($config['host'], $config['user'], $config['pass'], $config['name']);
            $table = '`' . $config['prefix'] . '_accounts`';
            $result = mysqli_query($mysqli, "SELECT user_id, hid, banned, `groups` FROM {$table} WHERE user_id = 1 LIMIT 1");
            $owner = $result ? mysqli_fetch_assoc($result) : null;
            if ($result instanceof mysqli_result) {
                mysqli_free_result($result);
            }
            mysqli_close($mysqli);
        } catch (Throwable $e) {
            return false;
        }

        if (!$owner || intval($owner['user_id']) !== 1 || intval($owner['groups']) !== 7 || intval($owner['banned']) === 1) {
            return false;
        }

        if ($session_id === 1) {
            return true;
        }

        $stored_hid = (string)($owner['hid'] ?? '');
        $cookie_hid = (string)($_COOKIE['hid'] ?? '');
        return $cookie_id === 1
            && $stored_hid !== ''
            && $cookie_hid !== ''
            && hash_equals($stored_hid, $cookie_hid);
    }
}

if (!function_exists('launch_deny_installed_access')) {
    function launch_deny_installed_access() {
        $is_post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
        $is_ajax = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

        if ($is_post || $is_ajax) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'error',
                'message' => (tr('Доступ к установленному экземпляру разрешён только главному владельцу.')),
            ], JSON_UNESCAPED_UNICODE);
        } else {
            header('Location: /', true, 302);
        }

        exit;
    }
}

if (!function_exists('launch_write_db_config')) {
    function launch_write_db_config($host, $name, $user, $pass, $prefix, $collate = 'utf8') {
        $content = "<?php\n"
            . "/**\n * Author: github x0doit\n * Generated by Launch Studio.\n */\n\n"
            . 'define("DBHOST", ' . var_export($host, true) . "); \n"
            . 'define("DBNAME", ' . var_export($name, true) . ");\n"
            . 'define("DBUSER", ' . var_export($user, true) . ");\n"
            . 'define("DBPASS", ' . var_export($pass, true) . ");\n"
            . 'define("DBPREFIX", ' . var_export($prefix, true) . ");\n"
            . 'define("COLLATE", ' . var_export($collate, true) . ");\n\n"
            . "\$db = new db;\n"
            . "?>\n";

        launch_write_install_file(launch_config_path(), $content);
    }
}

if (!function_exists('launch_write_lock')) {
    function launch_write_lock(array $payload) {
        $payload['created_at'] = date('c');
        $content = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        launch_write_install_file(launch_lock_path(), $content);
    }
}

if (!function_exists('launch_write_realtime_config')) {
    function launch_write_realtime_config($public_url) {
        $parts = parse_url((string)$public_url);
        $host = trim((string)($parts['host'] ?? ''));
        $scheme = strtolower((string)($parts['scheme'] ?? 'https'));
        if ($host === '') {
            throw new RuntimeException((tr('Не удалось определить домен для realtime-конфигурации.')));
        }

        $port = isset($parts['port']) ? ':' . intval($parts['port']) : '';
        $origin = ($scheme === 'http' ? 'http' : 'https') . '://' . $host . $port;
        $content = json_encode([
            'project_host' => $host,
            'origins' => [$origin],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        launch_write_install_file(launch_realtime_config_path(), $content . "\n");
    }
}

if (!function_exists('launch_normalize_url')) {
    function launch_normalize_url($url) {
        $url = trim((string)$url);
        if ($url === '') {
            return '';
        }

        if (!preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }

        $parts = parse_url($url);
        return filter_var($url, FILTER_VALIDATE_URL) && !isset($parts['user']) && !isset($parts['pass']) ? $url : '';
    }
}

if (!function_exists('launch_upload_files_from_field')) {
    function launch_upload_files_from_field($field, $entity, $entity_id, $bucket, $prefix, array &$created, $limit = 20) {
        if (!function_exists('admin_media_file_items')) {
            require_once launch_root() . '/core/admin/actions/uploads.php';
        }

        $items = admin_media_file_items($field);
        $uploaded = [];
        foreach ($items as $file) {
            if (count($uploaded) >= $limit && intval($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                throw new LaunchFieldError($field, (tr('Слишком много изображений. Максимум:') . ' ') . $limit . '.');
            }
            try {
                $path = admin_upload_image_file($file, $entity, $entity_id, $bucket, $prefix);
            } catch (RuntimeException $error) {
                throw new LaunchFieldError($field, $error->getMessage());
            }
            if ($path !== '') {
                $uploaded[] = $path;
                $created[] = $path;
            }
        }

        return $uploaded;
    }
}

if (!function_exists('launch_upload_single_from_field')) {
    function launch_upload_single_from_field($field, $entity, $entity_id, $bucket, $prefix, array &$created) {
        $uploaded = launch_upload_files_from_field($field, $entity, $entity_id, $bucket, $prefix, $created, 1);
        return $uploaded[0] ?? '';
    }
}
?>
