<?php
$configFile = __DIR__ . '/../config/app.json';

// 1. Installer Check
if (!file_exists($configFile)) {
    header("Location: install.php");
    exit;
}

// 2. Config Laden
$config = json_decode(file_get_contents($configFile), true);

// 3. Storage Bootstrap
require_once __DIR__ . '/../core/StorageInterface.php';
$storageType = $config['storage']['type'] ?? 'json';

if ($storageType === 'sqlite') {
    require_once __DIR__ . '/../core/PdoStorage.php';
    $storage = new PdoStorage();
    $storage->connect([
        'driver' => 'sqlite',
        'sqlite_path' => __DIR__ . '/../data/db.sqlite'
    ]);
} elseif ($storageType === 'mysqli') {
    require_once __DIR__ . '/../core/MysqliStorage.php';
    $storage = new MysqliStorage();
    $storage->connect([
        'db_host' => $config['storage']['db_host'] ?? 'localhost',
        'db_user' => $config['storage']['db_user'] ?? 'root',
        'db_pass' => $config['storage']['db_pass'] ?? '',
        'db_name' => $config['storage']['db_name'] ?? 'test'
    ]);
} elseif ($storageType === 'xml') {
    require_once __DIR__ . '/../core/XmlStorage.php';
    $storage = new XmlStorage();
    $storage->connect(['data_dir' => __DIR__ . '/../data/']);
} else {
    require_once __DIR__ . '/../core/JsonStorage.php';
    $storage = new JsonStorage();
    $storage->connect(['data_dir' => __DIR__ . '/../data/']);
}

// 4. FormBuilder initialisieren
require_once __DIR__ . '/../core/FormBuilder.php';
$form = new FormBuilder(__DIR__ . '/../forms/products.json', $storage);
$form->handleRequest();

// 5. Daten fetchen
$items = $storage->fetchAll($form->getTableName());
$fields = $form->getFields();
$primaryKey = $form->getPrimaryKey();

?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($config['app_name']) ?></title>
    <style>
        :root {
            --primary: <?= htmlspecialchars($config['design']['primary_color']) ?>;
            --bg: <?= htmlspecialchars($config['design']['bg_color']) ?>;
        }
        body { font-family: 'Segoe UI', sans-serif; background-color: var(--bg); padding: 40px; margin: 0; color: #333; }
        .container { max-width: 900px; margin: auto; }
        header { text-align: center; margin-bottom: 40px; }
        h1 { color: var(--primary); margin-bottom: 5px; }
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 30px; }
        .btn { background: var(--primary); color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; }
        table.list { width: 100%; border-collapse: collapse; margin-top: 20px; }
        table.list th, table.list td { padding: 12px; border-bottom: 1px solid #ddd; text-align: left; }
        a.action { text-decoration: none; font-size: 14px; padding: 4px 8px; border-radius: 3px; border: 1px solid var(--primary); color: var(--primary); margin-right: 5px;}
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1><?= htmlspecialchars($config['app_name']) ?></h1>
            <p><?= htmlspecialchars($config['app_slogan']) ?></p>
        </header>

        <div class="card">
            <h2>Neuer Eintrag</h2>
            <?= $form->render() ?>
        </div>

        <div class="card">
            <h2>Datenbank Bestand (<?= strtoupper($storageType) ?>)</h2>
            
<table class="list">
                <!-- Dynamische Tabellenköpfe (ID-Spalte entfernt) -->
                <tr>
                    <?php foreach ($fields as $field): ?>
                        <?php if (($field['type'] ?? '') !== 'submit'): ?>
                            <th><?= htmlspecialchars($field['label'] ?? $field['name'] ?? '') ?></th>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <th>Aktionen</th>
                </tr>

                <!-- Dynamische Tabellenzeilen -->
                <?php foreach ($items as $item): ?>
                <tr>
                    <?php foreach ($fields as $field): ?>
                        <?php if (($field['type'] ?? '') !== 'submit'): ?>
                            <?php $fieldName = $field['name']; ?>
                            <td><?= htmlspecialchars((string)($item[$fieldName] ?? '')) ?></td>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    
                    <td>
                        <a href="?<?= $primaryKey ?>=<?= $item[$primaryKey] ?>" class="action">Bearbeiten</a>
                        <a href="?action=delete&<?= $primaryKey ?>=<?= $item[$primaryKey] ?>" class="action" onclick="return confirm('Wirklich löschen?');">Löschen</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>

        </div>
    </div>
</body>
</html>