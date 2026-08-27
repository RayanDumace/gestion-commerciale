<?php
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test PDO</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { background: #f0f0f0; padding: 10px; margin: 10px 0; }
    </style>
</head>
<body>
    <h1>Test des Extensions PDO</h1>
    
    <?php
    echo '<div class="info">';
    echo '<strong>PHP Version :</strong> ' . phpversion() . '<br>';
    echo '<strong>php.ini utilisé :</strong> ' . php_ini_loaded_file() . '<br>';
    echo '</div>';
    
    $pdo_loaded = extension_loaded('pdo');
    $pdo_mysql_loaded = extension_loaded('pdo_mysql');
    
    if ($pdo_loaded && $pdo_mysql_loaded) {
        echo '<div class="success">✅ PDO et PDO_MySQL sont activés</div>';
        
        // Afficher les drivers PDO disponibles
        if (class_exists('PDO')) {
            $drivers = PDO::getAvailableDrivers();
            echo '<div class="info">';
            echo '<strong>Drivers PDO disponibles :</strong> ' . implode(', ', $drivers);
            echo '</div>';
        }
    } else {
        echo '<div class="error">❌ PDO ou PDO_MySQL ne sont pas activés</div>';
        echo '<div class="info">';
        echo '<strong>PDO :</strong> ' . ($pdo_loaded ? '✅ Activé' : '❌ Non activé') . '<br>';
        echo '<strong>PDO_MySQL :</strong> ' . ($pdo_mysql_loaded ? '✅ Activé' : '❌ Non activé') . '<br>';
        echo '</div>';
        echo '<div class="info">';
        echo '<strong>Solution :</strong><br>';
        echo '1. Cliquez sur l\'icône WAMP → PHP → Extensions PHP<br>';
        echo '2. Cochez "php_pdo" et "php_pdo_mysql"<br>';
        echo '3. Redémarrez Apache';
        echo '</div>';
    }
    ?>
    
    <hr>
    <p><small>⚠️ Supprimez ce fichier après le diagnostic pour des raisons de sécurité</small></p>
</body>
</html>
