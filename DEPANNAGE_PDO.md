# 🔧 Dépannage : Erreur "Class 'PDO' not found" (WAMP - Local)

> ⚠️ **Pour O2Switch (hébergement)** : Consultez `DEPANNAGE_PDO_O2SWITCH.md`

## Problème

L'erreur `Class "PDO" not found` signifie que l'extension PDO n'est pas activée dans le PHP utilisé par votre serveur web (Apache dans WAMP).

## Solution

### Étape 1 : Identifier le PHP utilisé par WAMP

1. Accédez à : **http://boza.em360.exceltax.org/phpinfo.php** (ou votre URL locale)
2. Cherchez la ligne **"Loaded Configuration File"** - c'est le chemin du `php.ini` utilisé par Apache
3. Notez ce chemin (ex: `C:\wamp64\bin\php\php8.3.28\php.ini`)

### Étape 2 : Activer les extensions PDO dans WAMP

#### Méthode 1 : Via l'interface WAMP (RECOMMANDÉ)

1. Cliquez sur l'icône **WAMP** dans la barre des tâches
2. Allez dans **PHP → Extensions PHP**
3. Vérifiez que ces extensions sont **cochées** :
   - ✅ `php_pdo`
   - ✅ `php_pdo_mysql`
4. Si elles ne sont pas cochées, cochez-les
5. **Redémarrez Apache** (WAMP → Redémarrer tous les services)

#### Méthode 2 : Via php.ini (si la méthode 1 ne fonctionne pas)

1. Ouvrez le fichier `php.ini` identifié à l'étape 1 (via WAMP → PHP → php.ini)
2. Cherchez les lignes suivantes (elles peuvent être commentées avec `;`) :
   ```ini
   ;extension=pdo
   ;extension=pdo_mysql
   ```
3. Décommentez-les en retirant le `;` :
   ```ini
   extension=pdo
   extension=pdo_mysql
   ```
4. Sauvegardez le fichier
5. **Redémarrez Apache** dans WAMP

### Étape 3 : Vérifier que PDO est activé

1. Accédez à nouveau à : **http://boza.em360.exceltax.org/phpinfo.php**
2. Cherchez la section **"PDO"** dans la page
3. Vous devriez voir :
   - ✅ PDO support : enabled
   - ✅ PDO drivers : mysql, sqlite

### Étape 4 : Vider le cache Laravel

Après avoir activé PDO, videz le cache Laravel :

```bash
php artisan config:clear
php artisan cache:clear
```

### Étape 5 : Supprimer le fichier phpinfo.php (SÉCURITÉ)

⚠️ **IMPORTANT** : Supprimez le fichier `public/phpinfo.php` après avoir terminé le diagnostic pour des raisons de sécurité.

## Vérification rapide

Pour vérifier rapidement si PDO est activé, créez un fichier test :

**public/test_pdo.php** :
```php
<?php
if (extension_loaded('pdo') && extension_loaded('pdo_mysql')) {
    echo "✅ PDO et PDO_MySQL sont activés";
} else {
    echo "❌ PDO ou PDO_MySQL ne sont pas activés";
    echo "<br>PDO : " . (extension_loaded('pdo') ? 'Oui' : 'Non');
    echo "<br>PDO_MySQL : " . (extension_loaded('pdo_mysql') ? 'Oui' : 'Non');
}
?>
```

Accédez à : **http://boza.em360.exceltax.org/test_pdo.php**

## Notes importantes

- Le PHP utilisé en ligne de commande peut être différent de celui utilisé par Apache
- Après toute modification de `php.ini`, vous **DEVEZ** redémarrer Apache
- Si vous avez plusieurs versions de PHP dans WAMP, assurez-vous d'activer les extensions dans la bonne version (celle utilisée par Apache)

## Si le problème persiste

1. Vérifiez les logs Apache : WAMP → Apache → Logs → Error Log
2. Vérifiez les logs Laravel : `storage/logs/laravel.log`
3. Assurez-vous que vous modifiez le bon `php.ini` (celui utilisé par Apache, pas celui de la CLI)
