# Guide des Modèles de Factures Complets

## Introduction

Les modèles de factures complets permettent d'utiliser un design personnalisé unique pour vos factures, au lieu du système modulaire (header + corps + footer).

## Comment créer un nouveau modèle

1. **Créez un fichier `.blade.php`** dans ce dossier (`resources/views/pdf/factures-completes/`)
2. **Nommez-le** avec un nom descriptif (ex: `word-modele-1.blade.php`)
3. **Ajoutez-le** à la liste dans `ParametreSociete.vue` (section `modelesComplets`)

## Variables disponibles

### `$facture` - Objet facture
- `$facture->code_facture` : Numéro de facture
- `$facture->date_facture` : Date de facturation (Carbon)
- `$facture->date_echeance` : Date d'échéance (Carbon)
- `$facture->montant_ht` : Montant HT
- `$facture->montant_tva` : Montant TVA
- `$facture->montant_ttc` : Montant TTC
- `$facture->remise` : Remise
- `$facture->montant_precompte` : Précompte
- `$facture->acompte` : Acompte
- `$facture->commentaire` : Commentaire
- `$facture->commentaire_impression` : Commentaire d'impression
- `$facture->client` : Objet client (relation)
- `$facture->lignes` : Collection des lignes de facture
- `$facture->agence` : Agence (relation)

### `$facture->client` - Informations client
- `$facture->client->nom` : Nom du client
- `$facture->client->nui` : NUI
- `$facture->client->adresse` : Adresse
- `$facture->client->telephone` : Téléphone
- `$facture->client->email` : Email

### `$facture->lignes` - Lignes de facture
Chaque ligne contient :
- `$ligne->nom` : Nom de l'article
- `$ligne->description` : Description
- `$ligne->quantite` : Quantité
- `$ligne->unite` : Unité
- `$ligne->prix_vente_ht` : Prix HT
- `$ligne->taux_tva` : Taux TVA
- `$ligne->total_ligne_ttc` : Total ligne TTC

### `$entreprise` - Informations entreprise
- `$entreprise->nom` : Nom de l'entreprise
- `$entreprise->adresse` : Adresse
- `$entreprise->email` : Email
- `$entreprise->tel_1`, `$entreprise->tel_2` : Téléphones
- Et tous les autres champs de `ParametreSociete`

## Partials réutilisables (optionnel)

Vous pouvez utiliser les partials créés pour éviter la duplication :

```blade
@include('pdf.partials.facture.client-info', ['facture' => $facture])
@include('pdf.partials.facture.facture-info', ['facture' => $facture])
@include('pdf.partials.facture.articles-table', ['facture' => $facture])
@include('pdf.partials.facture.totals-summary', ['facture' => $facture])
@include('pdf.partials.facture.commentaires', ['facture' => $facture])
```

## Exemple complet

Voir les modèles existants dans ce dossier pour des exemples.

## Limitations DomPDF

- Utilisez des `<table>` pour la mise en page (pas de flexbox/grid)
- Styles inline recommandés
- Polices limitées (DejaVu Sans par défaut)
- Pas de CSS avancé (transitions, animations, etc.)

