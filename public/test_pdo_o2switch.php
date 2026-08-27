<?php
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test PDO - O2Switch</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .success { color: #28a745; font-weight: bold; font-size: 18px; padding: 10px; background: #d4edda; border-radius: 4px; margin: 10px 0; }
        .error { color: #dc3545; font-weight: bold; font-size: 18px; padding: 10px; background: #f8d7da; border-radius: 4px; margin: 10px 0; }
        .info { background: #e7f3ff; padding: 15px; margin: 15px 0; border-radius: 4px; border-left: 4px solid #007bff; }
        .warning { background: #fff3cd; padding: 15px; margin: 15px 0; border-radius: 4px; border-left: 4px solid #ffc107; color: #856404; }
        h1 { color: #333; }
        hr { margin: 20px 0; border: none; border-top: 1px solid #ddd; }
        small { color: #6c757d; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Test des Extensions PDO - O2Switch</h1>
        
        <?php
        echo '<div class="info">';
        echo '<strong>PHP Version :</strong> ' . phpversion() . '<br>';
        $php_ini = php_ini_loaded_file();
        echo '<strong>php.ini utilisé :</strong> ' . ($php_ini ?: 'Non trouvé') . '<br>';
        if ($php_ini) {
            echo '<strong>Dernière modification :</strong> ' . date('Y-m-d H:i:s', filemtime($php_ini)) . '<br>';
        }
        echo '<strong>Extension dir :</strong> ' . ini_get('extension_dir') . '<br>';
        echo '<strong>Scan dir :</strong> ' . ini_get('extension_dir') . '<br>';
        
        // Vérifier si .user.ini existe
        $root_dir = dirname(__DIR__);
        $user_ini = $root_dir . '/.user.ini';
        $php_ini_local = $root_dir . '/php.ini';
        echo '<br><strong>Fichiers de configuration :</strong><br>';
        echo '&nbsp;&nbsp;.user.ini : ' . (file_exists($user_ini) ? '✅ Trouvé' : '❌ Non trouvé') . '<br>';
        echo '&nbsp;&nbsp;php.ini : ' . (file_exists($php_ini_local) ? '✅ Trouvé' : '❌ Non trouvé') . '<br>';
        
        // Afficher le contenu de .user.ini si trouvé
        if (file_exists($user_ini)) {
            echo '<br><strong>Contenu de .user.ini :</strong><br>';
            echo '<pre style="background: #f0f0f0; padding: 10px; border-radius: 4px; font-size: 12px;">';
            echo htmlspecialchars(file_get_contents($user_ini));
            echo '</pre>';
        }
        
        // Lister toutes les extensions chargées
        $loaded_extensions = get_loaded_extensions();
        $pdo_related = array_filter($loaded_extensions, function($ext) {
            return stripos($ext, 'pdo') !== false;
        });
        if (!empty($pdo_related)) {
            echo '<br><strong>Extensions PDO trouvées :</strong> ' . implode(', ', $pdo_related) . '<br>';
        }
        
        echo '</div>';
        
        $pdo_loaded = extension_loaded('pdo');
        $pdo_mysql_loaded = extension_loaded('pdo_mysql');
        
        if ($pdo_loaded && $pdo_mysql_loaded) {
            echo '<div class="success">✅ PDO et PDO_MySQL sont activés !</div>';
            
            if (class_exists('PDO')) {
                $drivers = PDO::getAvailableDrivers();
                echo '<div class="info">';
                echo '<strong>Drivers PDO disponibles :</strong> ' . implode(', ', $drivers);
                echo '</div>';
                
                // Test de connexion (optionnel, ne pas afficher les erreurs si échec)
                try {
                    echo '<div class="info">';
                    echo '<strong>Test de connexion PDO :</strong> ';
                    $test = new PDO('mysql:host=localhost', 'test', 'test');
                    echo '✅ Connexion PDO fonctionnelle';
                    echo '</div>';
                } catch (PDOException $e) {
                    // C'est normal si la connexion échoue, on teste juste que la classe existe
                    echo '<div class="info">';
                    echo '<strong>Test de connexion PDO :</strong> ✅ Classe PDO disponible (connexion non testée - normal)';
                    echo '</div>';
                }
                
                echo '<div class="success">';
                echo '🎉 <strong>Votre configuration est correcte !</strong><br>';
                echo 'Vous pouvez maintenant supprimer ce fichier et votre application Laravel devrait fonctionner.';
                echo '</div>';
            }
        } else {
            echo '<div class="error">❌ PDO ou PDO_MySQL ne sont PAS activés</div>';
            echo '<div class="info">';
            echo '<strong>État des extensions :</strong><br>';
            echo 'PDO : ' . ($pdo_loaded ? '✅ Activé' : '❌ Non activé') . '<br>';
            echo 'PDO_MySQL : ' . ($pdo_mysql_loaded ? '✅ Activé' : '❌ Non activé') . '<br>';
            echo '</div>';
            echo '<div class="warning">';
            echo '<strong>⚠️ Action requise :</strong><br><br>';
            echo '<strong>Solution 1 :</strong> Téléchargez le fichier <code>.user.ini</code> à la racine du site<br>';
            echo '&nbsp;&nbsp;&nbsp;&nbsp;→ Le fichier <code>.user.ini</code> a été créé dans votre projet local<br>';
            echo '&nbsp;&nbsp;&nbsp;&nbsp;→ Téléchargez-le via FTP à la racine (même niveau que public/, app/, etc.)<br>';
            echo '&nbsp;&nbsp;&nbsp;&nbsp;→ Assurez-vous que le nom est exactement <code>.user.ini</code> (avec le point)<br><br>';
            echo '<strong>Solution 2 :</strong> Si .user.ini ne fonctionne pas, essayez <code>php.ini</code><br>';
            echo '&nbsp;&nbsp;&nbsp;&nbsp;→ Téléchargez le fichier <code>php.ini</code> à la racine<br><br>';
            echo '<strong>Solution 3 :</strong> Contactez le support O2Switch<br>';
            echo '&nbsp;&nbsp;&nbsp;&nbsp;→ Mentionnez que PDO est activé dans le panneau mais pas chargé par PHP<br>';
            echo '&nbsp;&nbsp;&nbsp;&nbsp;→ Demandez l\'activation via le fichier .user.ini ou php.ini<br><br>';
            echo '<strong>⏱️ Important :</strong> Attendez 5-10 minutes après chaque modification, puis rechargez cette page.';
            echo '</div>';
        }
        ?>
        
        <hr>
        <p><small>⚠️ <strong>SÉCURITÉ :</strong> Supprimez ce fichier après le diagnostic pour des raisons de sécurité.</small></p>
        <p><small>📖 Consultez <code>DEPANNAGE_PDO_O2SWITCH.md</code> pour plus de détails.</small></p>
    </div>
</body>
</html>
