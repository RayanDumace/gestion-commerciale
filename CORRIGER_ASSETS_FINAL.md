# 🔧 Corriger les assets : Erreur 404 sur /BOZA/public/assets/

## Problème

Les assets essaient de se charger depuis :
- ❌ `http://localhost/BOZA/public/assets/` (INCORRECT)

Au lieu de :
- ✅ `http://localhost/BOZA/public/build/assets/` (CORRECT)

## ✅ Solution : Recompiler les assets

### Étape 1 : Vérifier la configuration

Le fichier `vite.config.ts` doit avoir :
```typescript
base: '/BOZA/public/',
```

✅ C'est déjà correct !

### Étape 2 : Vérifier le fichier .env

Assurez-vous que votre `.env` contient :
```env
APP_URL=http://localhost/BOZA/public
```

### Étape 3 : Recompiler les assets

**IMPORTANT** : Les assets doivent être recompilés avec la nouvelle configuration :

```bash
npm run build
```

Cela va :
- Générer les assets dans `public/build/assets/`
- Créer le `manifest.json` avec les bons chemins
- Configurer les URLs correctement

### Étape 4 : Recréer le cache Laravel

```bash
php artisan config:cache
```

### Étape 5 : Vider le cache du navigateur

- Appuyez sur `Ctrl + Shift + Delete`
- Cochez "Images et fichiers en cache"
- Cliquez sur "Effacer les données"

### Étape 6 : Tester

Accédez à : **http://localhost/BOZA/public/**

Les assets devraient maintenant se charger correctement.

## 🔍 Vérifications

### Vérifier que les assets sont compilés

Les fichiers doivent exister dans : `public/build/assets/`

Vérifiez avec :
```powershell
Get-ChildItem "public\build\assets" | Select-Object -First 5 Name
```

### Vérifier le manifest.json

Le fichier `public/build/manifest.json` doit contenir les références aux assets avec les bons chemins.

### Vérifier la configuration

```bash
php artisan config:show app.url
```

Devrait afficher : `http://localhost/BOZA/public`

## ⚠️ Note Importante

**Les assets doivent être recompilés** après chaque modification de `vite.config.ts` ou changement de `base`. C'est pourquoi vous obtenez une erreur 404 - les assets ont été compilés avec l'ancienne configuration.

## 📝 Résumé

1. ✅ `vite.config.ts` : `base: '/BOZA/public/'` (déjà fait)
2. ✅ `.env` : `APP_URL=http://localhost/BOZA/public`
3. ⚠️ **À FAIRE** : `npm run build` (recompiler les assets)
4. ⚠️ **À FAIRE** : `php artisan config:cache` (recréer le cache)
5. ⚠️ **À FAIRE** : Vider le cache du navigateur
6. ✅ Tester : `http://localhost/BOZA/public/`

