<?php
declare(strict_types=1);
require_once __DIR__ . '/StorageInterface.php';

class XmlStorage implements StorageInterface
{
    private string $dataDir;

    public function connect(array $config): bool
    {
        $this->dataDir = rtrim($config['data_dir'] ?? __DIR__ . '/../data/', '/') . '/';
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0755, true);
        }
        return true;
    }

    private function getFile(string $table): string
    {
        return $this->dataDir . $table . '.xml';
    }

    private function loadXml(string $table): \SimpleXMLElement
    {
        $file = $this->getFile($table);
        if (!file_exists($file)) {
            $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><rows></rows>');
            $xml->asXML($file);
        }
        return simplexml_load_file($file);
    }

    public function fetchAll(string $table): array
    {
        $xml = $this->loadXml($table);
        $result = [];
        foreach ($xml->row as $row) {
            $item = [];
            foreach ($row->children() as $key => $value) {
                $item[$key] = (string)$value;
            }
            $result[] = $item;
        }
        return $result;
    }

    public function find(string $table, int $id): ?array
    {
        foreach ($this->fetchAll($table) as $row) {
            if ((int)($row['id'] ?? 0) === $id) {
                return $row;
            }
        }
        return null;
    }

    public function insert(string $table, array $data, string $primaryKey = 'id'): int
    {
        $rows = $this->fetchAll($table);
        $maxId = 0;
        foreach ($rows as $r) {
            if ((int)($r[$primaryKey] ?? 0) > $maxId) {
                $maxId = (int)$r[$primaryKey];
            }
        }
        $newId = $maxId + 1;
        $data[$primaryKey] = $newId;

        $xml = $this->loadXml($table);
        $node = $xml->addChild('row');
        foreach ($data as $key => $val) {
            $node->addChild($key, htmlspecialchars((string)$val));
        }
        $xml->asXML($this->getFile($table));
        return $newId;
    }

    public function update(string $table, int $id, array $data, string $primaryKey = 'id'): bool
    {
        $rows = $this->fetchAll($table);
        $found = false;
        
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><rows></rows>');
        foreach ($rows as $r) {
            $node = $xml->addChild('row');
            if ((int)($r[$primaryKey] ?? 0) === $id) {
                $data[$primaryKey] = $id;
                foreach ($data as $key => $val) {
                    $node->addChild($key, htmlspecialchars((string)$val));
                }
                $found = true;
            } else {
                foreach ($r as $key => $val) {
                    $node->addChild($key, htmlspecialchars((string)$val));
                }
            }
        }
        $xml->asXML($this->getFile($table));
        return $found;
    }

    public function delete(string $table, int $id, string $primaryKey = 'id'): bool
    {
        $rows = $this->fetchAll($table);
        $found = false;

        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><rows></rows>');
        foreach ($rows as $r) {
            if ((int)($r[$primaryKey] ?? 0) === $id) {
                $found = true;
                continue; // Überspringen zum Löschen
            }
            $node = $xml->addChild('row');
            foreach ($r as $key => $val) {
                $node->addChild($key, htmlspecialchars((string)$val));
            }
        }
        $xml->asXML($this->getFile($table));
        return $found;
    }

    public function setupTable(string $table, array $fields, string $primaryKey = 'id'): void
    {
        $file = $this->getFile($table);
        if (!file_exists($file)) {
            $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><rows></rows>');
            $xml->asXML($file);
        }
    }
}