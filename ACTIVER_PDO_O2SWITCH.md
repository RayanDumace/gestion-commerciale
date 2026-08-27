# 🚀 Guide Rapide : Activer PDO sur O2Switch

## ✅ Étape 1 : Créer le fichier `.user.ini`

### Option A : Via FTP (RECOMMANDÉ)

1. **Connectez-vous en FTP/SFTP** sur votre serveur O2Switch
   - Utilisez FileZilla ou votre client FTP préféré
   - Les identifiants FTP sont dans votre panneau O2Switch

2. **Naviguez vers la racine de votre site**
   - C'est le dossier qui contient `public/`, `app/`, `config/`, `artisan`, etc.
   - Généralement : `/home/votre-compte/www/` ou `/www/`

3. **Créez un nouveau fichier** nommé `.user.ini`
   - ⚠️ **Important** : Le nom doit commencer par un point (`.user.ini`)
   - Si votre client FTP ne permet pas de créer des fichiers commençant par un point :
     - Créez d'abord `user.ini` (sans point)
     - Puis renommez-le en `.user.ini` (avec le point)

4. **Ouvrez `.user.ini`** et ajoutez ces **2 lignes exactes** :

```ini
extension=pdo
extension=pdo_mysql
```

5. **Sauvegardez** le fichier

6. **Attendez 5-10 minutes** pour que les changements soient appliqués

### Option B : Utiliser le fichier modèle

1. **Téléchargez** le fichier `user.ini.example` depuis votre projet local
2. **Renommez-le** en `.user.ini` (avec le point au début)
3. **Téléchargez-le** à la racine de votre site sur O2Switch (même niveau que `public/`)
4. **Attendez 5-10 minutes**

## ✅ Étape 2 : Vérifier que PDO est activé

1. **Attendez 5-10 minutes** après avoir créé le fichier `.user.ini`

2. **Accédez à** : `https://boza.em360.exceltax.org/test_pdo_o2switch.php`

3. **Vous devriez voir** :
   ```
   ✅ PDO et PDO_MySQL sont activés !
   Drivers PDO disponibles : mysql, sqlite
   🎉 Votre configuration est correcte !
   ```

4. **Si vous voyez toujours "❌ PDO ou PDO_MySQL ne sont PAS activés"** :
   - Vérifiez que le fichier s'appelle bien `.user.ini` (avec le point)
   - Vérifiez qu'il est bien à la racine (même niveau que `public/`)
   - Vérifiez le contenu (2 lignes exactes : `extension=pdo` et `extension=pdo_mysql`)
   - Attendez encore 5 minutes et rechargez la page
   - Essayez la Solution 3 ci-dessous

## ✅ Étape 3 : Si `.user.ini` ne fonctionne pas

### Solution Alternative : Créer un fichier `php.ini`

1. **Créez un fichier `php.ini`** à la racine (même niveau que `.user.ini`)
2. **Ajoutez les mêmes lignes** :

```ini
extension=pdo
extension=pdo_mysql
```

3. **Sauvegardez** et attendez 5-10 minutes
4. **Vérifiez** avec `test_pdo_o2switch.php`

## ✅ Étape 4 : Vider le cache Laravel

Après avoir activé PDO, videz le cache Laravel :

### Si vous avez accès SSH :

```bash
cd /home/votre-compte/www
php artisan config:clear
php artisan cache:clear
php artisan optimize:clear
```

### Si vous n'avez PAS accès SSH :

1. **Connectez-vous en FTP**
2. **Supprimez ces fichiers** :
   - `bootstrap/cache/config.php`
   - Contenu de `storage/framework/cache/data/` (les fichiers, pas le dossier)
   - Fichiers `.php` dans `storage/framework/views/`

3. **Rechargez votre site** dans le navigateur

## ✅ Étape 5 : Supprimer le fichier de test

⚠️ **IMPORTANT** : Après vérification, **supprimez** `public/test_pdo_o2switch.php` pour des raisons de sécurité.

## 🆘 Si rien ne fonctionne

**Contactez le support O2Switch** :

1. Connectez-vous à votre panneau : https://www.o2switch.fr/clientarea.php
2. Ouvrez un ticket de support
3. Demandez explicitement :
   ```
   Bonjour,
   
   J'ai besoin d'activer les extensions PHP suivantes pour mon site Laravel :
   - pdo
   - pdo_mysql
   
   Mon domaine : boza.em360.exceltax.org
   Version PHP : 8.3.28
   php.ini utilisé : /opt/alt/php83/etc/php.ini
   
   Pouvez-vous activer ces extensions s'il vous plaît ?
   
   Merci
   ```

## 📋 Checklist

- [ ] Fichier `.user.ini` créé à la racine du site
- [ ] Contenu : `extension=pdo` et `extension=pdo_mysql`
- [ ] Attendu 5-10 minutes après création
- [ ] Testé avec `test_pdo_o2switch.php` → ✅ PDO activé
- [ ] Cache Laravel vidé
- [ ] Fichier de test supprimé
- [ ] Site fonctionne correctement

---

**Bon courage ! 🚀**
