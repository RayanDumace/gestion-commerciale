# 🔧 Dépannage : Erreur "Class 'PDO' not found" sur O2Switch

## 🎯 Problème

Vous obtenez l'erreur suivante sur votre site hébergé chez O2Switch :
```
Class "PDO" not found
```

**En local (WAMP), tout fonctionne** ✅  
**Sur O2Switch, l'erreur apparaît** ❌

## 🔍 Cause

L'extension PHP `PDO` n'est pas activée dans la configuration PHP de votre hébergement O2Switch. C'est un problème courant car certains hébergeurs n'activent pas toutes les extensions par défaut.

## ✅ Solutions (essayez dans cet ordre)

### Solution 1 : Via le Panneau O2Switch ⭐ RECOMMANDÉ

1. **Connectez-vous à votre panneau client O2Switch**
   - URL : https://www.o2switch.fr/clientarea.php
   - Identifiez-vous avec vos identifiants

2. **Trouvez la section "PHP" ou "Configuration PHP"**
   - Cherchez dans le menu : "PHP", "Configuration", "Paramètres PHP", ou similaire
   - Parfois dans "Outils" ou "Gestion"

3. **Activez les extensions suivantes** :
   - ✅ `pdo` (PDO - PHP Data Objects)
   - ✅ `pdo_mysql` (PDO MySQL Driver)

4. **Sauvegardez les modifications**
   - Cliquez sur "Enregistrer" ou "Sauvegarder"
   - Attendez **5-10 minutes** que les changements soient appliqués

5. **Vérifiez** avec le fichier de test (voir section "Vérification" ci-dessous)

### Solution 2 : Créer un fichier `.user.ini`

Si le panneau O2Switch ne permet pas d'activer les extensions :

1. **Connectez-vous en FTP/SFTP** sur votre serveur O2Switch
   - Utilisez FileZilla ou un client FTP similaire
   - Les identifiants FTP sont dans votre panneau O2Switch

2. **Naviguez vers la racine de votre site**
   - Généralement : `/home/votre-compte/www/` ou `/www/`
   - C'est le dossier qui contient `public/`, `app/`, `config/`, etc.

3. **Créez un fichier `.user.ini`** à la racine
   - Nom exact : `.user.ini` (avec le point au début)
   - Si votre client FTP ne permet pas de créer des fichiers commençant par un point :
     - Créez `user.ini` puis renommez-le en `.user.ini`

4. **Ajoutez ces lignes** dans `.user.ini` :

```ini
extension=pdo
extension=pdo_mysql
```

5. **Sauvegardez** et **attendez 5-10 minutes**

6. **Vérifiez** avec le fichier de test

### Solution 3 : Créer un fichier `php.ini` local

Si `.user.ini` ne fonctionne pas :

1. **Connectez-vous en FTP/SFTP**

2. **Créez un fichier `php.ini`** à la racine de votre site

3. **Ajoutez ces lignes** :

```ini
extension=pdo
extension=pdo_mysql
```

4. **Sauvegardez** et **attendez 5-10 minutes**

5. **Vérifiez** avec le fichier de test

### Solution 4 : Modifier le `.htaccess` (méthode alternative)

⚠️ **Cette méthode ne fonctionne que si `mod_php` est activé** (peut ne pas fonctionner avec PHP-FPM).

1. **Ouvrez le fichier `.htaccess`** à la racine de votre site (même niveau que `public/`)

2. **Ajoutez ces lignes AU DÉBUT** du fichier (avant les autres règles) :

```apache
# Activer PDO
<IfModule mod_php.c>
    php_value extension pdo
    php_value extension pdo_mysql
</IfModule>
```

3. **Sauvegardez** et **attendez quelques minutes**

4. **Vérifiez** avec le fichier de test

### Solution 5 : Contacter le Support O2Switch

Si aucune des solutions ci-dessus ne fonctionne :

1. **Connectez-vous à votre panneau O2Switch**

2. **Ouvrez un ticket de support** ou utilisez le chat

3. **Demandez explicitement** :
   ```
   Bonjour,
   
   J'ai besoin d'activer les extensions PHP suivantes pour mon site Laravel :
   - pdo
   - pdo_mysql
   
   Mon domaine : [votre-domaine.com]
   Identifiant client : [votre-id]
   
   Pouvez-vous activer ces extensions s'il vous plaît ?
   
   Merci
   ```

4. **Attendez la réponse** du support (généralement sous 24h)

## ✅ Vérification

Après avoir appliqué une solution, vérifiez que PDO est bien activé :

### Étape 1 : Créer le fichier de test

1. **Connectez-vous en FTP/SFTP**

2. **Créez un fichier `test_pdo.php`** dans le dossier `public/`

3. **Ajoutez ce code** :

