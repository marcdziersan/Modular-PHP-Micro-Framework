<?php
declare(strict_types=1);
require_once __DIR__ . '/StorageInterface.php';

class PdoStorage implements StorageInterface
{
    private PDO $pdo;
    private string $driver;

    public function connect(array $config): bool
    {
        try {
            $this->driver = $config['driver'] ?? 'sqlite';
            $dsn = $this->driver === 'sqlite' 
                ? "sqlite:" . ($config['sqlite_path'] ?? '../data/database.sqlite')
                : "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4";
            
            $user = $config['db_user'] ?? null;
            $pass = $config['db_pass'] ?? null;

            $this->pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            return true;
        } catch (PDOException $e) {
            die("Datenbank-Verbindungsfehler: " . $e->getMessage());
        }
    }

    public function fetchAll(string $table): array
    {
        $stmt = $this->pdo->query("SELECT * FROM " . $this->quoteIdentifier($table));
        return $stmt->fetchAll();
    }

    public function find(string $table, int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM " . $this->quoteIdentifier($table) . " WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function insert(string $table, array $data, string $primaryKey = 'id'): int
    {
        unset($data[$primaryKey]); // Auto-increment regelt das
        $columns = array_keys($data);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        
        $sql = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            $this->quoteIdentifier($table),
            implode(', ', array_map([$this, 'quoteIdentifier'], $columns)),
            $placeholders
        );
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_values($data));
        return (int)$this->pdo->lastInsertId();
    }

    public function update(string $table, int $id, array $data, string $primaryKey = 'id'): bool
    {
        unset($data[$primaryKey]);
        $columns = array_keys($data);
        $set = implode(', ', array_map(fn($c) => $this->quoteIdentifier($c) . ' = ?', $columns));
        
        $sql = sprintf(
            "UPDATE %s SET %s WHERE %s = ?",
            $this->quoteIdentifier($table),
            $set,
            $this->quoteIdentifier($primaryKey)
        );
        
        $values = array_values($data);
        $values[] = $id;
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($values);
    }

    public function delete(string $table, int $id, string $primaryKey = 'id'): bool
    {
        $sql = "DELETE FROM " . $this->quoteIdentifier($table) . " WHERE " . $this->quoteIdentifier($primaryKey) . " = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$id]);
    }

    public function setupTable(string $table, array $fields, string $primaryKey = 'id'): void
    {
        $columns = ["{$this->quoteIdentifier($primaryKey)} INTEGER PRIMARY KEY " . ($this->driver === 'sqlite' ? 'AUTOINCREMENT' : 'AUTO_INCREMENT')];
        foreach ($fields as $field) {
            $name = $field['name'] ?? '';
            if (!$name || ($field['type'] ?? '') === 'submit') continue;
            $columns[] = "{$this->quoteIdentifier($name)} TEXT";
        }
        $sql = "CREATE TABLE IF NOT EXISTS " . $this->quoteIdentifier($table) . " (" . implode(', ', $columns) . ")";
        $this->pdo->exec($sql);
    }

    private function quoteIdentifier(string $name): string
    {
        return $this->driver === 'mysql' ? "`" . str_replace("`", "``", $name) . "`" : '"' . str_replace('"', '""', $name) . '"';
    }
}