<?php
/**
 * Author: github x0doit
 */

defined('Just') OR die('Hacking!');

class db {
    public $db_id = false;
    public $query_num = 0;
    public $mysql_error = '';
    public $mysql_error_num = 0;
    public $query_id = false;

    // Подключение к БД
    public function connect($db_user, $db_pass, $db_name, $db_location = 'MySQL-8.0', $db_port = '3306') {
        [$db_location, $db_port] = site_db_host_parts($db_location, $db_port);
        $this->db_id = @mysqli_connect($db_location, $db_user, $db_pass, $db_name, $db_port);

        if (!$this->db_id) {
            $this->display_error(mysqli_connect_error(), mysqli_connect_errno());
            return false;
        }

        mysqli_query($this->db_id, "SET NAMES 'utf8mb4'");
        return true;
    }

    // Выполнение запроса
    public function query($query, $show_error = true) {
        if (!$this->db_id) {
            $this->connect(DBUSER, DBPASS, DBNAME, DBHOST);
        }

        $this->query_id = mysqli_query($this->db_id, $query);

        if (!$this->query_id) {
            $this->mysql_error = mysqli_error($this->db_id);
            $this->mysql_error_num = mysqli_errno($this->db_id);

            if ($show_error) {
                $this->display_error($this->mysql_error, $this->mysql_error_num, $query);
            }
        }

        $this->query_num++;
        return $this->query_id;
    }

    // Получение одной строки
    public function get_row($query_id = '') {
        if ($query_id == '') {
            $query_id = $this->query_id;
        }
        if (is_bool($query_id) || !$query_id) {
            return false;
        }
        return mysqli_fetch_assoc($query_id);
    }

    // Запросы с возвратом данных (super_query)
    public function super_query($query, $multi = false, $cache = false) {
        if (!$multi) {
            $this->query($query);
            $data = $this->get_row();
            $this->free();
            return $data;
        } else {
            $this->query($query);
            $rows = [];
            while ($row = $this->get_row()) {
                $rows[] = $row;
            }
            $this->free();
            return $rows;
        }
    }

    // Экранирование строк
    public function safesql($source) {
        if (!$this->db_id) {
            $this->connect(DBUSER, DBPASS, DBNAME, DBHOST);
        }
        if ($this->db_id) {
            return mysqli_real_escape_string($this->db_id, $source);
        } else {
            return addslashes($source);
        }
    }

    // Освобождение памяти
    public function free($query_id = '') {
        if ($query_id == '') {
            $query_id = $this->query_id;
        }
        if ($query_id instanceof mysqli_result) {
            mysqli_free_result($query_id);
        }
    }

    // Закрытие соединения
    public function close() {
        if ($this->db_id) {
            @mysqli_close($this->db_id);
            $this->db_id = false;
        }
    }

    // Получение ID последней вставленной записи
    public function insert_id() {
        if ($this->db_id) {
            return mysqli_insert_id($this->db_id);
        }
        return false;
    }

    // Вывод ошибок MySQL
    private function display_error($error, $error_num, $query = '') {
        throw new RuntimeException('Database operation failed (' . (int)$error_num . ').', (int)$error_num);
    }
}
?>
