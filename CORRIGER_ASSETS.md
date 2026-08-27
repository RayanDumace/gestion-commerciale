# 🔧 Corriger le problème des assets (404 sur /build/assets/)

## Problème

Les assets essaient de se charger depuis :
- ❌ `http://localhost/build/assets/` (INCORRECT)

Au lieu de :
- ✅ `http://localhost/BOZA/build/assets/` (CORRECT)

## ✅ Solution : Configurer ASSET_URL

### Étape 1 : Modifier le fichier `.env`

Ajoutez ou modifiez cette ligne dans votre fichier `.env` :

```env
APP_URL=http://localhost/BOZA
ASSET_URL=http://localhost/BOZA
```

### Étape 2 : Recréer le cache de configuration

```bash
php artisan config:cache
```

### Étape 3 : Vider le cache du navigateur

- Appuyez sur `Ctrl + Shift + Delete`
- Cochez "Images et fichiers en cache"
- Cliquez sur "Effacer les données"

### Étape 4 : Tester

Accédez à : **http://localhost/BOZA/public/**

Les assets devraient maintenant se charger correctement.

## 🔍 Vérifications

### Vérifier que les fichiers assets existent

Les fichiers doivent exister dans : `public/build/assets/`

Vérifiez avec :
```powershell
Test-Path "public\build\assets"
```

### Vérifier la configuration

```bash
php artisan config:show app.url
php artisan config:show app.asset_url
```

## ⚠️ Si ça ne fonctionne toujours pas

### Option 1 : Vérifier le manifest.json

Le fichier `public/build/manifest.json` doit contenir les références correctes aux assets.

### Option 2 : Recompiler les assets

Si nécessaire, recompilez les assets :

```bash
npm run build
```

### Option 3 : Vérifier les permissions

Assurez-vous que le dossier `public/build/` est accessible en lecture.

## 📝 Note importante

Quand vous accédez à l'application via `http://localhost/BOZA/public/`, les assets doivent être accessibles via `http://localhost/BOZA/public/build/assets/`.

Si vous utilisez le `.htaccess` à la racine pour rediriger vers `public/`, assurez-vous que les chemins sont corrects.

