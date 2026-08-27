<?php
// Fichier de test simple qui ne nécessite pas PDO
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
        echo '<strong>PHP Version :</strong> ' . phpversion() . '<br>';
        echo '<strong>Extension Directory :</strong> ' . $ext_dir . '<br>';
        echo '<strong>Directory existe :</strong> ' . (is_dir($ext_dir) ? '✅ OUI' : '❌ NON') . '<br>';
        echo '<strong>Directory lisible :</strong> ' . (is_dir($ext_dir) && is_readable($ext_dir) ? '✅ OUI' : '❌ NON') . '<br>';
        echo '</div>';
        
        $files_to_check = [
            'pdo.so',
            'pdo_mysql.so',
            'mysqli.so',
            'mysql.so'
        ];
        
        echo '<div class="info">';
        echo '<h3>Fichiers d\'extensions :</h3>';
        $found_files = [];
        foreach ($files_to_check as $file) {
            $full_path = $ext_dir . '/' . $file;
            $exists = file_exists($full_path);
            $readable = $exists && is_readable($full_path);
            echo '<strong>' . $file . ' :</strong> ';
            if ($exists) {
                echo '✅ Existe';
                $found_files[] = $file;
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
            $all_files = @scandir($ext_dir);
            if ($all_files !== false) {
                $so_files = array_filter($all_files, function($file) {
                    return pathinfo($file, PATHINFO_EXTENSION) === 'so';
                });
                
                if (!empty($so_files)) {
                    echo '<div class="info">';
                    echo '<h3>Tous les fichiers .so disponibles (' . count($so_files) . ') :</h3>';
                    echo '<pre>' . implode("\n", array_slice($so_files, 0, 50)) . '</pre>';
                    if (count($so_files) > 50) {
                        echo '<p><em>... et ' . (count($so_files) - 50) . ' autres fichiers</em></p>';
                    }
                    echo '</div>';
                }
            }
        }
        
        // Vérifier les extensions chargées (sans utiliser PDO)
        $loaded = get_loaded_extensions();
        $pdo_related = array_filter($loaded, function($ext) {
            return stripos($ext, 'pdo') !== false || stripos($ext, 'mysql') !== false;
        });
        
        if (!empty($pdo_related)) {
            echo '<div class="success">';
            echo '<h3>✅ Extensions PDO/MySQL chargées :</h3>';
            echo '<pre>' . implode("\n", $pdo_related) . '</pre>';
            echo '</div>';
        } else {
            echo '<div class="error">';
            echo '<h3>❌ Aucune extension PDO/MySQL n\'est chargée</h3>';
            echo '<p>Les fichiers .so existent peut-être mais ne sont pas chargés par PHP.</p>';
            echo '</div>';
        }
        
        // Vérifier si PDO est disponible
        if (extension_loaded('pdo')) {
            echo '<div class="success">';
            echo '<h3>✅ PDO est chargé !</h3>';
            if (class_exists('PDO')) {
                echo '<p>La classe PDO est disponible.</p>';
            } else {
                echo '<p>⚠️ L\'extension PDO est chargée mais la classe n\'est pas disponible.</p>';
            }
            echo '</div>';
        } else {
            echo '<div class="error">';
            echo '<h3>❌ PDO n\'est PAS chargé</h3>';
            echo '<p>Vérifiez votre fichier .user.ini ou php.ini à la racine du site.</p>';
            echo '</div>';
        }
        ?>
        
        <hr>
        <p><small>⚠️ <strong>SÉCURITÉ :</strong> Supprimez ce fichier après le diagnostic.</small></p>
    </div>
</body>
</html>
