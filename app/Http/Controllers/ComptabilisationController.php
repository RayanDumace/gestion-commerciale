<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Models\Client;

class ComptabilisationController extends Controller
{
    /**
     * Récupérer les règles de comptabilisation
     */
    public function getRegles()
    {
        $regles = Cache::get('comptabilisation_regles', [
            'compte_vente' => '707',
            'compte_tva' => '4457',
            'compte_banque' => '521',
            'compte_remise' => '709',
            'compte_remise_base' => '709',
            'compte_client_base' => '411',
            'compte_fournisseur_base' => '401',
            'compte_article_vente_base' => '707',
            'compte_article_achat_base' => '607',
            'compte_banque_base' => '521',
            'compte_tva_base' => '4457'
        ]);

        return response()->json($regles);
    }

    /**
     * Sauvegarder les règles de comptabilisation
     */
    public function saveRegles(Request $request)
    {
        $request->validate([
            'compte_vente' => 'required|string|max:20',
            'compte_tva' => 'required|string|max:20',
            'compte_banque' => 'required|string|max:20',
            'compte_remise' => 'required|string|max:20',
            'compte_remise_base' => 'required|string|max:20',
            'compte_client_base' => 'required|string|max:20',
            'compte_fournisseur_base' => 'required|string|max:20',
            'compte_article_vente_base' => 'required|string|max:20',
            'compte_article_achat_base' => 'required|string|max:20',
            'compte_banque_base' => 'required|string|max:20',
            'compte_tva_base' => 'required|string|max:20',
        ]);

        $regles = $request->only([
            'compte_vente',
            'compte_tva',
            'compte_banque',
            'compte_remise',
            'compte_remise_base',
            'compte_client_base',
            'compte_fournisseur_base',
            'compte_article_vente_base',
            'compte_article_achat_base',
            'compte_banque_base',
            'compte_tva_base'
        ]);

        // Sauvegarder en cache
        Cache::put('comptabilisation_regles', $regles, now()->addYear());

        return response()->json([
            'message' => 'Règles de comptabilisation sauvegardées avec succès',
            'regles' => $regles
        ]);
    }

    /**
     * Valider un compte comptable
     */
    public function validerCompte(Request $request)
    {
        $request->validate([
            'numero' => 'required|string|max:20'
        ]);

        $numero = $request->numero;

        // Vérifier si le compte existe dans le plan comptable actif
        $planComptable = \App\Models\PlanComptable::where('actif', true)->first();

        if (!$planComptable) {
            return response()->json(['error' => 'Aucun plan comptable actif trouvé'], 404);
        }

        $compte = $planComptable->comptes()
            ->where('numero', $numero)
            ->first();

        if (!$compte) {
            return response()->json([
                'valide' => false,
                'message' => 'Ce compte n\'existe pas dans le plan comptable'
            ]);
        }

        return response()->json([
            'valide' => true,
            'compte' => $compte
        ]);
    }

    /**
     * Générer un nouveau compte client
     */
    public function genererCompteClient(Request $request)
    {
        // Récupérer la structure de base configurée
        $regles = Cache::get('comptabilisation_regles', [
            'compte_client_base' => '411'
        ]);

        $compteBase = $regles['compte_client_base'] ?? '411';

        // Générer automatiquement un compte client en se basant sur les clients existants
        $dernierClient = \App\Models\Client::where('code', 'like', $compteBase . '%')
            ->orderBy('code', 'desc')
            ->first();

        if ($dernierClient) {
            // Extraire le numéro après le préfixe de base
            $numero = (int)substr($dernierClient->code, strlen($compteBase)) + 1;
        } else {
            $numero = 1;
        }

        $codeClient = $compteBase . str_pad($numero, 3, '0', STR_PAD_LEFT);

        return response()->json(['code' => $codeClient]);
    }

    /**
     * Générer un nouveau code commercial
     */
    public function genererCodeCommercial(Request $request)
    {
        // Récupérer la structure de base configurée
        $regles = Cache::get('comptabilisation_regles', [
            'compte_commercial_base' => 'COM'
        ]);

        $prefixeBase = $regles['compte_commercial_base'] ?? 'COM';

        // Générer automatiquement un code commercial en se basant sur les commerciaux existants
        $dernierCommercial = \App\Models\Commercial::where('code', 'like', $prefixeBase . '%')
            ->orderBy('code', 'desc')
            ->first();

        if ($dernierCommercial) {
            // Extraire le numéro après le préfixe de base
            $numero = (int)substr($dernierCommercial->code, strlen($prefixeBase)) + 1;
        } else {
            $numero = 1;
        }

        $codeCommercial = $prefixeBase . str_pad($numero, 4, '0', STR_PAD_LEFT);

        return response()->json(['code' => $codeCommercial]);
    }