```php
<?php
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test PDO - O2Switch</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { color: green; font-weight: bold; font-size: 18px; }
        .error { color: red; font-weight: bold; font-size: 18px; }
        .info { background: #f0f0f0; padding: 15px; margin: 15px 0; border-radius: 4px; }
        .warning { background: #fff3cd; padding: 15px; margin: 15px 0; border-radius: 4px; color: #856404; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Test des Extensions PDO</h1>
        
        <?php
        echo '<div class="info">';
        echo '<strong>PHP Version :</strong> ' . phpversion() . '<br>';
        echo '<strong>php.ini utilisé :</strong> ' . (php_ini_loaded_file() ?: 'Non trouvé') . '<br>';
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
                
                echo '<div class="success">';
                echo '🎉 Votre configuration est correcte ! Vous pouvez supprimer ce fichier.';
                echo '</div>';
            }
        } else {
            echo '<div class="error">❌ PDO ou PDO_MySQL ne sont PAS activés</div>';
            echo '<div class="info">';
            echo '<strong>PDO :</strong> ' . ($pdo_loaded ? '✅ Activé' : '❌ Non activé') . '<br>';
            echo '<strong>PDO_MySQL :</strong> ' . ($pdo_mysql_loaded ? '✅ Activé' : '❌ Non activé') . '<br>';
            echo '</div>';
            echo '<div class="warning">';
            echo '<strong>⚠️ Action requise :</strong><br>';
            echo '1. Essayez les solutions dans l\'ordre (Solution 1, puis 2, puis 3...)<br>';
            echo '2. Attendez 5-10 minutes après chaque modification<br>';
            echo '3. Rechargez cette page pour vérifier<br>';
            echo '4. Si rien ne fonctionne, contactez le support O2Switch';
            echo '</div>';
        }
        ?>
        
        <hr>
        <p><small>⚠️ <strong>SÉCURITÉ :</strong> Supprimez ce fichier après le diagnostic !</small></p>
    </div>
</body>
</html>
```

### Étape 2 : Accéder au fichier de test

1. **Ouvrez votre navigateur**

2. **Accédez à** : `https://votre-domaine.com/test_pdo.php`

3. **Vérifiez le résultat** :
   - ✅ **Si vous voyez "PDO et PDO_MySQL sont activés"** → PDO est activé !
   - ❌ **Si vous voyez "PDO ou PDO_MySQL ne sont PAS activés"** → Essayez la solution suivante

### Étape 3 : Supprimer le fichier de test

⚠️ **IMPORTANT** : Après vérification, **supprimez** `public/test_pdo.php` pour des raisons de sécurité.

## 🔄 Vider le cache Laravel

Après avoir activé PDO, videz le cache Laravel :

### Si vous avez accès SSH :

```bash
cd /home/votre-compte/www
php artisan config:clear
php artisan cache:clear
php artisan optimize:clear
```

### Si vous n'avez PAS accès SSH :

1. **Connectez-vous en FTP/SFTP**

2. **Supprimez ces fichiers/dossiers** :
   - `bootstrap/cache/config.php` (fichier)
   - `storage/framework/cache/data/*` (contenu du dossier, pas le dossier)
   - `storage/framework/views/*.php` (fichiers de cache des vues)

3. **Rechargez votre site** dans le navigateur

## ⏱️ Délais d'application

- **Changements via panneau O2Switch** : 5-10 minutes
- **Fichiers `.user.ini` ou `php.ini`** : 5-10 minutes
- **Modifications `.htaccess`** : Immédiat à quelques minutes

**Conseil** : Attendez toujours 10 minutes après une modification avant de vérifier à nouveau.

## 📋 Checklist de dépannage

- [ ] J'ai essayé la Solution 1 (Panneau O2Switch)
- [ ] J'ai attendu 10 minutes après la modification
- [ ] J'ai créé et testé `public/test_pdo.php`
- [ ] J'ai essayé la Solution 2 (`.user.ini`) si Solution 1 n'a pas fonctionné
- [ ] J'ai attendu 10 minutes après la modification
- [ ] J'ai retesté `public/test_pdo.php`
- [ ] J'ai essayé la Solution 3 (`php.ini`) si Solution 2 n'a pas fonctionné
- [ ] J'ai vidé le cache Laravel après activation
- [ ] J'ai supprimé `public/test_pdo.php` après vérification
- [ ] Mon site fonctionne maintenant correctement

## 🆘 Si rien ne fonctionne

1. **Contactez le support O2Switch** :
   - Via votre panneau client
   - Mentionnez explicitement : "J'ai besoin d'activer les extensions PHP `pdo` et `pdo_mysql`"
   - Fournissez votre nom de domaine et identifiant client

2. **Vérifiez la version PHP** :
   - O2Switch doit utiliser PHP 8.1 ou supérieur pour Laravel 12
   - Vérifiez dans votre panneau O2Switch

3. **Vérifiez les logs** :
   - Consultez `storage/logs/laravel.log` pour d'autres erreurs
   - Consultez les logs d'erreur PHP dans votre panneau O2Switch

## 📞 Ressources

- **Support O2Switch** : https://www.o2switch.fr/support/
- **Documentation O2Switch** : https://www.o2switch.fr/support/
- **Panneau client** : https://www.o2switch.fr/clientarea.php

---

**Bon dépannage ! 🚀**
