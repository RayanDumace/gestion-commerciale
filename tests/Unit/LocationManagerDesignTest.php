<?php

$contenu = (string) file_get_contents(__DIR__.'/../../resources/js/components/viewsExSafe/LocationManager.vue');

test('la vue locations utilise une identité visuelle moderne et fluide', function () use ($contenu): void {
    expect($contenu)
        ->toContain('bg-linear-to-br from-slate-50 via-white to-indigo-50/40')
        ->toContain('bg-linear-to-r from-indigo-600 via-indigo-600 to-violet-600')
        ->toContain('rounded-3xl')
        ->toContain('backdrop-blur-sm')
        ->toContain('transition hover:-translate-y-0.5')
        ->toContain('@keyframes entree-modale')
        ->toContain('prefers-reduced-motion: reduce')
        ->not->toContain('bg-gradient-to-r');
});

test('les champs obligatoires de la location sont signalés', function () use ($contenu): void {
    expect($contenu)
        ->toContain('Les champs marqués')
        ->toContain('Client <span class="text-rose-500">*</span>')
        ->toContain('Agence <span class="text-rose-500">*</span>')
        ->toContain('Mode facturation <span class="text-rose-500">*</span>')
        ->toContain('Article <span class="text-rose-500">*</span>')
        ->toContain('Qté <span class="text-rose-500">*</span>')
        ->toContain('PU <span class="text-rose-500">*</span>')
        ->toContain('Date début <span class="text-rose-500">*</span>')
        ->toContain('Date fin prévue <span class="text-rose-500">*</span>');
});

test('le tableau des articles est épuré et lisible', function () use ($contenu): void {
    expect($contenu)
        ->not->toContain('Nom article (manuel)')
        ->not->toContain('v-model="l.taux_tva"')
        ->not->toContain('PU HT <span class="text-rose-500">*</span>')
        ->not->toContain('Tarif global HT')
        ->not->toContain('Tarif journalier HT')
        ->not->toContain('Tarif / km HT')
        ->toContain('Tarif global')
        ->toContain('Tarif journalier <span class="text-rose-500">*</span>')
        ->toContain('Tarif / km')
        ->toContain('divide-y divide-slate-100')
        ->toContain('<span class="md:hidden">Ligne </span>{{ i + 1 }}');
});

test('la durée de facturation est calculée depuis les dates choisies', function () use ($contenu): void {
    expect($contenu)
        ->toContain('dureeJoursCalculee')
        ->toContain('montantJournalierEstime')
        ->toContain('Durée calculée automatiquement')
        ->toContain('Date fin prévue : elle doit être postérieure à la date de début.')
        ->toContain('Tarif journalier : saisissez un montant supérieur à 0.');
});

test('la recherche d’article affiche le nom avant le code', function () use ($contenu): void {
    expect($contenu)
        ->toContain("l._articleSearch = a.nom || '';")
        ->toContain('<span class="block truncate text-xs font-semibold text-slate-800">{{ a.nom }}</span>')
        ->toContain('const largeur = Math.max(200, Math.min(Math.max(rect.width, 340), window.innerWidth - 16));')
        ->not->toContain('{{ a.code }} - ');
});

test('les lignes d’articles n’ont pas de défilement horizontal et restent alignées', function () use ($contenu): void {
    expect($contenu)
        ->toContain('2xl:grid-cols-[minmax(0,1fr)_360px]')
        ->toContain(
            'md:grid-cols-[2rem_minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,0.55fr)_minmax(0,0.55fr)_minmax(0,0.85fr)_minmax(0,0.9fr)_2.25rem]',
        )
        ->toContain('md:items-center md:gap-2 md:px-2 md:py-2.5')
        ->toContain('h-9 w-full min-w-0 rounded-lg border-slate-200 bg-white px-2 text-xs shadow-sm')
        ->not->toContain('min-w-[900px]')
        ->not->toContain('overflow-x-auto rounded-2xl');
});

test('le formulaire location a un champ échéance pour solder la créance', function () use ($contenu): void {
    expect($contenu)
        ->toContain('Échéance pour solder')
        ->toContain('v-model="form.date_echeance"')
        ->toContain('date_echeance');
});

test('les champs obligatoires des opérations sont signalés', function () use ($contenu): void {
    expect($contenu)
        ->toContain('Type de retour <span class="text-rose-500">*</span>')
        ->toContain('Nombre de jours ajoutés <span class="text-rose-500">*</span>')
        ->toContain('Motif de fin <span class="text-rose-500">*</span>')
        ->toContain('Montant HT <span class="text-rose-500">*</span>')
        ->toContain('Montant TTC <span class="text-rose-500">*</span>');
});

test('la ville est une saisie libre et facultative', function () use ($contenu): void {
    expect($contenu)
        ->toContain('Ville <span class="font-normal text-slate-400">(facultatif)</span>')
        ->toContain('v-model="form.ville_libre"')
        ->toContain('maxlength="100"')
        ->toContain('placeholder="Ex. Douala, Yaoundé, Kribi..."')
        ->not->toContain('v-model="form.ville_id"')
        ->not->toContain('formData.villes');
});

