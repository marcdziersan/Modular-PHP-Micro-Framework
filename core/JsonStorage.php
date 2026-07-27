<?php
declare(strict_types=1);
require_once __DIR__ . '/StorageInterface.php';

class JsonStorage implements StorageInterface
{
    private string $dataDir;

    public function connect(array $config): bool
    {
        $this->dataDir = rtrim($config['data_dir'] ?? '../data/', '/') . '/';
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0755, true);
        }
        return true;
    }

    private function getFile(string $table): string
    {
        return $this->dataDir . $table . '.json';
    }

    public function fetchAll(string $table): array
    {
        $file = $this->getFile($table);
        if (!file_exists($file)) return [];
        $data = json_decode(file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }

    public function find(string $table, int $id): ?array
    {
        foreach ($this->fetchAll($table) as $row) {
            if (($row['id'] ?? 0) == $id) return $row;
        }
        return null;
    }

    public function insert(string $table, array $data, string $primaryKey = 'id'): int
    {
        $rows = $this->fetchAll($table);
        $maxId = 0;
        foreach ($rows as $r) {
            if (($r[$primaryKey] ?? 0) > $maxId) $maxId = (int)$r[$primaryKey];
        }
        $newId = $maxId + 1;
        $data[$primaryKey] = $newId;
        $rows[] = $data;
        file_put_contents($this->getFile($table), json_encode($rows, JSON_PRETTY_PRINT));
        return $newId;
    }

    public function update(string $table, int $id, array $data, string $primaryKey = 'id'): bool
    {
        $rows = $this->fetchAll($table);
        foreach ($rows as &$row) {
            if (($row[$primaryKey] ?? 0) == $id) {
                $data[$primaryKey] = $id;
                $row = array_merge($row, $data);
                file_put_contents($this->getFile($table), json_encode($rows, JSON_PRETTY_PRINT));
                return true;
            }
        }
        return false;
    }

    public function delete(string $table, int $id, string $primaryKey = 'id'): bool
    {
        $rows = $this->fetchAll($table);
        foreach ($rows as $k => $row) {
            if (($row[$primaryKey] ?? 0) == $id) {
                unset($rows[$k]);
                file_put_contents($this->getFile($table), json_encode(array_values($rows), JSON_PRETTY_PRINT));
                return true;
            }
        }
        return false;
    }

    public function setupTable(string $table, array $fields, string $primaryKey = 'id'): void
    {
        // Für JSON ist kein spezielles Table-Setup nötig, die Datei wird beim Insert erzeugt.
    }
}