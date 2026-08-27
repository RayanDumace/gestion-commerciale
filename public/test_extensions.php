<?php
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Extensions - O2Switch</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { color: #28a745; font-weight: bold; padding: 10px; background: #d4edda; border-radius: 4px; margin: 10px 0; }
        .error { color: #dc3545; font-weight: bold; padding: 10px; background: #f8d7da; border-radius: 4px; margin: 10px 0; }
        .info { background: #e7f3ff; padding: 15px; margin: 15px 0; border-radius: 4px; }
        pre { background: #f0f0f0; padding: 10px; border-radius: 4px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Test des Fichiers d'Extensions</h1>
        
        <?php
        $ext_dir = '/opt/alt/php84/usr/lib64/php/modules';
        
        echo '<div class="info">';
        echo '<strong>Extension Directory :</strong> ' . $ext_dir . '<br>';
        echo '<strong>Directory existe :</strong> ' . (is_dir($ext_dir) ? '✅ OUI' : '❌ NON') . '<br>';
        echo '</div>';
        
        $files_to_check = [
            'pdo.so',
            'pdo_mysql.so',
            'mysqli.so',
            'mysql.so'
        ];
        
        echo '<div class="info">';
        echo '<h3>Fichiers d\'extensions :</h3>';
        foreach ($files_to_check as $file) {
            $full_path = $ext_dir . '/' . $file;
            $exists = file_exists($full_path);
            $readable = $exists && is_readable($full_path);
            echo '<strong>' . $file . ' :</strong> ';
            if ($exists) {
                echo '✅ Existe';
                if ($readable) {
                    echo ' (lisible)';
                } else {
                    echo ' ⚠️ Non lisible';
                }
                $size = filesize($full_path);
                echo ' - Taille: ' . number_format($size) . ' bytes';
            } else {
                echo '❌ N\'existe pas';
            }
            echo '<br>';
        }
        echo '</div>';
        
        // Lister tous les fichiers .so dans le répertoire
        if (is_dir($ext_dir) && is_readable($ext_dir)) {
            $all_files = scandir($ext_dir);
            $so_files = array_filter($all_files, function($file) {
                return pathinfo($file, PATHINFO_EXTENSION) === 'so';
            });
            
            if (!empty($so_files)) {
                echo '<div class="info">';
                echo '<h3>Tous les fichiers .so disponibles :</h3>';
                echo '<pre>' . implode("\n", $so_files) . '</pre>';
                echo '</div>';
            }
        }
        
        // Vérifier les extensions chargées
        $loaded = get_loaded_extensions();
        $pdo_related = array_filter($loaded, function($ext) {
            return stripos($ext, 'pdo') !== false || stripos($ext, 'mysql') !== false;
        });
        
        if (!empty($pdo_related)) {
            echo '<div class="info">';
            echo '<h3>Extensions PDO/MySQL chargées :</h3>';
            echo '<pre>' . implode("\n", $pdo_related) . '</pre>';
            echo '</div>';
        } else {
            echo '<div class="error">';
            echo '❌ Aucune extension PDO/MySQL n\'est chargée';
            echo '</div>';
        }
        ?>
        
        <hr>
        <p><small>⚠️ <strong>SÉCURITÉ :</strong> Supprimez ce fichier après le diagnostic.</small></p>
    </div>
</body>
</html>
