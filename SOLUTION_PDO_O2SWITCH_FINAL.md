# 🔧 Solution Finale : Activer PDO sur O2Switch PHP 8.4

## ⚠️ Problème
Les fichiers `.user.ini` et `php.ini` sont présents mais PDO n'est toujours pas chargé.

## ✅ Solution : Utiliser les chemins complets

Sur O2Switch avec PHP 8.4, il faut parfois spécifier le chemin complet des extensions.

### Étape 1 : Modifier le fichier `.user.ini` sur le serveur

1. **Connectez-vous en FTP**
2. **Ouvrez le fichier `.user.ini`** à la racine (clic droit → Modifier)
3. **Remplacez tout le contenu** par :

```ini
extension=/opt/alt/php84/usr/lib64/php/modules/pdo.so
extension=/opt/alt/php84/usr/lib64/php/modules/pdo_mysql.so
```

4. **Sauvegardez** le fichier
5. **Attendez 5-10 minutes**

### Étape 2 : Alternative - Modifier `php.ini`

Si `.user.ini` ne fonctionne toujours pas :

1. **Ouvrez le fichier `php.ini`** à la racine
2. **Remplacez tout le contenu** par :

```ini
extension=/opt/alt/php84/usr/lib64/php/modules/pdo.so
extension=/opt/alt/php84/usr/lib64/php/modules/pdo_mysql.so
```

3. **Sauvegardez** et attendez 5-10 minutes

### Étape 3 : Vérifier

Testez : `https://boza.em360.exceltax.org/test_pdo_o2switch.php`

Vous devriez voir :
- ✅ PDO et PDO_MySQL sont activés !

## 🔄 Si ça ne fonctionne toujours pas

### Option 1 : Vérifier que les fichiers .so existent

Créez un fichier `public/test_extensions.php` :

```php
<?php
$ext_dir = '/opt/alt/php84/usr/lib64/php/modules';
echo "Extension dir: $ext_dir<br>";
echo "pdo.so existe: " . (file_exists("$ext_dir/pdo.so") ? "OUI" : "NON") . "<br>";
echo "pdo_mysql.so existe: " . (file_exists("$ext_dir/pdo_mysql.so") ? "OUI" : "NON") . "<br>";
?>
```

### Option 2 : Contacter le support O2Switch

Si rien ne fonctionne, contactez le support avec ce message :

```
Bonjour,

J'ai activé PDO dans le panneau O2Switch, mais PHP ne charge pas les extensions.

J'ai créé un fichier .user.ini à la racine avec :
extension=/opt/alt/php84/usr/lib64/php/modules/pdo.so
extension=/opt/alt/php84/usr/lib64/php/modules/pdo_mysql.so

Mais les extensions ne sont toujours pas chargées.

Domaine : boza.em360.exceltax.org
PHP : 8.4.15
Extension dir : /opt/alt/php84/usr/lib64/php/modules
php.ini : /opt/alt/php84/etc/php.ini

Pouvez-vous vérifier pourquoi les extensions ne sont pas chargées malgré la configuration ?

Merci
```

## 📋 Checklist

- [ ] Fichier `.user.ini` modifié avec chemins complets
- [ ] Contenu : `extension=/opt/alt/php84/usr/lib64/php/modules/pdo.so`
- [ ] Attendu 5-10 minutes
- [ ] Testé avec `test_pdo_o2switch.php`
- [ ] Si échec : Essayé `php.ini` avec chemins complets
- [ ] Si échec : Contacté le support O2Switch

---

**Bon courage ! 🚀**
