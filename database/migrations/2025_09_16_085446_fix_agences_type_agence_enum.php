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
        // Pour SQLite, nous devons recréer la table car les contraintes CHECK ne peuvent pas être modifiées
        // Sauvegarder les données existantes
        $agences = DB::table('agences')->get();
        
        // Supprimer la table existante
        Schema::dropIfExists('agences');
        
        // Recréer la table avec la nouvelle structure
        Schema::create('agences', function (Blueprint $table) {
            $table->id();
            $table->string('identifiant');
            $table->string('libelle');
            $table->string('ville');
            $table->string('localisation');
            $table->string('depot');
            $table->string('tel_1');
            $table->string('tel_2')->nullable();
            $table->string('fax')->nullable();
            $table->string('responsable');
            $table->tinyInteger('blocage_prix')->default(0);
            $table->timestamps();
            
            // Informations géographiques et administratives
            $table->string('pays')->default('Côte d\'Ivoire');
            $table->string('code_postal')->nullable();
            $table->string('region')->nullable();
            $table->string('quartier')->nullable();

            // Informations de contact étendues
            $table->string('email')->nullable();
            $table->string('site_web')->nullable();
            $table->string('contact_urgence')->nullable();
            $table->string('tel_urgence')->nullable();

            // Informations commerciales et financières
            $table->string('code_comptable')->nullable();
            $table->string('compte_bancaire')->nullable();
            $table->string('banque')->nullable();
            $table->string('swift_code')->nullable();
            $table->string('iban')->nullable();

            // Informations fiscales
            $table->string('numero_contribuable')->nullable();
            $table->string('registre_commerce')->nullable();
            $table->string('numero_cnss')->nullable();

            // Informations opérationnelles avec les nouvelles valeurs
            $table->enum('type_agence', ['entrepot', 'depot_principale', 'agence', 'bureau', 'direction'])->default('agence');
            $table->enum('statut', ['active', 'inactive', 'en_construction', 'fermee'])->default('active');
            $table->date('date_ouverture')->nullable();
            $table->date('date_fermeture')->nullable();

            // Capacités et limites
            $table->integer('capacite_stockage')->nullable();
            $table->integer('capacite_vente')->nullable();
            $table->integer('nombre_employes')->nullable();

            // Horaires d'ouverture
            $table->string('horaires_ouverture')->nullable();
            $table->string('jours_fermeture')->nullable();

            // Informations de sécurité
            $table->boolean('systeme_securite')->default(false);
            $table->boolean('camera_surveillance')->default(false);
            $table->boolean('garde_securite')->default(false);

            // Informations de transport
            $table->boolean('zone_livraison')->default(true);
            $table->string('zone_couverture')->nullable();
            $table->decimal('rayon_livraison', 8, 2)->nullable();

            // Informations de maintenance
            $table->text('notes_maintenance')->nullable();
            $table->text('equipements')->nullable();
            $table->text('commentaires')->nullable();

            // Métadonnées
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->timestamp('last_activity')->nullable();
        });
        
        // Restaurer les données en convertissant les anciens types vers les nouveaux
        foreach ($agences as $agence) {
            $typeAgence = $agence->type_agence;
            // Convertir les anciens types vers les nouveaux
            if ($typeAgence === 'principale') {
                $typeAgence = 'depot_principale';
            } elseif ($typeAgence === 'succursale') {
                $typeAgence = 'agence';
            }
            
            // Convertir l'objet en array et mettre à jour le type
            $agenceData = (array) $agence;
            $agenceData['type_agence'] = $typeAgence;
            
            DB::table('agences')->insert($agenceData);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Cette migration ne peut pas être annulée facilement
        // car elle recrée complètement la table
        // En cas de rollback, il faudrait restaurer manuellement
        // les données avec les anciens types
    }
};
