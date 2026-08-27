<?php
// Test pour vérifier si le .htaccess fonctionne
// Placez ce fichier à la racine et accédez-y via http://localhost/BOZA/test_htaccess.php

echo "<h1>Test .htaccess</h1>";
echo "<p>Si vous voyez cette page, le fichier PHP fonctionne.</p>";
echo "<p>Le problème vient probablement du .htaccess qui ne redirige pas vers public/</p>";

// Vérifier si mod_rewrite est chargé
if (function_exists('apache_get_modules')) {
    $modules = apache_get_modules();
    if (in_array('mod_rewrite', $modules)) {
        echo "<p style='color: green;'>✓ mod_rewrite est activé</p>";
    } else {
        echo "<p style='color: red;'>✗ mod_rewrite n'est PAS activé</p>";
    }
} else {
    echo "<p style='color: orange;'>⚠ Impossible de vérifier mod_rewrite (fonction apache_get_modules non disponible)</p>";
}

echo "<hr>";
echo "<h2>Test d'accès direct</h2>";
echo "<p><a href='public/'>Accéder directement à public/</a></p>";
echo "<p><a href='public/index.php'>Accéder directement à public/index.php</a></p>";

