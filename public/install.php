<?php
$configFile = __DIR__ . '/../config/app.json';

if (file_exists($configFile)) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $storageType = $_POST['storage_type'] ?? 'json';
    
    $config = [
        'app_name' => $_POST['app_name'] ?? 'Mein Framework',
        'app_slogan' => $_POST['app_slogan'] ?? 'Just works.',
        'design' => [
            'primary_color' => $_POST['primary_color'] ?? '#6b1d2f',
            'bg_color' => $_POST['bg_color'] ?? '#f9f6f0'
        ],
        'storage' => [
            'type' => $storageType
        ]
    ];

    // Wenn MySQLi gewählt wurde, Zugangsdaten in der Config speichern
    if ($storageType === 'mysqli') {
        $config['storage']['db_host'] = $_POST['db_host'] ?? 'localhost';
        $config['storage']['db_user'] = $_POST['db_user'] ?? 'root';
        $config['storage']['db_pass'] = $_POST['db_pass'] ?? '';
        $config['storage']['db_name'] = $_POST['db_name'] ?? '';
    }
    
    file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT));
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>First Run Installer</title>
    <style>
        body { font-family: sans-serif; background: #eee; padding: 40px; }
        .box { background: #fff; padding: 30px; max-width: 500px; margin: auto; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        input, select { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box;}
        button { background: #2c3e50; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-size: 16px;}
        .mysql-fields { background: #f4f6f7; padding: 15px; border-radius: 4px; margin-bottom: 15px; border: 1px solid #ddd; display: none; }
    </style>
</head>
<body>
    <div class="box">
        <h2>App Installation</h2>
        <form method="POST">
            <label>App Name</label>
            <input type="text" name="app_name" value="Sommelier Selection" required>
            
            <label>Slogan</label>
            <input type="text" name="app_slogan" value="Micro Framework Edition" required>
            
            <label>Primärfarbe (Hex)</label>
            <input type="color" name="primary_color" value="#6b1d2f" style="height: 40px;">
            
            <label>Hintergrundfarbe (Hex)</label>
            <input type="color" name="bg_color" value="#f9f6f0" style="height: 40px;">
            
            <label>Speicherart</label>
            <select name="storage_type" id="storageTypeSelect" onchange="toggleMysqlFields()">
                <option value="json">JSON (Flatfile)</option>
                <option value="xml">XML (Flatfile)</option>
                <option value="sqlite">SQLite (Lokal)</option>
                <option value="mysqli">MySQL / MariaDB (MySQLi)</option>
            </select>

            <!-- Dynamische MySQLi Felder -->
            <div id="mysqlFields" class="mysql-fields">
                <h4>MySQLi Zugangsdaten</h4>
                <label>Host</label>
                <input type="text" name="db_host" value="localhost">
                
                <label>Datenbankname</label>
                <input type="text" name="db_name" value="form_db">
                
                <label>Benutzer</label>
                <input type="text" name="db_user" value="root">
                
                <label>Passwort</label>
                <input type="password" name="db_pass" value="">
            </div>
            
            <button type="submit">Installieren & Starten</button>
        </form>
    </div>

    <script>
        function toggleMysqlFields() {
            var select = document.getElementById('storageTypeSelect');
            var mysqlDiv = document.getElementById('mysqlFields');
            if (select.value === 'mysqli') {
                mysqlDiv.style.display = 'block';
            } else {
                mysqlDiv.style.display = 'none';
            }
        }
    </script>
</body>
</html>