    /**
     * Générer un nouveau code vendeur
     */
    public function genererCodeVendeur(Request $request)
    {
        // Récupérer la structure de base configurée
        $regles = Cache::get('comptabilisation_regles', [
            'compte_vendeur_base' => 'VEN'
        ]);

        $prefixeBase = $regles['compte_vendeur_base'] ?? 'VEN';

        // Générer automatiquement un code vendeur en se basant sur les vendeurs existants
        $dernierVendeur = \App\Models\Vendeur::where('code', 'like', $prefixeBase . '%')
            ->orderBy('code', 'desc')
            ->first();

        if ($dernierVendeur) {
            // Extraire le numéro après le préfixe de base
            $numero = (int)substr($dernierVendeur->code, strlen($prefixeBase)) + 1;
        } else {
            $numero = 1;
        }

        // Formater le code avec des zéros de remplissage
        $codeVendeur = $prefixeBase . str_pad($numero, 4, '0', STR_PAD_LEFT);

        return response()->json([
            'code' => $codeVendeur,
            'message' => 'Code vendeur généré avec succès'
        ]);
    }

    /**
     * Mettre à jour tous les types de comptes avec les nouvelles structures
     */
    public function mettreAJourTousComptes(Request $request)
    {
        try {
            $regles = $request->input('regles');
            $compteurTotal = 0;
            $details = [];

            // 1. Mettre à jour les comptes clients
            if (isset($regles['compte_client_base']) && $regles['compte_client_base'] !== '411') {
                $compteur = $this->mettreAJourComptesClients($regles['compte_client_base'], '411');
                $compteurTotal += $compteur;
                $details[] = "Clients: {$compteur} comptes mis à jour";
            }

            // 2. Mettre à jour les comptes fournisseurs (si on a une table fournisseurs)
            if (isset($regles['compte_fournisseur_base']) && $regles['compte_fournisseur_base'] !== '401') {
                $compteur = $this->mettreAJourComptesFournisseurs($regles['compte_fournisseur_base'], '401');
                $compteurTotal += $compteur;
                $details[] = "Fournisseurs: {$compteur} comptes mis à jour";
            }

            // 3. Mettre à jour les comptes articles (si on a une table articles avec codes comptables)
            if (isset($regles['compte_article_vente_base']) && $regles['compte_article_vente_base'] !== '707') {
                $compteur = $this->mettreAJourComptesArticles($regles['compte_article_vente_base'], '707', 'vente');
                $compteurTotal += $compteur;
                $details[] = "Articles Ventes: {$compteur} comptes mis à jour";
            }

            if (isset($regles['compte_article_achat_base']) && $regles['compte_article_achat_base'] !== '607') {
                $compteur = $this->mettreAJourComptesArticles($regles['compte_article_achat_base'], '607', 'achat');
                $compteurTotal += $compteur;
                $details[] = "Articles Achats: {$compteur} comptes mis à jour";
            }

            // 4. Mettre à jour les comptes banques
            if (isset($regles['compte_banque_base']) && $regles['compte_banque_base'] !== '521') {
                $compteur = $this->mettreAJourComptesBanques($regles['compte_banque_base'], '521');
                $compteurTotal += $compteur;
                $details[] = "Banques: {$compteur} comptes mis à jour";
            }

            // 5. Mettre à jour les comptes TVA
            if (isset($regles['compte_tva_base']) && $regles['compte_tva_base'] !== '4457') {
                $compteur = $this->mettreAJourComptesTVA($regles['compte_tva_base'], '4457');
                $compteurTotal += $compteur;
                $details[] = "TVA: {$compteur} comptes mis à jour";
            }

            return response()->json([
                'success' => true,
                'message' => "✅ {$compteurTotal} comptes mis à jour avec succès !",
                'details' => $details
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour des comptes: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mettre à jour les comptes clients
     */
    private function mettreAJourComptesClients($nouveauBase, $ancienBase)
    {
        $clients = \App\Models\Client::where('code', 'like', $ancienBase . '%')->get();
        $compteur = 0;

        foreach ($clients as $client) {
            $suffixe = substr($client->code, strlen($ancienBase));
            $nouveauCode = $nouveauBase . $suffixe;

            $client->update(['code' => $nouveauCode]);
            $compteur++;
        }

        return $compteur;
    }

    /**
     * Mettre à jour les comptes fournisseurs (placeholder pour l'avenir)
     */
    private function mettreAJourComptesFournisseurs($nouveauBase, $ancienBase)
    {
        // Pour l'instant, retourner 0 car on n'a pas de table fournisseurs
        // À implémenter quand on ajoutera la gestion des fournisseurs
        return 0;
    }

    /**
     * Mettre à jour les comptes articles
     */
    private function mettreAJourComptesArticles($nouveauBase, $ancienBase, $type)
    {
        // Pour l'instant, retourner 0 car on n'a pas de codes comptables dans les articles
        // À implémenter quand on ajoutera les codes comptables aux articles
        return 0;
    }

    /**
     * Mettre à jour les comptes banques
     */
    private function mettreAJourComptesBanques($nouveauBase, $ancienBase)
    {
        // Pour l'instant, retourner 0 car on n'a pas de table banques avec codes comptables
        // À implémenter quand on ajoutera les codes comptables aux banques
        return 0;
    }

    /**
     * Mettre à jour les comptes TVA
     */
    private function mettreAJourComptesTVA($nouveauBase, $ancienBase)
    {
        // Pour l'instant, retourner 0 car on n'a pas de table TVA avec codes comptables
        // À implémenter quand on ajoutera les codes comptables à la TVA
        return 0;
    }
}
