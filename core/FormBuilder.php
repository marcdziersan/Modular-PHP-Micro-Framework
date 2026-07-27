<?php
declare(strict_types=1);

class FormBuilder
{
    private array $config;
    private StorageInterface $storage;
    private string $tableName;
    private string $primaryKey;
    private array $fields = [];
    private array $dbValues = [];
    private string $currentAction = 'insert';
    private array $errors = [];

    public function __construct(string $configFile, StorageInterface $storage)
    {
        $this->storage = $storage;
        $data = json_decode(file_get_contents($configFile), true);
        $this->config = $data['form'];
        $this->tableName = $this->config['db_table'] ?? 'data';
        $this->primaryKey = $this->config['db_primary_id'] ?? 'id';
        $this->fields = $this->config['fields'] ?? [];
        
        // Setup table via Storage Interface (wichtig für den First Run)
        $this->storage->setupTable($this->tableName, $this->fields, $this->primaryKey);
        
        $this->detectAction();
    }

    private function detectAction(): void
    {
        $id = (int)($_REQUEST[$this->primaryKey] ?? 0);
        if ($id > 0) {
            $this->currentAction = 'edit';
            $this->dbValues = $this->storage->find($this->tableName, $id) ?: [];
        }
        if (($_GET['action'] ?? '') === 'delete' && $id > 0) {
            $this->currentAction = 'delete';
        }
    }

    public function handleRequest(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && $this->currentAction === 'delete') {
            $id = (int)($_GET[$this->primaryKey] ?? 0);
            $this->storage->delete($this->tableName, $id, $this->primaryKey);
            header("Location: index.php");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [];
            foreach ($this->fields as $field) {
                $name = $field['name'] ?? null;
                if ($name && $field['type'] !== 'submit') {
                    $data[$name] = $_POST[$name] ?? '';
                }
            }
            
            if ($this->currentAction === 'edit') {
                $id = (int)($_POST[$this->primaryKey] ?? 0);
                $this->storage->update($this->tableName, $id, $data, $this->primaryKey);
            } else {
                $this->storage->insert($this->tableName, $data, $this->primaryKey);
            }
            header("Location: index.php");
            exit;
        }
    }

    public function render(): string
    {
        $id = (int)($_REQUEST[$this->primaryKey] ?? 0);
        $html = '<form method="POST" action="index.php">';
        if ($id > 0) {
            $html .= sprintf('<input type="hidden" name="%s" value="%d">', $this->primaryKey, $id);
        }
        
        $html .= '<table style="width:100%; border-collapse: collapse;">';
        foreach ($this->fields as $field) {
            $name = $field['name'] ?? '';
            $label = $field['label'] ?? '';
            $val = htmlspecialchars((string)($this->dbValues[$name] ?? $field['default'] ?? ''));
            
            if (($field['type'] ?? '') === 'submit') {
                $html .= "<tr><td colspan='2'><input type='submit' value='{$field['value']}' class='btn'></td></tr>";
                continue;
            }
            
            $html .= "<tr>";
            $html .= "<td style='padding: 10px; width: 30%; font-weight: bold;'>{$label}</td>";
            $html .= "<td style='padding: 10px;'><input type='text' name='{$name}' value='{$val}' style='width:100%; padding:8px;' required></td>";
            $html .= "</tr>";
        }
        $html .= '</table></form>';
        return $html;
    }
    
    public function getTableName(): string { return $this->tableName; }
    
    // --- NEU HINZUFÜGEN ---
    public function getFields(): array { return $this->fields; }
    public function getPrimaryKey(): string { return $this->primaryKey; }
}