test('le redesign ne supprime pas la logique de pagination existante', function () use ($contenu): void {
    expect($contenu)
        ->toContain('derniereRequeteLocations')
        ->toContain('identifiantRequete !== derniereRequeteLocations')
        ->toContain('v-if="pagination.total > 0"')
        ->toContain('reinitialiserFiltres')
        ->toContain('aDesFiltresActifs');
});

test('les filtres de locations couvrent les champs principaux', function () use ($contenu): void {
    expect($contenu)
        ->toContain('v-model="filters.agence_id"')
        ->toContain('v-model="filters.mode_paiement_id"')
        ->toContain('v-model="filters.mode_facturation"')
        ->toContain('v-model="filters.caution"')
        ->toContain('v-model="filters.statut_caution"')
        ->toContain('v-model="filters.prorata"')
        ->toContain('v-model="filters.commercial_id"')
        ->toContain('v-model="filters.vendeur_id"')
        ->toContain('v-model="filters.periode_champ"')
        ->toContain('periode_champ: filters.periode_champ');
});

test('les actions cloner et supprimer sont disponibles sans retrait de liste', function () use ($contenu): void {
    expect($contenu)
        ->toContain("handleMenuAction('cloner')")
        ->toContain("handleMenuAction('supprimer')")
        ->toContain('clonerLocation(loc)')
        ->toContain('demanderSuppression(loc)')
        ->toContain('axiosInstance.delete(`/api/locations/')
        ->toContain('estSupprimable')
        ->toContain('Une location déjà validée ou en cours ne peut pas être supprimée.')
        ->not->toContain("handleMenuAction('masquer')")
        ->not->toContain('demanderMasquage(loc)')
        ->not->toContain('Retirer de la liste');
});

test('le modal de clôture est moderne, lisible et affiche les totaux de retour', function () use ($contenu): void {
    expect($contenu)
        ->toContain('from-emerald-600 via-emerald-600 to-teal-600')
        ->toContain('terminerTotaux')
        ->toContain('terminerPeutCloturer')
        ->toContain('toutRetournerTerminer')
        ->toContain('Tout marquer retourné')
        ->toContain('État de retour des articles')
        ->toContain('Les quantités saisies dépassent le restant.');
});

test('les prolongations sont enregistrées en attente puis appliquées avec dates avant et après', function () use ($contenu): void {
    expect($contenu)
        ->toContain('Enregistrer la demande')
        ->toContain('Enregistrer en attente')
        ->toContain('en attente d’application')
        ->toContain('La demande sera enregistrée en attente')
        ->toContain('function appliquerProlongation')
        ->toContain('/appliquer`')
        ->toContain('Appliquer maintenant')
        ->toContain('Prolongation appliquée avec succès.')
        ->toContain('formatDateHeure')
        ->toContain('Fin avant')
        ->toContain('Fin après')
        ->toContain('Date de fin avant')
        ->toContain('Date de fin après')
        ->toContain('En attente')
        ->toContain('Appliquée')
        ->toContain('prolongations_en_attente_count')
        ->toContain('sortie de stock à l’application');
});

test('l’en-tête du modal prolongation est mis en avant avec les infos de la location', function () use ($contenu): void {
    expect($contenu)
        ->toContain('Prolongation / Avenant</h3>')
        ->toContain('Validée le {{ formatDateHeure(selected.date_validation) }}')
        ->toContain('Fin prévue : {{ formatDateHeure(selected.date_fin_prevue) }}')
        ->toContain('aria-label="Fermer"')
        ->toContain('rounded-2xl bg-white/15 ring-1 ring-white/30');
});

test('les articles ajoutés par avenant utilisent une recherche avec suggestions', function () use ($contenu): void {
    expect($contenu)
        ->toContain('v-model="l._articleSearch"')
        ->toContain('Rechercher un article...')
        ->toContain('@mousedown.prevent="selectArticle(articleDropdown.line, a)"')
        ->toContain('filteredArticlesForLine(articleDropdown.line)')
        ->toContain('openArticleList(l, $event, selected?.agence_id)')
        ->not->toContain('— Choisir un article —')
        ->not->toContain('selectProlongationArticle');
});

test('le modal prolongation à impact financier propose une échéance pour solder la créance', function () use ($contenu): void {
    expect($contenu)
        ->toContain('Échéance pour solder la créance')
        ->toContain('v-model="prolongationForm.date_echeance"')
        ->toContain('C’est une créance à part');
});

test('le modal de prolongation affiche montant à ajouter, ancien et nouveau sans TVA', function () use ($contenu): void {
    expect($contenu)
        ->toContain('Montant à ajouter')
        ->toContain('Montant de base')
        ->toContain('Nouveau montant')
        ->toContain('prolongationMontantActuel')
        ->toContain('prolongationMontantAjoute')
        ->toContain('prolongationMontantFinal')
        ->toContain('prolongationAncien')
        ->toContain('prolongationNouveau')
        ->toContain('openEditProlongation')
        ->toContain('editingProlongationId')
        ->toContain('Modifier')
        ->not->toContain('Montant estimé')
        ->not->toContain('Suggestion auto :');
});
