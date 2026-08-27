# 🚀 Solution Rapide : Activer PDO sur O2Switch (PHP 8.4)

## ⚠️ Problème
PDO est activé dans le panneau O2Switch mais PHP ne le charge pas.

## ✅ Solution Immédiate

### Étape 1 : Télécharger le fichier `.user.ini`

1. **Connectez-vous en FTP/SFTP** sur O2Switch
   - Utilisez FileZilla ou votre client FTP
   - Identifiants dans votre panneau O2Switch

2. **Naviguez vers la racine de votre site**
   - C'est le dossier qui contient `public/`, `app/`, `config/`, `artisan`, etc.
   - Généralement : `/home/votre-compte/www/` ou `/www/`

3. **Téléchargez le fichier `.user.ini`**
   - Le fichier `.user.ini` a été créé dans votre projet local
   - Téléchargez-le à la racine (même niveau que `public/`)
   - ⚠️ **Important** : Le nom doit être exactement `.user.ini` (avec le point au début)
   - Si votre client FTP ne permet pas de créer des fichiers commençant par un point :
     - Téléchargez d'abord `user.ini` (sans point)
     - Puis renommez-le en `.user.ini` (avec le point) via FTP

4. **Vérifiez le contenu du fichier** (doit contenir) :
   ```ini
   extension=pdo
   extension=pdo_mysql
   ```

5. **Attendez 5-10 minutes** pour que les changements soient appliqués

### Étape 2 : Vérifier que PDO est activé

1. **Accédez à** : `https://boza.em360.exceltax.org/test_pdo_o2switch.php`

2. **Vous devriez voir** :
   - ✅ PDO et PDO_MySQL sont activés !
   - Drivers PDO disponibles : mysql, sqlite
   - 🎉 Votre configuration est correcte !

3. **Si vous voyez toujours "❌ PDO ou PDO_MySQL ne sont PAS activés"** :
   - Vérifiez que le fichier s'appelle bien `.user.ini` (avec le point)
   - Vérifiez qu'il est bien à la racine (même niveau que `public/`)
   - Vérifiez le contenu (2 lignes exactes)
   - Attendez encore 5 minutes et rechargez la page
   - Essayez la Solution Alternative ci-dessous

### Étape 3 : Si `.user.ini` ne fonctionne pas

**Solution Alternative : Créer un fichier `php.ini`**

1. **Téléchargez le fichier `php.ini`** (créé dans votre projet local)
2. **Placez-le à la racine** (même niveau que `.user.ini`)
3. **Attendez 5-10 minutes**
4. **Vérifiez** avec `test_pdo_o2switch.php`

### Étape 4 : Vider le cache Laravel

Après avoir activé PDO, videz le cache Laravel :

**Si vous avez accès SSH :**
```bash
cd /home/votre-compte/www
php artisan config:clear
php artisan cache:clear
php artisan optimize:clear
```

**Si vous n'avez PAS accès SSH :**

1. **Connectez-vous en FTP**
2. **Supprimez ces fichiers** :
   - `bootstrap/cache/config.php`
   - Contenu de `storage/framework/cache/data/` (les fichiers, pas le dossier)
   - Fichiers `.php` dans `storage/framework/views/`
3. **Rechargez votre site** dans le navigateur

### Étape 5 : Supprimer le fichier de test

⚠️ **IMPORTANT** : Après vérification, **supprimez** `public/test_pdo_o2switch.php` pour des raisons de sécurité.

## 🆘 Si rien ne fonctionne

**Contactez le support O2Switch** :

1. Connectez-vous à votre panneau : https://www.o2switch.fr/clientarea.php
2. Ouvrez un ticket de support
3. Demandez explicitement :
   ```
   Bonjour,
   
   J'ai activé les extensions PDO et PDO_MySQL dans le panneau, mais PHP ne les charge pas.
   
   Mon domaine : boza.em360.exceltax.org
   Version PHP : 8.4.15
   php.ini utilisé : /opt/alt/php84/etc/php.ini
   
   J'ai créé un fichier .user.ini à la racine avec :
   extension=pdo
   extension=pdo_mysql
   
   Mais les extensions ne sont toujours pas chargées. Pouvez-vous vérifier la configuration ?
   
   Merci
   ```

## 📋 Checklist

- [ ] Fichier `.user.ini` téléchargé à la racine du site
- [ ] Nom exact : `.user.ini` (avec le point)
- [ ] Contenu : `extension=pdo` et `extension=pdo_mysql`
- [ ] Attendu 5-10 minutes après téléchargement
- [ ] Testé avec `test_pdo_o2switch.php` → ✅ PDO activé
- [ ] Cache Laravel vidé
- [ ] Fichier de test supprimé
- [ ] Site fonctionne correctement

---

**Bon courage ! 🚀**
