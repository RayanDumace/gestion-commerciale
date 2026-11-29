<?php

test('les actions dependantes du statut gerent les bc annules et le filtre de recherche', function (): void {
    $component = file_get_contents(__DIR__.'/../../resources/js/components/viewsExSafe/ConsultBonCommande.vue');

    expect($component)
        ->toContain("const estAnnule = (bc) => ['annule', 'annulee', 'annulé', 'annulée'].includes(bc?.statut);")
        ->toContain("(estAnnule(bc) || ['brouillon', 'en_attente'].includes(bc?.statut))")
        ->toContain('const filtreRechercheActif = () =>')
        ->toContain('const reafficherBC = (bc) =>')
        ->toContain('bonsCommande.value = filtrerBonsCommandesMasques(bcsResponse.data, afficherMasques);')
        ->toContain('v-if="!estMasque(bc)"')
        ->toContain('@click="reafficherBC(bc)"')
        ->toContain('Masqué de la liste');
});

test('la pagination revient a la premiere page et affiche le total du filtre', function (): void {
    $component = file_get_contents(__DIR__.'/../../resources/js/components/viewsExSafe/ConsultBonCommande.vue');

    expect($component)
        ->toContain('const identifiantRequete = ++derniereRequeteDonnees;')
        ->toContain('if (identifiantRequete !== derniereRequeteDonnees)')
        ->toContain('Affichage de {{ pagination.from || 0 }} à {{ pagination.to || 0 }} sur {{ pagination.total }} bon(s) de commande')
        ->toContain('pagination.current_page = 1;')
        ->toContain('const rechercher = () => {');
});
