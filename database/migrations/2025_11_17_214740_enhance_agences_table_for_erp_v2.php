<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('agences')) {
            return;
        }

        Schema::table('agences', function (Blueprint $table) {
            // Informations géographiques et administratives
            if (!Schema::hasColumn('agences', 'pays')) {
                $table->string('pays')->nullable()->after('ville');
            }
            if (!Schema::hasColumn('agences', 'code_postal')) {
                $table->string('code_postal')->nullable()->after('pays');
            }
            if (!Schema::hasColumn('agences', 'region')) {
                $table->string('region')->nullable()->after('code_postal');
            }
            if (!Schema::hasColumn('agences', 'quartier')) {
                $table->string('quartier')->nullable()->after('region');
            }

            // Informations de contact étendues
            if (!Schema::hasColumn('agences', 'email')) {
                $table->string('email')->nullable()->after('fax');
            }
            if (!Schema::hasColumn('agences', 'site_web')) {
                $table->string('site_web')->nullable()->after('email');
            }
            if (!Schema::hasColumn('agences', 'contact_urgence')) {
                $table->string('contact_urgence')->nullable()->after('site_web');
            }
            if (!Schema::hasColumn('agences', 'tel_urgence')) {
                $table->string('tel_urgence')->nullable()->after('contact_urgence');
            }

            // Informations commerciales et financières
            if (!Schema::hasColumn('agences', 'code_comptable')) {
                $table->string('code_comptable')->nullable()->after('tel_urgence');
            }
            if (!Schema::hasColumn('agences', 'compte_bancaire')) {
                $table->string('compte_bancaire')->nullable()->after('code_comptable');
            }
            if (!Schema::hasColumn('agences', 'banque')) {
                $table->string('banque')->nullable()->after('compte_bancaire');
            }
            if (!Schema::hasColumn('agences', 'swift_code')) {
                $table->string('swift_code')->nullable()->after('banque');
            }
            if (!Schema::hasColumn('agences', 'iban')) {
                $table->string('iban')->nullable()->after('swift_code');
            }

            // Informations fiscales
            if (!Schema::hasColumn('agences', 'numero_contribuable')) {
                $table->string('numero_contribuable')->nullable()->after('iban');
            }
            if (!Schema::hasColumn('agences', 'registre_commerce')) {
                $table->string('registre_commerce')->nullable()->after('numero_contribuable');
            }
            if (!Schema::hasColumn('agences', 'numero_cnss')) {
                $table->string('numero_cnss')->nullable()->after('registre_commerce');
            }

            // Informations opérationnelles
            if (!Schema::hasColumn('agences', 'type_agence')) {
                $table->enum('type_agence', ['principale', 'succursale', 'bureau', 'entrepot'])->default('succursale')->after('numero_cnss');
            }
            if (!Schema::hasColumn('agences', 'statut')) {
                $table->enum('statut', ['active', 'inactive', 'en_construction', 'fermee'])->default('active')->after('type_agence');
            }
            if (!Schema::hasColumn('agences', 'date_ouverture')) {
                $table->date('date_ouverture')->nullable()->after('statut');
            }
            if (!Schema::hasColumn('agences', 'date_fermeture')) {
                $table->date('date_fermeture')->nullable()->after('date_ouverture');
            }

            // Capacités et limites
            if (!Schema::hasColumn('agences', 'capacite_stockage')) {
                $table->integer('capacite_stockage')->nullable()->after('date_fermeture');
            }
            if (!Schema::hasColumn('agences', 'capacite_vente')) {
                $table->integer('capacite_vente')->nullable()->after('capacite_stockage');
            }
            if (!Schema::hasColumn('agences', 'nombre_employes')) {
                $table->integer('nombre_employes')->nullable()->after('capacite_vente');
            }

            // Horaires d'ouverture
            if (!Schema::hasColumn('agences', 'horaires_ouverture')) {
                $table->string('horaires_ouverture')->nullable()->after('nombre_employes');
            }
            if (!Schema::hasColumn('agences', 'jours_fermeture')) {
                $table->string('jours_fermeture')->nullable()->after('horaires_ouverture');
            }

            // Informations de sécurité
            if (!Schema::hasColumn('agences', 'systeme_securite')) {
                $table->boolean('systeme_securite')->default(false)->after('jours_fermeture');
            }
            if (!Schema::hasColumn('agences', 'camera_surveillance')) {
                $table->boolean('camera_surveillance')->default(false)->after('systeme_securite');
            }
            if (!Schema::hasColumn('agences', 'garde_securite')) {
                $table->boolean('garde_securite')->default(false)->after('camera_surveillance');
            }

            // Informations de transport
            if (!Schema::hasColumn('agences', 'zone_livraison')) {
                $table->boolean('zone_livraison')->default(true)->after('garde_securite');
            }
            if (!Schema::hasColumn('agences', 'zone_couverture')) {
                $table->string('zone_couverture')->nullable()->after('zone_livraison');
            }
            if (!Schema::hasColumn('agences', 'rayon_livraison')) {
                $table->decimal('rayon_livraison', 8, 2)->nullable()->after('zone_couverture');
            }

            // Informations de maintenance
            if (!Schema::hasColumn('agences', 'notes_maintenance')) {
                $table->text('notes_maintenance')->nullable()->after('rayon_livraison');
            }
            if (!Schema::hasColumn('agences', 'equipements')) {
                $table->text('equipements')->nullable()->after('notes_maintenance');
            }
            if (!Schema::hasColumn('agences', 'commentaires')) {
                $table->text('commentaires')->nullable()->after('equipements');
            }

            // Métadonnées
            if (!Schema::hasColumn('agences', 'created_by')) {
                $table->string('created_by')->nullable()->after('commentaires');
            }
            if (!Schema::hasColumn('agences', 'updated_by')) {
                $table->string('updated_by')->nullable()->after('created_by');
            }
            if (!Schema::hasColumn('agences', 'last_activity')) {
                $table->timestamp('last_activity')->nullable()->after('updated_by');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('agences')) {
            return;
        }

        Schema::table('agences', function (Blueprint $table) {
            $table->dropColumn([
                'pays',
                'code_postal',
                'region',
                'quartier',
                'email',
                'site_web',
                'contact_urgence',
                'tel_urgence',
                'code_comptable',
                'compte_bancaire',
                'banque',
                'swift_code',
                'iban',
                'numero_contribuable',
                'registre_commerce',
                'numero_cnss',
                'type_agence',
                'statut',
                'date_ouverture',
                'date_fermeture',
                'capacite_stockage',
                'capacite_vente',
                'nombre_employes',
                'horaires_ouverture',
                'jours_fermeture',
                'systeme_securite',
                'camera_surveillance',
                'garde_securite',
                'zone_livraison',
                'zone_couverture',
                'rayon_livraison',
                'notes_maintenance',
                'equipements',
                'commentaires',
                'created_by',
                'updated_by',
                'last_activity'
            ]);
        });
    }
};
