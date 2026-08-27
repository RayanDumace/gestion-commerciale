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
        // Insérer les motifs de remise par défaut
        $motifs = [
            [
                'code' => 'FIDELITE',
                'libelle' => 'Fidélité Client',
                'description' => 'Remise accordée aux clients fidèles',
                'categorie' => 'fidelite',
                'icone' => '👥',
                'couleur' => 'blue',
                'ordre' => 1
            ],
            [
                'code' => 'PROMO_SAISON',
                'libelle' => 'Promotion Saisonnière',
                'description' => 'Remise pour les promotions saisonnières',
                'categorie' => 'promotion',
                'icone' => '🌺',
                'couleur' => 'green',
                'ordre' => 2
            ],
            [
                'code' => 'VOLUME',
                'libelle' => 'Remise Volume',
                'description' => 'Remise basée sur la quantité commandée',
                'categorie' => 'volume',
                'icone' => '📦',
                'couleur' => 'purple',
                'ordre' => 3
            ],
            [
                'code' => 'NOUVEAU_CLIENT',
                'libelle' => 'Nouveau Client',
                'description' => 'Remise de bienvenue pour nouveaux clients',
                'categorie' => 'nouveau',
                'icone' => '🎉',
                'couleur' => 'yellow',
                'ordre' => 4
            ],
            [
                'code' => 'PAIEMENT_COMPTANT',
                'libelle' => 'Paiement Comptant',
                'description' => 'Remise pour paiement immédiat',
                'categorie' => 'paiement',
                'icone' => '💵',
                'couleur' => 'green',
                'ordre' => 5
            ],
            [
                'code' => 'GROS_CLIENT',
                'libelle' => 'Gros Client',
                'description' => 'Remise spéciale pour gros clients',
                'categorie' => 'gros_client',
                'icone' => '🏢',
                'couleur' => 'orange',
                'ordre' => 6
            ],
            [
                'code' => 'DISTRIBUTEUR',
                'libelle' => 'Distributeur',
                'description' => 'Remise distributeur',
                'categorie' => 'distributeur',
                'icone' => '🚚',
                'couleur' => 'red',
                'ordre' => 7
            ],
            [
                'code' => 'CORRECTION',
                'libelle' => 'Correction/Erreur',
                'description' => 'Remise pour correction d\'erreur',
                'categorie' => 'correction',
                'icone' => '🔧',
                'couleur' => 'gray',
                'ordre' => 8
            ],
            [
                'code' => 'NEGOCIATION',
                'libelle' => 'Négociation Commerciale',
                'description' => 'Remise issue de négociation',
                'categorie' => 'negociation',
                'icone' => '🤝',
                'couleur' => 'blue',
                'ordre' => 9
            ],
            [
                'code' => 'AUTRE',
                'libelle' => 'Autre',
                'description' => 'Autres motifs de remise',
                'categorie' => 'autre',
                'icone' => '📝',
                'couleur' => 'gray',
                'ordre' => 10
            ]
        ];

        foreach ($motifs as $motif) {
            DB::table('motifs_remise')->insert(array_merge($motif, [
                'actif' => true,
                'created_at' => now(),
                'updated_at' => now()
            ]));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('motifs_remise')->truncate();
    }
};
