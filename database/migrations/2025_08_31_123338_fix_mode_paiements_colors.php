<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Fonction pour valider et nettoyer une couleur
        $validerCouleur = function ($couleur) {
            if (empty($couleur)) {
                return '#6B7280'; // Couleur par défaut
            }

            // Vérifier si c'est un format hexadécimal valide
            if (preg_match('/^#[0-9A-Fa-f]{6}$/', $couleur)) {
                return $couleur;
            }

            // Si ce n'est pas valide, retourner la couleur par défaut
            return '#6B7280';
        };

        // Récupérer tous les modes de paiement avec des couleurs invalides
        $modesPaiement = DB::table('mode_paiements')->get();

        foreach ($modesPaiement as $mode) {
            $couleurValide = $validerCouleur($mode->couleur);

            // Mettre à jour seulement si la couleur a changé
            if ($mode->couleur !== $couleurValide) {
                DB::table('mode_paiements')
                    ->where('id', $mode->id)
                    ->update(['couleur' => $couleurValide]);
            }
        }

        // Message de succès
        echo "✅ Couleurs des modes de paiement corrigées avec succès\n";
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Cette migration ne peut pas être annulée car elle corrige des données
        echo "⚠️  Cette migration ne peut pas être annulée car elle corrige des données\n";
    }
};
