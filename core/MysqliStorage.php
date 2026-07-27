<?php
declare(strict_types=1);
require_once __DIR__ . '/StorageInterface.php';

class MysqliStorage implements StorageInterface
{
    private mysqli $mysqli;

    public function connect(array $config): bool
    {
        $host = $config['db_host'] ?? 'localhost';
        $user = $config['db_user'] ?? 'root';
        $pass = $config['db_pass'] ?? '';
        $name = $config['db_name'] ?? '';

        $this->mysqli = new mysqli($host, $user, $pass, $name);
        if ($this->mysqli->connect_error) {
            die("MySQLi Verbindungsfehler: " . $this->mysqli->connect_error);
        }
        $this->mysqli->set_charset("utf8mb4");
        return true;
    }

    public function fetchAll(string $table): array
    {
        $result = $this->mysqli->query("SELECT * FROM `" . $this->mysqli->real_escape_string($table) . "`");
        if (!$result) return [];
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function find(string $table, int $id): ?array
    {
        $stmt = $this->mysqli->prepare("SELECT * FROM `" . $table . "` WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result ?: null;
    }

    public function insert(string $table, array $data, string $primaryKey = 'id'): int
    {
        unset($data[$primaryKey]);
        $columns = array_keys($data);
        $escapedCols = array_map(fn($c) => "`" . $this->mysqli->real_escape_string($c) . "`", $columns);
        
        $types = str_repeat('s', count($data));
        $values = array_values($data);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));

        $sql = sprintf(
            "INSERT INTO `%s` (%s) VALUES (%s)",
            $this->mysqli->real_escape_string($table),
            implode(', ', $escapedCols),
            $placeholders
        );

        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param($types, ...$values);
        $stmt->execute();
        return (int)$this->mysqli->insert_id;
    }

    public function update(string $table, int $id, array $data, string $primaryKey = 'id'): bool
    {
        unset($data[$primaryKey]);
        $columns = array_keys($data);
        $set = implode(', ', array_map(fn($c) => "`" . $this->mysqli->real_escape_string($c) . "` = ?", $columns));
        
        $types = str_repeat('s', count($data)) . 'i';
        $values = array_values($data);
        $values[] = $id;

        $sql = sprintf(
            "UPDATE `%s` SET %s WHERE `%s` = ?",
            $this->mysqli->real_escape_string($table),
            $set,
            $this->mysqli->real_escape_string($primaryKey)
        );

        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param($types, ...$values);
        return $stmt->execute();
    }

    public function delete(string $table, int $id, string $primaryKey = 'id'): bool
    {
        $stmt = $this->mysqli->prepare("DELETE FROM `" . $table . "` WHERE `" . $primaryKey . "` = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function setupTable(string $table, array $fields, string $primaryKey = 'id'): void
    {
        $columns = ["`" . $this->mysqli->real_escape_string($primaryKey) . "` INT AUTO_INCREMENT PRIMARY KEY"];
        foreach ($fields as $field) {
            $name = $field['name'] ?? '';
            if (!$name || ($field['type'] ?? '') === 'submit') continue;
            $columns[] = "`" . $this->mysqli->real_escape_string($name) . "` TEXT";
        }
        $sql = "CREATE TABLE IF NOT EXISTS `" . $this->mysqli->real_escape_string($table) . "` (" . implode(', ', $columns) . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $this->mysqli->query($sql);
    }
}