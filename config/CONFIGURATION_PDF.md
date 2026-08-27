# Configuration des informations entreprise pour les PDF

## 📋 Source des informations

**Important** : Les informations de l'entreprise affichées dans les PDF sont **automatiquement récupérées depuis la base de données** (table `parametre_societes`).

### Comment modifier les informations ?

Allez dans le module **"Paramètres Société"** de l'application pour modifier :
- Nom de l'entreprise
- Nom court
- Activité
- Adresse
- Téléphones (principal et secondaire)
- Email
- Site web
- Numéro de contribuable
- Centre de rattachement
- Contacts (3 personnes)

### Informations affichées dans le PDF

**En-tête :**
- Nom de l'entreprise
- Activité (comme slogan)
- Date d'export

**Pied de page :**
- Nom complet (avec nom court)
- Adresse complète
- Téléphone(s)
- Email
- Site web
- Numéro de contribuable

## 🎨 Personnalisation des couleurs et styles

Pour changer les couleurs du PDF, modifiez le fichier `config/pdf_export.php` :

```php
'couleurs' => [
    'primaire' => '#2563eb',      // Bleu principal
    'secondaire' => '#1e40af',    // Bleu foncé
    'accent' => '#60a5fa',        // Bleu clair
],
```

## 📸 Ajouter un logo

1. Placez votre logo dans le dossier `public/images/`
2. Le logo doit être au format PNG ou JPG
3. Taille recommandée : 200x80 pixels maximum
4. Configurez le chemin dans `.env` : `ENTREPRISE_LOGO="images/logo.png"`

## 🔄 Appliquer les modifications

Après avoir modifié les configurations, exécutez :

```bash
php artisan config:clear
php artisan config:cache
```

## ✅ Test

Exportez un PDF pour voir vos modifications :
1. Allez dans "Catégories d'Articles"
2. Cliquez sur "📄 Exporter"
3. Choisissez "PDF"
4. Vérifiez que les informations apparaissent correctement

## 📝 Valeurs par défaut

Si vous ne configurez pas ces valeurs, le système utilisera :
- **Nom** : ExSafe ERP
- **Slogan** : Système de Gestion Intégré
- **Pas d'adresse, téléphone ou email** (seul le nom s'affichera)

